<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis kemitraan downline beserta besar pendapatan per mahasiswa.
 */
#[Fillable(['nama', 'deskripsi', 'uang_pendapatan', 'aktif'])]
class SkemaDownline extends Model
{
    protected $table = 'skema_downlines';

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'uang_pendapatan' => 'integer',
        ];
    }

    public function downlines(): HasMany
    {
        return $this->hasMany(Downline::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /** "Rp 75.000" — satu tempat, supaya tidak ada format yang berbeda sendiri. */
    public function pendapatanRupiah(): string
    {
        return 'Rp '.number_format($this->uang_pendapatan, 0, ',', '.');
    }

    public function statusLabel(): string
    {
        return $this->aktif ? 'Aktif' : 'Tidak Aktif';
    }
}
