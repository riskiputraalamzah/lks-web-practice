<?php

namespace App\Enums;

/**
 * Status peminjaman + ATURAN PERPINDAHAN STATUS (flow management).
 *
 *                 ┌──> approved ──> returned
 *   pending ──────┤
 *                 └──> rejected
 *
 *   - pending   : siswa baru mengajukan, menunggu keputusan admin
 *   - approved  : disetujui admin, stok alat BERKURANG
 *   - rejected  : ditolak admin (wajib ada catatan alasan)
 *   - returned  : alat sudah dikembalikan, stok alat BERTAMBAH lagi
 *
 * Aturan transisi ditaruh di SATU tempat (method canTransitionTo) supaya
 * controller tidak penuh if-else, dan aturan tidak tersebar ke mana-mana.
 */
enum LoanStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Returned = 'returned';

    /** Label bahasa Indonesia, ikut dikirim ke frontend lewat LoanResource. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Persetujuan',
            self::Approved => 'Dipinjam',
            self::Rejected => 'Ditolak',
            self::Returned => 'Dikembalikan',
        };
    }

    /** Daftar status tujuan yang SAH dari status sekarang. */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected],
            self::Approved => [self::Returned],
            self::Rejected, self::Returned => [], // status akhir, tidak bisa diubah
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}
