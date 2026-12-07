<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Balita;
use App\Models\OrangTua;
use App\Support\BalitaGrowthChartBuilder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BalitaController extends Controller
{
    /**
     * GET /api/kader/balita/{id}/kms atau /api/bidan/balita/{id}/kms
     * Mengambil profil balita, grafik KMS penuh (0-60 bln), serta riwayat terpaginasi (5/halaman).
     */
    public function kms(Request $request, int|string $id, BalitaGrowthChartBuilder $growthChartBuilder): JsonResponse
    {
        $pengukuranPage = max(1, (int) $request->query('pengukuran_page', 1));
        $pengukuranPerPage = max(
            1,
            min((int) $request->query('pengukuran_per_page', $request->query('pengukuran_limit', 5)), 50)
        );
        $riwayatLayananPage = max(1, (int) $request->query('riwayat_layanan_page', 1));
        $riwayatLayananPerPage = max(
            1,
            min((int) $request->query('riwayat_layanan_per_page', $request->query('riwayat_layanan_limit', 5)), 50)
        );

        $balita = Balita::with([
            'orangTua.user',
            'pengukuran' => fn ($query) => $query
                ->whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
                ->with(['verifikasi.bidan', 'kader'])
                ->orderByDesc('tanggal_pengukuran')
                ->orderByDesc('id'),
            'imunisasi' => fn ($query) => $query
                ->with(['jenisImunisasi', 'kader'])
                ->orderByDesc('tanggal_pemberian')
                ->orderByDesc('id'),
            'vitamin' => fn ($query) => $query
                ->with(['jenisVitamin', 'kader'])
                ->orderByDesc('tanggal_pemberian')
                ->orderByDesc('id'),
        ])->findOrFail($id);

        $verifiedDates = $balita->pengukuran
            ->pluck('tanggal_pengukuran')
            ->filter()
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->unique()
            ->all();

        $unverifiedMeasurementDates = $balita->pengukuran()
            ->whereDoesntHave('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
            ->pluck('tanggal_pengukuran')
            ->filter()
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->reject(fn (string $date): bool => in_array($date, $verifiedDates, true))
            ->unique()
            ->all();

        $birthDate = $balita->tanggal_lahir ? Carbon::parse($balita->tanggal_lahir) : null;
        $now = Carbon::now('Asia/Jakarta');

        $formatMeasurement = function ($measurement) use ($birthDate): array {
            $date = $measurement->tanggal_pengukuran
                ? Carbon::parse($measurement->tanggal_pengukuran)
                : null;
            $ageMonths = $birthDate && $date
                ? (int) $birthDate->diffInMonths($date)
                : 0;
            $status = $measurement->status_pertumbuhan ?? 'Belum ditentukan';
            $verification = $measurement->verifikasi;
            $verified = strtolower($verification?->status ?? '') === 'terverifikasi';

            return [
                'id' => $measurement->id,
                'tanggal' => $date?->locale('id')->translatedFormat('d M Y') ?? '-',
                'usia_bulan' => $ageMonths,
                'is_verified' => $verified,
                'tinggi_badan' => (float) $measurement->tinggi_badan,
                'berat_badan' => (float) $measurement->berat_badan,
                'lingkar_lengan_atas' => (float) $measurement->lingkar_lengan_atas,
                'lingkar_kepala' => (float) $measurement->lingkar_kepala,
                'z_score' => $measurement->z_score !== null ? (float) $measurement->z_score : null,
                'status_pertumbuhan' => $status,
                'verifikasi_label' => $verified
                    ? 'Verif Bidan'
                    : ($verification?->status ? ucfirst($verification->status) : 'Belum diverifikasi'),
            ];
        };

        $pengukuranTotal = $balita->pengukuran->count();
        $pengukuranLastPage = max(1, (int) ceil($pengukuranTotal / $pengukuranPerPage));
        $latestMeasurementRaw = $balita->pengukuran->first();
        $latestMeasurement = $latestMeasurementRaw ? $formatMeasurement($latestMeasurementRaw) : null;

        $pengukuranPaged = $balita->pengukuran
            ->forPage($pengukuranPage, $pengukuranPerPage)
            ->values();
        $measurements = $pengukuranPaged->map($formatMeasurement)->values();
        $pengukuranFrom = $pengukuranPaged->isEmpty() ? 0 : (($pengukuranPage - 1) * $pengukuranPerPage) + 1;
        $pengukuranTo = $pengukuranPaged->isEmpty() ? 0 : $pengukuranFrom + $pengukuranPaged->count() - 1;

        $allServiceHistory = $balita->imunisasi
            ->reject(fn ($item): bool => $item->tanggal_pemberian !== null
                && in_array($item->tanggal_pemberian->toDateString(), $unverifiedMeasurementDates, true))
            ->map(fn ($item) => [
                'id' => $item->id,
                'jenis' => 'imunisasi',
                'nama' => $item->jenisImunisasi?->nama_imunisasi ?? 'Imunisasi',
                'tanggal' => $item->tanggal_pemberian?->locale('id')->translatedFormat('d M Y') ?? '-',
                '_tanggal_urut' => $item->tanggal_pemberian?->toDateString() ?? '',
                'status' => $item->status === 'sudah_diberikan' ? 'Sudah diberikan' : 'Belum diberikan',
                'petugas' => $item->kader?->nama ?? 'Kader Posyandu',
            ])->concat($balita->vitamin
            ->reject(fn ($item): bool => $item->tanggal_pemberian !== null
                && in_array($item->tanggal_pemberian->toDateString(), $unverifiedMeasurementDates, true))
            ->map(fn ($item) => [
                'id' => $item->id,
                'jenis' => 'vitamin',
                'nama' => $item->jenisVitamin?->nama_vitamin ?? 'Vitamin',
                'tanggal' => $item->tanggal_pemberian?->locale('id')->translatedFormat('d M Y') ?? '-',
                '_tanggal_urut' => $item->tanggal_pemberian?->toDateString() ?? '',
                'status' => $item->status === 'sudah_diberikan' ? 'Sudah diberikan' : 'Belum diberikan',
                'petugas' => $item->kader?->nama ?? 'Kader Posyandu',
            ]))->sortByDesc('_tanggal_urut')->map(function (array $item): array {
                unset($item['_tanggal_urut']);

                return $item;
            })->values();

        $riwayatLayananTotal = $allServiceHistory->count();
        $riwayatLayananLastPage = max(1, (int) ceil($riwayatLayananTotal / $riwayatLayananPerPage));
        $serviceHistory = $allServiceHistory
            ->forPage($riwayatLayananPage, $riwayatLayananPerPage)
            ->values();
        $riwayatLayananFrom = $serviceHistory->isEmpty() ? 0 : (($riwayatLayananPage - 1) * $riwayatLayananPerPage) + 1;
        $riwayatLayananTo = $serviceHistory->isEmpty() ? 0 : $riwayatLayananFrom + $serviceHistory->count() - 1;

        $ageMonths = $birthDate ? (int) $birthDate->diffInMonths($now) : 0;
        $parent = $balita->orangTua;
        $growthCharts = $birthDate === null
            ? []
            : $growthChartBuilder->build(
                $balita->pengukuran
                    ->filter(fn ($measurement) => strtolower($measurement->verifikasi?->status ?? '') === 'terverifikasi')
                    ->sortBy('tanggal_pengukuran')
                    ->values(),
                $birthDate,
                (string) ($balita->jenis_kelamin ?? 'L'),
            );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $balita->id,
                'kode_balita' => 'BLT-'.str_pad((string) $balita->id, 3, '0', STR_PAD_LEFT),
                'nama' => $balita->nama,
                'nik' => $balita->nik ?? '-',
                'jenis_kelamin' => strtoupper($balita->jenis_kelamin ?? 'L'),
                'tanggal_lahir' => $birthDate?->locale('id')->translatedFormat('d M Y') ?? '-',
                'usia_bulan' => $ageMonths,
                'orang_tua' => $parent?->user?->nama ?? '-',
                'hubungan_orang_tua' => $parent?->hubungan_dengan_balita ?? 'Orang Tua / Wali',
                'domisili' => $parent?->alamat ?? '-',
                'posyandu_nama' => 'Posyandu Terpadu Prevanta',
                'foto_profil' => $balita->foto_profil,
                'foto_profil_url' => $balita->foto_profil_url,
                'inisial' => $balita->inisial,
                'latest_pengukuran' => $latestMeasurement,
                'pengukuran_total' => $pengukuranTotal,
                'pengukuran_limit' => $pengukuranPerPage,
                'pengukuran' => $measurements,
                'pengukuran_meta' => [
                    'current_page' => $pengukuranPage,
                    'last_page' => $pengukuranLastPage,
                    'per_page' => $pengukuranPerPage,
                    'total' => $pengukuranTotal,
                    'from' => $pengukuranFrom,
                    'to' => $pengukuranTo,
                ],
                'growth_charts' => $growthCharts,
                'riwayat_layanan_total' => $riwayatLayananTotal,
                'riwayat_layanan_limit' => $riwayatLayananPerPage,
                'riwayat_layanan' => $serviceHistory,
                'riwayat_layanan_meta' => [
                    'current_page' => $riwayatLayananPage,
                    'last_page' => $riwayatLayananLastPage,
                    'per_page' => $riwayatLayananPerPage,
                    'total' => $riwayatLayananTotal,
                    'from' => $riwayatLayananFrom,
                    'to' => $riwayatLayananTo,
                ],
            ],
        ]);
    }

    /**
     * GET /api/kader/monitoring-balita (atau /api/balita)
     * Mengambil daftar balita untuk monitoring beserta status KMS dan rekap statistik.
     * Support query params: search, gender (L|P), status (normal|pendek|sangat_pendek), page, per_page
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));
        $search = $request->query('search');
        $gender = $request->query('gender');  // 'L' atau 'P'
        $status = $request->query('status');  // 'normal' | 'pendek' | 'sangat_pendek'

        // ── 1. Summary Counts Cepat via Database Indexed JOIN ──
        $counts = DB::table('pengukuran as p')
            ->joinSub(function ($query) {
                $query->from('pengukuran as p2')
                    ->join('verifikasi as v2', 'v2.pengukuran_id', '=', 'p2.id')
                    ->where('v2.status', 'terverifikasi')
                    ->select('p2.balita_id', DB::raw('MAX(p2.id) as max_id'))
                    ->groupBy('p2.balita_id');
            }, 'latest', 'latest.max_id', '=', 'p.id')
            ->select('p.status_pertumbuhan', DB::raw('count(*) as total'))
            ->groupBy('p.status_pertumbuhan')
            ->pluck('total', 'p.status_pertumbuhan');

        $totalBalita = Balita::count();
        $countNormal = (int) ($counts['normal'] ?? 0);
        $countPendek = (int) ($counts['pendek'] ?? 0);
        $countSangatPendek = (int) ($counts['sangat pendek'] ?? 0);

        // ── 2. Base query balita ──
        $query = Balita::select([
            'id', 'orang_tua_id', 'nama', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'foto_profil',
        ])->with([
            'orangTua.user:id,nama,no_hp',
            'pengukuran' => function ($q) {
                $q->whereHas('verifikasi', fn ($sub) => $sub->where('status', 'terverifikasi'))
                    ->latest('tanggal_pengukuran')
                    ->limit(1);
            },
        ]);

        // ── 3. Filter Search ──
        if ($search && trim($search) !== '') {
            $s = trim($search);
            $query->where(function ($q) use ($s) {
                $q->where('nama', 'like', "%{$s}%")
                    ->orWhere('nik', 'like', "%{$s}%")
                    ->orWhereHas('orangTua.user', fn ($uq) => $uq->where('nama', 'like', "%{$s}%"));
            });
        }

        // ── 4. Filter Gender ──
        if ($gender && in_array(strtoupper($gender), ['L', 'P'])) {
            $query->where('jenis_kelamin', strtoupper($gender));
        }

        // ── 5. Filter Status via JOIN subquery (tidak tarik semua ke PHP) ──
        if ($status && in_array($status, ['normal', 'pendek', 'sangat_pendek'])) {
            $statusDb = $status === 'sangat_pendek' ? 'sangat pendek' : $status;
            $latestSub = DB::table('pengukuran as p2')
                ->join('verifikasi as v2', 'v2.pengukuran_id', '=', 'p2.id')
                ->where('v2.status', 'terverifikasi')
                ->where('p2.status_pertumbuhan', $statusDb)
                ->select('p2.balita_id', DB::raw('MAX(p2.id) as max_id'))
                ->groupBy('p2.balita_id');

            $query->joinSub($latestSub, 'status_filter', 'status_filter.balita_id', '=', 'balita.id');
        }

        // ── 6. Paginate ──
        $paginated = $query->orderBy('balita.nama')->paginate($perPage);

        // ── 7. Map items ──
        $items = collect($paginated->items())->map(function ($item) {
            $pengukuran = $item->pengukuran->first();

            $statusKey = null;
            $highlightLabel = 'Belum Ada Data Terverifikasi';

            if ($pengukuran) {
                $statusPertumbuhan = strtolower(trim($pengukuran->status_pertumbuhan ?? ''));
                [$statusKey, $highlightLabel] = match ($statusPertumbuhan) {
                    'sangat pendek' => ['danger', 'Perlu Rujukan'],
                    'pendek' => ['warning', 'Perlu Pemantauan'],
                    'normal' => ['success', 'Sesuai KMS'],
                    default => [null, 'Pemantauan Rutin'],
                };
            }

            return [
                'id' => $item->id,
                'nama' => $item->nama,
                'nik' => $item->nik,
                'tanggal_lahir' => $item->tanggal_lahir ? Carbon::parse($item->tanggal_lahir)->format('Y-m-d') : null,
                'jenis_kelamin' => $item->jenis_kelamin,
                'alamat' => $item->orangTua?->alamat,
                'foto_profil' => $item->foto_profil,
                'foto_profil_url' => $item->foto_profil_url,
                'inisial' => $item->inisial,
                'orang_tua' => $item->orangTua ? [
                    'id' => $item->orangTua->id,
                    'nik' => $item->orangTua->nik,
                    'nama' => $item->orangTua->user?->nama,
                    'no_hp' => $item->orangTua->user?->no_hp,
                    'alamat' => $item->orangTua->alamat,
                    'hubungan_dengan_balita' => $item->orangTua->hubungan_dengan_balita,
                ] : null,
                'latest_pengukuran' => $pengukuran ? [
                    'id' => $pengukuran->id,
                    'tanggal_pengukuran' => $pengukuran->tanggal_pengukuran ? Carbon::parse($pengukuran->tanggal_pengukuran)->format('Y-m-d') : null,
                    'berat_badan' => $pengukuran->berat_badan,
                    'tinggi_badan' => $pengukuran->tinggi_badan,
                    'lingkar_kepala' => $pengukuran->lingkar_kepala,
                    'lingkar_lengan_atas' => $pengukuran->lingkar_lengan_atas,
                    'z_score' => $pengukuran->z_score,
                    'status_pertumbuhan' => $pengukuran->status_pertumbuhan,
                ] : null,
                'status_key' => $statusKey,
                'highlight_label' => $highlightLabel,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total' => $totalBalita,
                    'normal' => $countNormal,
                    'pendek' => $countPendek,
                    'sangat_pendek' => $countSangatPendek,
                ],
                'balita' => $items,
                'meta' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                    'from' => $paginated->firstItem() ?? 0,
                    'to' => $paginated->lastItem() ?? 0,
                ],
            ],
        ]);
    }

    /**
     * GET /api/kader/orang-tua
     * Mendapatkan daftar orang tua untuk dropdown form tambah/edit balita.
     * Identik dengan data di BalitaController@create & BalitaController@edit
     */
    public function orangTuaList(): JsonResponse
    {
        $orangTua = OrangTua::with('user')->get()->map(function ($ot) {
            return [
                'id' => $ot->id,
                'nik' => $ot->nik,
                'nama' => $ot->user?->nama,
                'no_hp' => $ot->user?->no_hp,
                'alamat' => $ot->alamat,
                'hubungan_dengan_balita' => $ot->hubungan_dengan_balita,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $orangTua,
        ]);
    }

    /**
     * POST /api/kader/balita
     * Menyimpan data balita baru.
     * Identik dengan App\Http\Controllers\BalitaController@store
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'orang_tua_id' => 'required|exists:orang_tua,id',
            'nama' => 'required|string|max:255|regex:/^[a-zA-Z\s\.\'\-]+$/',
            'nik' => 'required|digits:16|unique:balita,nik',
            'tanggal_lahir' => 'required|date|before_or_equal:today',
            'jenis_kelamin' => 'required|in:L,P',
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
            $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $destination = public_path('uploads/balita');
            if (! file_exists($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $validated['foto_profil'] = 'uploads/balita/'.$filename;
        }

        $balita = Balita::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data balita berhasil ditambahkan.',
            'data' => $balita,
        ], 201);
    }

    /**
     * GET /api/kader/balita/{id}
     * Menampilkan detail satu balita.
     */
    public function show(int|string $id): JsonResponse
    {
        $balita = Balita::with([
            'orangTua.user',
            'pengukuran' => function ($query) {
                $query->whereHas('verifikasi', function ($q) {
                    $q->where('status', 'terverifikasi');
                })->latest('tanggal_pengukuran');
            },
        ])->findOrFail($id);

        $pengukuran = $balita->pengukuran->first();
        $statusKey = null;
        $highlightLabel = 'Belum Ada Data Terverifikasi';

        if ($pengukuran) {
            $statusPertumbuhan = strtolower(trim($pengukuran->status_pertumbuhan ?? ''));
            [$statusKey, $highlightLabel] = match ($statusPertumbuhan) {
                'sangat pendek' => ['danger', 'Perlu Rujukan'],
                'pendek' => ['warning', 'Perlu Pemantauan'],
                'normal' => ['success', 'Sesuai KMS'],
                default => [null, 'Pemantauan Rutin'],
            };
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $balita->id,
                'nama' => $balita->nama,
                'nik' => $balita->nik,
                'tanggal_lahir' => $balita->tanggal_lahir ? Carbon::parse($balita->tanggal_lahir)->format('Y-m-d') : null,
                'jenis_kelamin' => $balita->jenis_kelamin,
                'alamat' => $balita->orangTua?->alamat,
                'foto_profil' => $balita->foto_profil,
                'foto_profil_url' => $balita->foto_profil_url,
                'inisial' => $balita->inisial,
                'orang_tua' => $balita->orangTua ? [
                    'id' => $balita->orangTua->id,
                    'nik' => $balita->orangTua->nik,
                    'nama' => $balita->orangTua->user?->nama,
                    'no_hp' => $balita->orangTua->user?->no_hp,
                    'alamat' => $balita->orangTua->alamat,
                    'hubungan_dengan_balita' => $balita->orangTua->hubungan_dengan_balita,
                ] : null,
                'latest_pengukuran' => $pengukuran ? [
                    'id' => $pengukuran->id,
                    'tanggal_pengukuran' => $pengukuran->tanggal_pengukuran ? Carbon::parse($pengukuran->tanggal_pengukuran)->format('Y-m-d') : null,
                    'berat_badan' => $pengukuran->berat_badan,
                    'tinggi_badan' => $pengukuran->tinggi_badan,
                    'lingkar_kepala' => $pengukuran->lingkar_kepala,
                    'lingkar_lengan_atas' => $pengukuran->lingkar_lengan_atas,
                    'z_score' => $pengukuran->z_score,
                    'status_pertumbuhan' => $pengukuran->status_pertumbuhan,
                ] : null,
                'status_key' => $statusKey,
                'highlight_label' => $highlightLabel,
            ],
        ]);
    }

    /**
     * PUT/PATCH /api/kader/balita/{id}
     * Memperbarui data balita.
     * Identik dengan App\Http\Controllers\BalitaController@update
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $balita = Balita::findOrFail($id);

        $validated = $request->validate([
            'orang_tua_id' => 'required|exists:orang_tua,id',
            'nama' => 'required|string|max:255|regex:/^[a-zA-Z\s\.\'\-]+$/',
            'nik' => 'required|digits:16|unique:balita,nik,'.$id,
            'tanggal_lahir' => 'required|date|before_or_equal:today',
            'jenis_kelamin' => 'required|in:L,P',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'nama.regex' => 'Nama balita hanya boleh berisi huruf, spasi, titik, atau tanda kutip (tidak boleh ada simbol atau angka).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 3 MB.',
        ]);

        if ($request->hasFile('foto_profil')) {
            if ($balita->foto_profil && file_exists(public_path($balita->foto_profil))) {
                @unlink(public_path($balita->foto_profil));
            }
            $file = $request->file('foto_profil');
            $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $destination = public_path('uploads/balita');
            if (! file_exists($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $validated['foto_profil'] = 'uploads/balita/'.$filename;
        }

        $balita->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data balita berhasil diubah.',
            'data' => $balita,
        ]);
    }

    /**
     * DELETE /api/kader/balita/{id}
     * Menghapus data balita.
     * Identik dengan App\Http\Controllers\BalitaController@destroy
     */
    public function destroy(int|string $id): JsonResponse
    {
        $balita = Balita::findOrFail($id);

        if ($balita->foto_profil && file_exists(public_path($balita->foto_profil))) {
            @unlink(public_path($balita->foto_profil));
        }

        $balita->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data balita berhasil dihapus.',
        ]);
    }
}
