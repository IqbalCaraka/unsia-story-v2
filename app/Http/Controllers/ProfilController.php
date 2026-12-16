<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function edit()
    {
        $user = Auth::user()->load(['prodi', 'tahunAjar']);

        return view('profil.edit', ['user' => $user]);
    }

    /**
     * Ubah nama, email, foto, dan password milik sendiri.
     * NIM sengaja tidak ada di sini: hanya admin yang boleh mengubahnya.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],

            // Admin login pakai email, jadi tidak boleh dikosongkan.
            'email' => [
                $user->isPengelola() ? 'required' : 'nullable',
                'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],

            'password_lama' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'password_lama.required_with' => 'Password saat ini wajib diisi untuk mengganti password.',
            'password_lama.current_password' => 'Password saat ini salah.',
            'email.required' => 'Akun pengelola (admin / super admin) wajib punya email, karena loginnya memakai email.',
        ], [
            'foto_profil' => 'foto profil',
            'password_lama' => 'password saat ini',
        ]);

        $user->nama = $validated['nama'];
        $user->name = $validated['nama'];
        $user->email = $validated['email'] ?? null;

        if ($request->hasFile('foto_profil')) {
            $this->hapusBerkasFoto($user);
            $user->foto_profil = $this->simpanFoto($request->file('foto_profil'));
        }

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->save();

        return redirect()->route('profil.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function hapusFoto()
    {
        $user = Auth::user();

        $this->hapusBerkasFoto($user);
        $user->update(['foto_profil' => null]);

        return redirect()->route('profil.edit')->with('success', 'Foto profil dihapus.');
    }

    protected function simpanFoto($file): string
    {
        $namaBerkas = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('images/avatar'), $namaBerkas);

        return 'images/avatar/' . $namaBerkas;
    }

    protected function hapusBerkasFoto(User $user): void
    {
        if ($user->foto_profil && File::exists(public_path($user->foto_profil))) {
            File::delete(public_path($user->foto_profil));
        }
    }
}
