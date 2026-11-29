<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Edukasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EdukasiController extends Controller
{
    public function index(Request $request): View
    {
        $kategoriList = [
            'Semua Topik',
            'Gizi & MP-ASI',
            'Imunisasi & Pencegahan',
            'Stimulasi & Tumbuh Kembang',
            'Kebutuhan Khusus / GTM',
        ];

        $query = Edukasi::query();

        $selectedKategori = $request->get('kategori', 'Semua Topik');
        if ($selectedKategori && $selectedKategori !== 'Semua Topik') {
            $query->where('kategori', $selectedKategori);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('konten', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%");
            });
        }

        $edukasiList = $query->orderByDesc('id')->get();

        return view('kader.edukasi', compact('edukasiList', 'kategoriList', 'selectedKategori'));
    }

    public function create(): View
    {
        $kategoriList = [
            'Gizi & MP-ASI',
            'Imunisasi & Pencegahan',
            'Stimulasi & Tumbuh Kembang',
            'Kebutuhan Khusus / GTM',
            'Kesehatan & Sanitasi',
        ];

        return view('kader.createedukasi', compact('kategoriList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'judul' => ['required', 'string', 'max:200', 'regex:/^[a-zA-Z0-9\s]+$/'],
            'kategori' => 'required|string|max:100',
            'konten' => 'required|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'judul.required' => 'Judul materi edukasi wajib diisi.',
            'judul.max' => 'Judul maksimal 200 karakter.',
            'judul.regex' => 'Judul tidak boleh menggunakan simbol, hanya huruf dan angka.',
            'kategori.required' => 'Kategori materi wajib dipilih.',
            'konten.required' => 'Isi materi edukasi wajib diisi.',
            'gambar.image' => 'File sampul harus berupa gambar yang valid.',
            'gambar.mimes' => 'Format gambar harus JPEG, PNG, JPG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal 3 MB.',
        ]);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $destination = public_path('uploads/edukasi');
            if (! file_exists($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $gambarPath = 'uploads/edukasi/'.$filename;
        }

        Edukasi::create([
            'users_id' => Auth::id(),
            'judul' => $request->judul,
            'kategori' => $request->kategori,
            'konten' => $request->konten,
            'gambar' => $gambarPath,
        ]);

        return redirect()->route('kader.edukasi')
            ->with('success', 'Materi edukasi berhasil ditambahkan!');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $edukasi = Edukasi::findOrFail($id);

        if ($edukasi->gambar && file_exists(public_path($edukasi->gambar))) {
            @unlink(public_path($edukasi->gambar));
        }

        $edukasi->delete();

        return redirect()->route('kader.edukasi')
            ->with('success', 'Materi edukasi berhasil dihapus.');
    }
}
