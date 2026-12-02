<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ToolRequest;
use App\Http\Resources\ToolResource;
use App\Models\Tool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * ============================================================================
 *  CRUD #2 - Alat  (CRUD + relasi + PENCARIAN + FILTER + PAGINATION)
 * ============================================================================
 *
 *  GET    /api/tools?q=router&category_id=1&page=2&per_page=10
 *  POST   /api/tools
 *  GET    /api/tools/{id}
 *  PUT    /api/tools/{id}
 *  DELETE /api/tools/{id}
 *
 *  Response index (paginate) bentuknya:
 *  {
 *    "data":  [ {...}, {...} ],
 *    "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
 *    "meta":  { "current_page": 1, "last_page": 3, "per_page": 10, "total": 25, ... }
 *  }
 *  Frontend memakai "meta" untuk membuat tombol halaman.
 */
class ToolController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        // Batasi per_page supaya client tidak bisa minta 1 juta baris sekaligus.
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        $tools = Tool::query()
            ->with('category')                        // eager loading -> anti N+1
            ->search($request->query('q'))            // scopeSearch di model Tool
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();                      // ?q= ikut terbawa di links

        return ToolResource::collection($tools);
    }

    public function store(ToolRequest $request): JsonResponse
    {
        $tool = Tool::create($request->validated());

        return (new ToolResource($tool->load('category')))
            ->additional(['message' => 'Alat berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tool $tool): ToolResource
    {
        return new ToolResource($tool->load('category'));
    }

    public function update(ToolRequest $request, Tool $tool): ToolResource
    {
        $tool->update($request->validated());

        return (new ToolResource($tool->load('category')))
            ->additional(['message' => 'Alat berhasil diperbarui.']);
    }

    public function destroy(Tool $tool): JsonResponse|Response
    {
        if ($tool->loans()->exists()) {
            return response()->json([
                'message' => 'Alat sudah punya riwayat peminjaman, tidak bisa dihapus.',
            ], 409);
        }

        $tool->delete();

        return response()->noContent();
    }
}
