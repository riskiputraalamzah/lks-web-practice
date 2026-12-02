<?php

namespace App\Http\Controllers\Api;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoanStoreRequest;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Models\Tool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * ============================================================================
 *  Peminjaman - FLOW MANAGEMENT (alur status)
 * ============================================================================
 *
 *  Siswa:
 *    POST   /api/loans                 ajukan peminjaman   -> status pending
 *    DELETE /api/loans/{id}            batalkan (hanya saat pending)
 *  Admin:
 *    PATCH  /api/loans/{id}/approve    pending  -> approved  (stok berkurang)
 *    PATCH  /api/loans/{id}/reject     pending  -> rejected  (wajib catatan)
 *    PATCH  /api/loans/{id}/return     approved -> returned  (stok bertambah)
 *  Keduanya:
 *    GET    /api/loans?status=pending  admin lihat semua, siswa hanya miliknya
 *    GET    /api/loans/{id}
 *
 *  Kenapa aksi dibuat endpoint terpisah (approve/reject/return), bukan
 *  "PUT /loans/{id}" dengan { status: 'approved' }?
 *    -> Setiap aksi punya efek samping berbeda (stok, catatan, tanggal).
 *       Endpoint terpisah = maksud jelas, validasi jelas, lebih aman.
 */
class LoanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $request->validate([
            'status' => ['nullable', Rule::enum(LoanStatus::class)],
        ]);

        $loans = Loan::query()
            ->with(['tool.category', 'user'])
            // Siswa HANYA boleh melihat peminjamannya sendiri.
            // Filter ini WAJIB di backend; menyembunyikan di frontend saja tidak cukup.
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return LoanResource::collection($loans);
    }

    public function store(LoanStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $tool = Tool::findOrFail($data['tool_id']);

        // Validasi tambahan yang butuh data database -> lempar ValidationException
        // supaya formatnya SAMA dengan error validasi biasa (422 + errors.quantity).
        if ($data['quantity'] > $tool->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$tool->name} tidak cukup. Tersedia: {$tool->stock}.",
            ]);
        }

        $loan = Loan::create([
            ...$data,
            'user_id' => $request->user()->id,   // dari token, BUKAN dari input
            'status' => LoanStatus::Pending,
        ]);

        return (new LoanResource($loan->load(['tool.category', 'user'])))
            ->additional(['message' => 'Peminjaman berhasil diajukan, menunggu persetujuan admin.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Loan $loan): LoanResource
    {
        $this->ensureCanView($request, $loan);

        return new LoanResource($loan->load(['tool.category', 'user']));
    }

    /** Siswa membatalkan pengajuannya sendiri (hanya selama masih pending). */
    public function destroy(Request $request, Loan $loan): JsonResponse|Response
    {
        if ($loan->user_id !== $request->user()->id) {
            abort(403, 'Anda hanya bisa membatalkan peminjaman milik sendiri.');
        }

        if ($loan->status !== LoanStatus::Pending) {
            return response()->json([
                'message' => 'Peminjaman yang sudah diproses tidak bisa dibatalkan.',
            ], 409);
        }

        $loan->delete();

        return response()->noContent();
    }

    public function approve(Loan $loan): LoanResource
    {
        $loan = $this->changeStatus($loan, LoanStatus::Approved, function (Loan $loan) {
            // Kunci baris alat supaya 2 admin yang menyetujui bersamaan
            // tidak membuat stok menjadi minus (race condition).
            $tool = Tool::lockForUpdate()->findOrFail($loan->tool_id);

            if ($tool->stock < $loan->quantity) {
                abort(409, "Stok {$tool->name} tidak mencukupi (tersedia {$tool->stock}).");
            }

            $tool->decrement('stock', $loan->quantity);
            $loan->decided_at = now();
        });

        return (new LoanResource($loan))->additional(['message' => 'Peminjaman disetujui.']);
    }

    public function reject(Request $request, Loan $loan): LoanResource
    {
        // Validasi kecil boleh langsung di controller dengan $request->validate().
        // Untuk aturan yang panjang, lebih baik pakai FormRequest.
        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:500'],
        ]);

        $loan = $this->changeStatus($loan, LoanStatus::Rejected, function (Loan $loan) use ($data) {
            $loan->admin_note = $data['admin_note'];
            $loan->decided_at = now();
        });

        return (new LoanResource($loan))->additional(['message' => 'Peminjaman ditolak.']);
    }

    public function markReturned(Loan $loan): LoanResource
    {
        $loan = $this->changeStatus($loan, LoanStatus::Returned, function (Loan $loan) {
            Tool::lockForUpdate()->findOrFail($loan->tool_id)->increment('stock', $loan->quantity);
            $loan->returned_at = now();
        });

        return (new LoanResource($loan))->additional(['message' => 'Alat telah dikembalikan.']);
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    /**
     * Pola umum perubahan status:
     *   1. Mulai transaksi database (semua berhasil atau semua dibatalkan)
     *   2. Kunci baris loan (lockForUpdate) dan ambil data terbarunya
     *   3. Cek apakah perpindahan status SAH (aturan di enum LoanStatus)
     *   4. Jalankan efek samping (ubah stok, isi catatan, dll)
     *   5. Simpan status baru
     */
    private function changeStatus(Loan $loan, LoanStatus $next, callable $sideEffect): Loan
    {
        $loan = DB::transaction(function () use ($loan, $next, $sideEffect) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);

            if (! $loan->status->canTransitionTo($next)) {
                abort(409, "Status tidak bisa diubah dari \"{$loan->status->label()}\" ke \"{$next->label()}\".");
            }

            $sideEffect($loan);

            $loan->status = $next;
            $loan->save();

            return $loan;
        });

        return $loan->load(['tool.category', 'user']);
    }

    private function ensureCanView(Request $request, Loan $loan): void
    {
        $user = $request->user();

        if (! $user->isAdmin() && $loan->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak melihat peminjaman ini.');
        }
    }
}
