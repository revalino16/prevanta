<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Services\JadwalNotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(
        private readonly JadwalNotificationService $notificationService
    ) {}

    public function index(): View
    {
        $now = Carbon::now('Asia/Jakarta');

        $jadwalMendatang = Jadwal::where('tanggal', '>=', $now->toDateString())
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->get();

        $jadwalLewat = Jadwal::where('tanggal', '<', $now->toDateString())
            ->whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->orderByDesc('tanggal')
            ->get();

        $jadwalHariIni = Jadwal::whereDate('tanggal', $now->toDateString())
            ->orderBy('waktu_mulai')
            ->orderBy('jenis_kegiatan')
            ->get();

        $totalBulanIni = Jadwal::whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->count();

        $sudahLewat = Jadwal::where('tanggal', '<', $now->toDateString())
            ->whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->count();

        return view('kader.jadwal', compact(
            'jadwalMendatang',
            'jadwalLewat',
            'jadwalHariIni',
            'totalBulanIni',
            'sudahLewat',
        ));
    }

    public function store(Request $request): RedirectResponse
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

        $request->validate([
            'jenis_kegiatan' => 'required|string|max:100|regex:/^[a-zA-Z0-9\s]+$/',
            'tanggal' => 'required|date|after:today',
            'waktu_mulai' => 'required|date_format:H:i',
            'waktu_selesai' => 'nullable|date_format:H:i|after:waktu_mulai',
            'lokasi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
        ], [
            'jenis_kegiatan.required' => 'Nama atau jenis kegiatan wajib diisi.',
            'jenis_kegiatan.string' => 'Nama atau jenis kegiatan harus berupa teks.',
            'jenis_kegiatan.max' => 'Nama atau jenis kegiatan maksimal 100 karakter.',
            'jenis_kegiatan.regex' => 'Nama atau jenis kegiatan tidak boleh mengandung simbol.',
            'tanggal.required' => 'Tanggal pelaksanaan kegiatan wajib diisi.',
            'tanggal.date' => 'Format tanggal pelaksanaan tidak valid.',
            'tanggal.after' => 'Tanggal pelaksanaan tidak boleh hari ini atau hari yang sudah lewat (minimal H-1 sebelum acara).',
            'waktu_mulai.required' => 'Jam mulai kegiatan wajib diisi.',
            'waktu_mulai.date_format' => 'Format jam mulai tidak valid (HH:MM).',
            'waktu_selesai.date_format' => 'Format jam selesai tidak valid (HH:MM).',
            'waktu_selesai.after' => 'Jam selesai harus lebih akhir daripada jam mulai.',
            'lokasi.string' => 'Lokasi harus berupa teks.',
            'lokasi.max' => 'Lokasi posyandu maksimal 255 karakter.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
        ]);

        $sudahAda = Jadwal::where('jenis_kegiatan', $request->jenis_kegiatan)
            ->whereDate('tanggal', $request->tanggal)
            ->exists();

        if ($sudahAda) {
            return back()
                ->withInput()
                ->withErrors([
                    'jenis_kegiatan' => 'Jadwal kegiatan dengan nama dan tanggal tersebut sudah terdaftar.',
                ]);
        }

        $jadwal = Jadwal::create([
            'users_id' => Auth::id(),
            'jenis_kegiatan' => $request->jenis_kegiatan,
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai.':00',
            'waktu_selesai' => $request->filled('waktu_selesai') ? $request->waktu_selesai.':00' : null,
            'lokasi' => $request->lokasi,
            'keterangan' => $request->keterangan,
        ]);

        try {
            $this->notificationService->notifyJadwalCreated($jadwal);
        } catch (\Throwable $e) {
            Log::warning('Gagal memicu notifikasi jadwal baru (Web): '.$e->getMessage());
        }

        return redirect()->route('kader.jadwal')
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $jadwal = Jadwal::findOrFail($id);
        $jadwal->delete();

        try {
            $this->notificationService->notifyJadwalCancelled($jadwal);
        } catch (\Throwable $e) {
            Log::warning('Gagal memicu notifikasi pembatalan jadwal (Web): '.$e->getMessage());
        }

        return redirect()->route('kader.jadwal')
            ->with('success', 'Jadwal berhasil dihapus.');
    }
}
