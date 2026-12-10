<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallbackRequest;
use Illuminate\Http\Request;

class CallbackRequestController extends Controller
{
    public function index()
    {
        $callbacks = CallbackRequest::latest()->paginate(15);

        return view('admin.callback.index', compact('callbacks'));
    }

    public function markContacted(string $id)
    {
        return $this->ubahStatus($id, 'contacted', 'Ditandai sudah dihubungi.');
    }

    /**
     * Mengembalikan status ke 'pending'.
     *
     * Tombol centang mudah salah klik, dan sebelumnya tidak ada jalan pulang:
     * sekali ditandai, satu-satunya cara membatalkan adalah menghapus barisnya,
     * yang sekaligus membuang nama dan nomor pengunjung yang belum dihubungi.
     */
    public function markPending(string $id)
    {
        return $this->ubahStatus($id, 'pending', 'Tanda dibatalkan, kembali ke Pending.');
    }

    private function ubahStatus(string $id, string $status, string $pesan)
    {
        $callback = CallbackRequest::findOrFail($id);
        $callback->update(['status' => $status]);

        return redirect()->route('admin.callback.index')->with('success', $pesan);
    }

    public function destroy(string $id)
    {
        $callback = CallbackRequest::findOrFail($id);
        $callback->delete();

        return redirect()->route('admin.callback.index')
            ->with('success', 'Permintaan callback berhasil dihapus.');
    }
}
