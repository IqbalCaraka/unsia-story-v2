<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Pembatas permintaan form Minta Dihubungi bisa dimatikan lewat .env.
 *
 * Dibuat supaya pengujian pelacakan konversi iklan tidak terhalang — menguji
 * konversi menuntut pengiriman form berkali-kali, dan lima per jam habis
 * dalam beberapa menit.
 *
 * Yang dijaga di sini ada dua, dan keduanya sama pentingnya: bahwa ia benar
 * bisa dimatikan, DAN bahwa bawaannya tetap menyala. Saklar yang lupa
 * dikembalikan lebih berbahaya daripada tidak punya saklar sama sekali.
 */
class BatasMintaDihubungiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('minta-dihubungi:127.0.0.1');
    }

    private function data(int $urutan): array
    {
        return [
            'nama' => "Pengirim {$urutan}",
            // Nomor berbeda tiap kiriman, supaya yang menolak nanti benar-benar
            // pembatasnya, bukan aturan lain.
            'telepon' => '08120000'.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT),
            'email' => "kirim{$urutan}@contoh.id",
            'waktu_hubungi' => '10:00 - 12:00',
        ];
    }

    /** Bawaannya tetap lima per jam, tanpa perlu apa pun di .env. */
    public function test_bawaannya_lima_per_jam(): void
    {
        $this->assertSame(5, (int) config('kontak.batas_minta_dihubungi'));
    }

    public function test_kiriman_keenam_ditolak_saat_pembatas_menyala(): void
    {
        config(['kontak.batas_minta_dihubungi' => 5]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('minta-dihubungi.store'), $this->data($i))
                ->assertSessionHasNoErrors();
        }

        $this->post(route('minta-dihubungi.store'), $this->data(6))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('callback_requests', 5);
    }

    public function test_pembatas_mati_saat_disetel_nol(): void
    {
        config(['kontak.batas_minta_dihubungi' => 0]);

        // Jauh melewati batas bawaan. Tidak satu pun boleh ditolak.
        for ($i = 1; $i <= 12; $i++) {
            $this->post(route('minta-dihubungi.store'), $this->data($i))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('callback_requests', 12);
    }

    /**
     * Saat dimatikan, hitungannya tidak ikut dicatat.
     *
     * Kalau tetap dicatat, menyalakan pembatas kembali setelah pengujian akan
     * langsung menolak pengunjung sungguhan — mereka memikul jatah yang
     * dihabiskan saat pengujian.
     */
    public function test_tidak_meninggalkan_jejak_saat_dimatikan(): void
    {
        config(['kontak.batas_minta_dihubungi' => 0]);

        for ($i = 1; $i <= 8; $i++) {
            $this->post(route('minta-dihubungi.store'), $this->data($i));
        }

        // Dinyalakan lagi, seperti setelah pengujian selesai.
        config(['kontak.batas_minta_dihubungi' => 5]);

        $this->post(route('minta-dihubungi.store'), $this->data(99))
            ->assertSessionHasNoErrors();
    }
}
