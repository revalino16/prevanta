<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Services\JadwalNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class JadwalController extends Controller
{
    public function __construct(
        private readonly JadwalNotificationService $notificationService
    ) {}

    /**
     * GET /api/kader/jadwal & /api/ortu/jadwal
     */
    public function index(): JsonResponse
    {
        $now = Carbon::now('Asia/Jakarta');

        $jadwalMendatang = Jadwal::where('tanggal', '>=', $now->toDateString())
            ->orderBy('tanggal', 'asc')
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        $jadwalLewat = Jadwal::where('tanggal', '<', $now->toDateString())
            ->whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->orderByDesc('tanggal')
            ->get();

        $jadwalHariIni = Jadwal::whereDate('tanggal', $now->toDateString())
            ->orderBy('waktu_mulai', 'asc')
            ->orderBy('jenis_kegiatan', 'asc')
            ->get();

        $totalBulanIni = Jadwal::whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->count();

        $sudahLewat = Jadwal::where('tanggal', '<', $now->toDateString())
            ->whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->count();

        $formatJadwal = fn (Jadwal $j) => [
            'id' => $j->id,
            'users_id' => $j->users_id,
            'jenis_kegiatan' => $j->jenis_kegiatan,
            'tanggal' => $j->tanggal ? Carbon::parse($j->tanggal)->format('Y-m-d') : null,
            'waktu_mulai' => $j->waktu_mulai_short,
            'waktu_selesai' => $j->waktu_selesai_short,
            'waktu_label' => $j->waktu_label,
            'lokasi' => $j->lokasi,
            'keterangan' => $j->keterangan,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'statistik' => [
                    'total_bulan_ini' => $totalBulanIni,
                    'sudah_lewat' => $sudahLewat,
                ],
                'jadwal_hari_ini' => $jadwalHariIni->map($formatJadwal),
                'jadwal_mendatang' => $jadwalMendatang->map($formatJadwal),
                'jadwal_lewat' => $jadwalLewat->map($formatJadwal),
            ],
        ]);
    }

    /**
     * POST /api/kader/jadwal
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'waktu_mulai' => $request->filled('waktu_mulai')
                ? substr(trim((string) $request->input('waktu_mulai')), 0, 5)
                : '08:00',
            'waktu_selesai' => $request->filled('waktu_selesai')
                ? substr(trim((string) $request->input('waktu_selesai')), 0, 5)
                : '11:30',
            'lokasi' => $request->filled('lokasi')
                ? trim((string) $request->input('lokasi'))
                : Jadwal::DEFAULT_LOKASI,
        ]);

        $validated = $request->validate([
            'jenis_kegiatan' => 'required|string|max:100|regex:/^[a-zA-Z0-9\s]+$/',
            'tanggal' => 'required|date|after_or_equal:today',
            'waktu_mulai' => 'required|date_format:H:i',
            'waktu_selesai' => 'nullable|date_format:H:i|after:waktu_mulai',
            'lokasi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
        ], [
            'jenis_kegiatan.regex' => 'Nama atau jenis kegiatan tidak boleh mengandung simbol.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh hari yang sudah lewat.',
            'waktu_mulai.date_format' => 'Format jam mulai harus HH:MM (contoh: 08:00).',
            'waktu_selesai.date_format' => 'Format jam selesai harus HH:MM (contoh: 11:30).',
            'waktu_selesai.after' => 'Jam selesai harus lebih akhir daripada jam mulai.',
        ]);

        $jadwal = Jadwal::create([
            'users_id' => $request->user()?->id ?? Auth::id(),
            'jenis_kegiatan' => $validated['jenis_kegiatan'],
            'tanggal' => $validated['tanggal'],
            'waktu_mulai' => $validated['waktu_mulai'].':00',
            'waktu_selesai' => ! empty($validated['waktu_selesai']) ? $validated['waktu_selesai'].':00' : null,
            'lokasi' => $validated['lokasi'] ?? Jadwal::DEFAULT_LOKASI,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        try {
            $this->notificationService->notifyJadwalCreated($jadwal);
        } catch (\Throwable $e) {
            Log::warning('Gagal memicu notifikasi jadwal baru (API): '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil ditambahkan.',
            'data' => [
                'id' => $jadwal->id,
                'users_id' => $jadwal->users_id,
                'jenis_kegiatan' => $jadwal->jenis_kegiatan,
                'tanggal' => Carbon::parse($jadwal->tanggal)->format('Y-m-d'),
                'waktu_mulai' => $jadwal->waktu_mulai_short,
                'waktu_selesai' => $jadwal->waktu_selesai_short,
                'waktu_label' => $jadwal->waktu_label,
                'lokasi' => $jadwal->lokasi,
                'keterangan' => $jadwal->keterangan,
            ],
        ], 201);
    }

    /**
     * GET /api/kader/jadwal/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $jadwal = Jadwal::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $jadwal->id,
                'users_id' => $jadwal->users_id,
                'jenis_kegiatan' => $jadwal->jenis_kegiatan,
                'tanggal' => $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->format('Y-m-d') : null,
                'waktu_mulai' => $jadwal->waktu_mulai_short,
                'waktu_selesai' => $jadwal->waktu_selesai_short,
                'waktu_label' => $jadwal->waktu_label,
                'lokasi' => $jadwal->lokasi,
                'keterangan' => $jadwal->keterangan,
            ],
        ]);
    }

    /**
     * PUT/PATCH /api/kader/jadwal/{id}
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $jadwal = Jadwal::findOrFail($id);

        if ($request->filled('waktu_mulai')) {
            $request->merge(['waktu_mulai' => substr(trim((string) $request->input('waktu_mulai')), 0, 5)]);
        }
        if ($request->filled('waktu_selesai')) {
            $request->merge(['waktu_selesai' => substr(trim((string) $request->input('waktu_selesai')), 0, 5)]);
        }

        $validated = $request->validate([
            'jenis_kegiatan' => 'sometimes|string|max:100|regex:/^[a-zA-Z0-9\s]+$/',
            'tanggal' => 'sometimes|date',
            'waktu_mulai' => 'sometimes|nullable|date_format:H:i',
            'waktu_selesai' => 'sometimes|nullable|date_format:H:i',
            'lokasi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
        ], [
            'jenis_kegiatan.regex' => 'Nama atau jenis kegiatan tidak boleh mengandung simbol.',
            'waktu_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'waktu_selesai.date_format' => 'Format jam selesai harus HH:MM.',
        ]);

        if (! empty($validated['waktu_mulai'])) {
            $validated['waktu_mulai'] .= ':00';
        }
        if (! empty($validated['waktu_selesai'])) {
            $validated['waktu_selesai'] .= ':00';
        }

        $jadwal->update($validated);
        $jadwal->refresh();

        try {
            $this->notificationService->notifyJadwalUpdated($jadwal);
        } catch (\Throwable $e) {
            Log::warning('Gagal memicu notifikasi perubahan jadwal (API): '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil diperbarui.',
            'data' => [
                'id' => $jadwal->id,
                'users_id' => $jadwal->users_id,
                'jenis_kegiatan' => $jadwal->jenis_kegiatan,
                'tanggal' => $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->format('Y-m-d') : null,
                'waktu_mulai' => $jadwal->waktu_mulai_short,
                'waktu_selesai' => $jadwal->waktu_selesai_short,
                'waktu_label' => $jadwal->waktu_label,
                'lokasi' => $jadwal->lokasi,
                'keterangan' => $jadwal->keterangan,
            ],
        ]);
    }

    /**
     * DELETE /api/kader/jadwal/{id}
     * Menggunakan SoftDeletes + kirim push pembatalan real-time.
     */
    public function destroy(int|string $id): JsonResponse
    {
        $jadwal = Jadwal::findOrFail($id);
        $jadwal->delete();

        try {
            $this->notificationService->notifyJadwalCancelled($jadwal);
        } catch (\Throwable $e) {
            Log::warning('Gagal memicu notifikasi pembatalan jadwal (API): '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }
}
