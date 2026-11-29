<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Pengukuran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BalitaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->input('search', ''));
        $gender = $request->input('gender', '');

        // Hanya terima nilai status yang valid — abaikan nilai lain agar "Semua" benar-benar semua
        $rawStatus = $request->input('status', '');
        $status    = in_array($rawStatus, ['success', 'warning', 'danger'], true)
            ? $rawStatus
            : '';

        // ── Summary counts menggunakan indexed JOIN subquery (hanya latest terverifikasi per balita) ──
        $totalBalita = Balita::count();

        $counts = \Illuminate\Support\Facades\DB::table('pengukuran as p')
            ->joinSub(function ($query) {
                $query->from('pengukuran as p2')
                    ->join('verifikasi as v2', 'v2.pengukuran_id', '=', 'p2.id')
                    ->where('v2.status', 'terverifikasi')
                    ->select('p2.balita_id', \Illuminate\Support\Facades\DB::raw('MAX(p2.id) as max_id'))
                    ->groupBy('p2.balita_id');
            }, 'latest', 'latest.max_id', '=', 'p.id')
            ->select('p.status_pertumbuhan', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('p.status_pertumbuhan')
            ->pluck('total', 'p.status_pertumbuhan');

        $countNormal       = (int) ($counts['normal'] ?? 0);
        $countPendek       = (int) ($counts['pendek'] ?? 0);
        $countSangatPendek = (int) ($counts['sangat pendek'] ?? 0);

        // ── Filtered & paginated query ──
        $query = Balita::with([
            'orangTua.user',
            'pengukuran' => function ($q) {
                $q->whereHas('verifikasi', function ($v) {
                    $v->where('status', 'terverifikasi');
                })->latest('tanggal_pengukuran');
            },
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($gender !== '') {
            $query->where('jenis_kelamin', $gender);
        }

        if ($status !== '') {
            // Pemetaan status_key ke teks database
            $dbStatus = match ($status) {
                'danger'  => 'sangat pendek',
                'warning' => 'pendek',
                'success' => 'normal',
                default   => '',
            };

            if ($dbStatus !== '') {
                // Filter balita via joinSub cepat
                $query->whereIn('id', function ($q) use ($dbStatus) {
                    $q->from('pengukuran as p')
                        ->joinSub(function ($sub) {
                            $sub->from('pengukuran as p2')
                                ->join('verifikasi as v2', 'v2.pengukuran_id', '=', 'p2.id')
                                ->where('v2.status', 'terverifikasi')
                                ->select('p2.balita_id', \Illuminate\Support\Facades\DB::raw('MAX(p2.id) as max_id'))
                                ->groupBy('p2.balita_id');
                        }, 'latest', 'latest.max_id', '=', 'p.id')
                        ->where('p.status_pertumbuhan', $dbStatus)
                        ->select('p.balita_id');
                });
            }
        }

        $balita = $query->paginate(10)->withQueryString();

        // Attach computed properties to each paginated item
        foreach ($balita as $item) {
            $pengukuran = $item->pengukuran->first();
            $item->latest_pengukuran = $pengukuran;

            if (! $pengukuran) {
                $item->status_key = null;
                $item->highlight_label = 'Belum Ada Data Terverifikasi';
                continue;
            }

            $statusPertumbuhan = $pengukuran->status_pertumbuhan;

            [$item->status_key, $item->highlight_label] = match ($statusPertumbuhan) {
                'sangat pendek' => ['danger', 'Perlu Rujukan'],
                'pendek'        => ['warning', 'Perlu Pemantauan'],
                'normal'        => ['success', 'Sesuai KMS'],
                default         => [null, 'Pemantauan Rutin'],
            };
        }

        if ($request->ajax()) {
            return view('kader.partials.monitoring-table', compact(
                'balita',
                'totalBalita',
                'countNormal',
                'countPendek',
                'countSangatPendek',
                'search',
                'gender',
                'status'
            ));
        }

        return view('kader.monitoringbalita', compact(
            'balita',
            'totalBalita',
            'countNormal',
            'countPendek',
            'countSangatPendek',
            'search',
            'gender',
            'status'
        ));
    }

    public function create(): View
    {
        $orangTua = OrangTua::with('user')->get();

        return view('kader.create', compact('orangTua'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'orang_tua_id' => 'required|exists:orang_tua,id',
            'nama' => 'required|string|max:255|regex:/^[a-zA-Z\s\.\'\-]+$/',
            'nik' => 'required|digits:16|unique:balita,nik',
            'tanggal_lahir' => 'required|date|before_or_equal:today',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat' => 'required|string',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'nama.regex' => 'Nama balita hanya boleh berisi huruf, spasi, titik, atau tanda kutip (tidak boleh ada simbol atau angka).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 3 MB.',
        ]);

        if ($request->hasFile('foto_profil')) {
            $file = $request->file('foto_profil');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destination = public_path('uploads/balita');
            if (!file_exists($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $validated['foto_profil'] = 'uploads/balita/' . $filename;
        }

        Balita::create($validated);

        return redirect()
            ->route('kader.monitoringbalita')
            ->with('success', 'Data balita berhasil ditambahkan.');
    }

    public function edit(int|string $id): View
    {
        $balita = Balita::findOrFail($id);
        $orangTua = OrangTua::with('user')->get();

        return view('kader.edit', compact('balita', 'orangTua'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $balita = Balita::findOrFail($id);

        $validated = $request->validate([
            'orang_tua_id' => 'required|exists:orang_tua,id',
            'nama' => 'required|string|max:255|regex:/^[a-zA-Z\s\.\'\-]+$/',
            'nik' => 'required|digits:16|unique:balita,nik,'.$id,
            'tanggal_lahir' => 'required|date|before_or_equal:today',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat' => 'nullable|string',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'nama.regex' => 'Nama balita hanya boleh berisi huruf, spasi, titik, atau tanda kutip (tidak boleh ada simbol atau angka).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 3 MB.',
        ]);

        if ($request->hasFile('foto_profil')) {
            // Hapus foto lama jika ada
            if ($balita->foto_profil && file_exists(public_path($balita->foto_profil))) {
                @unlink(public_path($balita->foto_profil));
            }
            $file = $request->file('foto_profil');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destination = public_path('uploads/balita');
            if (!file_exists($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $validated['foto_profil'] = 'uploads/balita/' . $filename;
        }

        $balita->update($validated);

        return redirect()
            ->route('kader.monitoringbalita')
            ->with('success', 'Data balita berhasil diubah.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $balita = Balita::findOrFail($id);

        if ($balita->foto_profil && file_exists(public_path($balita->foto_profil))) {
            @unlink(public_path($balita->foto_profil));
        }

        $balita->delete();

        return redirect()
            ->route('kader.monitoringbalita')
            ->with('success', 'Data balita berhasil dihapus.');
    }

    public function unduhPdf()
    {
        $balita = Balita::with([
            'orangTua.user',
            'pengukuran' => function ($query) {
                $query->whereHas('verifikasi', function ($q) {
                    $q->where('status', 'terverifikasi');
                })->latest('tanggal_pengukuran');
            },
        ])->get();

        foreach ($balita as $item) {
            $item->latest_pengukuran = $item->pengukuran->first();
        }

        $pdf = Pdf::loadView('kader.laporanBalitaPDF', compact('balita'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('rekap-monitoring-balita.pdf');
    }
}
