<?php

namespace App\Models;

use App\Support\Telepon;
use Illuminate\Database\Eloquent\Model;

class CallbackRequest extends Model
{
    protected $fillable = [
        'nama', 'kontak', 'email', 'tanggal_hubungi', 'waktu_hubungi', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_hubungi' => 'date',
        ];
    }

    /**
     * Tautan WhatsApp ke pemohon, atau null kalau `kontak` bukan nomor telepon.
     *
     * Form di beranda menerima nomor MAUPUN email di isian yang sama, jadi
     * nilainya tidak selalu bisa dijadikan tautan. Sebelumnya panel admin
     * membuat tautan untuk apa pun isinya, dengan sekadar membuang non-digit —
     * sehingga sebuah email menghasilkan tautan ke "nomor" yang tersusun dari
     * angka yang kebetulan ada di dalamnya.
     */
    public function tautanWa(): ?string
    {
        return Telepon::tautanWa($this->kontak);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
