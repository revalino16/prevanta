<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use App\Models\ImunisasiBalita;
use App\Models\Pengukuran;
use App\Models\Verifikasi;
use App\Models\VitaminBalita;
use App\Services\KaderRejectionNotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    public function index(): View
    {
        $pengukurans = Pengukuran::query()
            ->with(['balita.orangTua.user'])
            ->where(function ($query) {
                $query->whereDoesntHave('verifikasi')
                    ->orWhereHas('verifikasi', function ($q) {
                        $q->where('status', 'menunggu');
                    });
            })
            ->orderBy('tanggal_pengukuran')
            ->orderBy('id')
            ->get();

        $countNormal = 0;
        $countPendek = 0;
        $countSangatPendek = 0;

        foreach ($pengukurans as $pengukuran) {
            $statusPertumbuhan = $pengukuran->status_pertumbuhan;

            [$pengukuran->status_key, $pengukuran->highlight_label] = match ($statusPertumbuhan) {
                'sangat pendek' => ['danger', 'Perlu Rujukan'],
                'pendek' => ['warning', 'Perlu Pemantauan'],
                'normal' => ['success', 'Sesuai KMS'],
                default => [null, 'Pemantauan Rutin'],
            };

            match ($statusPertumbuhan) {
                'sangat pendek' => $countSangatPendek++,
                'pendek' => $countPendek++,
                'normal' => $countNormal++,
                default => null,
            };
        }

        return view('bidan.verifikasi', compact(
            'pengukurans',
            'countNormal',
            'countPendek',
            'countSangatPendek'
        ));
    }

    public function store(Request $request, int|string $pengukuranId): RedirectResponse
    {
        $validated = $request->validate([
            'tindak_lanjut' => ['required', 'in:tidak_perlu,perlu'],
            'catatan_penyuluhan' => ['nullable', 'string', 'max:5000'],
        ]);

        $pengukuran = Pengukuran::findOrFail($pengukuranId);

        Verifikasi::updateOrCreate(
            ['pengukuran_id' => $pengukuran->id],
            [
                'bidan_id' => (int) $request->user()->id,
                'tanggal_verifikasi' => now('Asia/Jakarta'),
                'status' => 'terverifikasi',
                'tindak_lanjut' => $validated['tindak_lanjut'],
                'catatan_penyuluhan' => $validated['catatan_penyuluhan'] ?? null,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Hasil pengukuran balita '.$pengukuran->balita->nama.' berhasil diverifikasi.');
    }

    public function destroy(int|string $pengukuranId, KaderRejectionNotificationService $notificationService): RedirectResponse
    {
        $pengukuran = Pengukuran::with(['balita', 'verifikasi'])->findOrFail($pengukuranId);

        if ($pengukuran->verifikasi?->status === 'terverifikasi') {
            return redirect()
                ->back()
                ->with('error', 'Pengukuran yang sudah terverifikasi tidak dapat ditolak.');
        }

        $namaBalita = $pengukuran->balita?->nama ?? 'balita';
        $tanggalUkur = $pengukuran->tanggal_pengukuran?->toDateString();

        if ($tanggalUkur !== null) {
            if (Schema::hasTable('imunisasi_balita')) {
                ImunisasiBalita::query()
                    ->where('balita_id', $pengukuran->balita_id)
                    ->where('kader_id', $pengukuran->kader_id)
                    ->whereDate('tanggal_pemberian', $tanggalUkur)
                    ->delete();
            }

            if (Schema::hasTable('vitamin_balita')) {
                VitaminBalita::query()
                    ->where('balita_id', $pengukuran->balita_id)
                    ->where('kader_id', $pengukuran->kader_id)
                    ->whereDate('tanggal_pemberian', $tanggalUkur)
                    ->delete();
            }
        }

        $pengukuran->delete();
        $notificationService->recordRejection($pengukuran);

        return redirect()
            ->back()
            ->with('success', 'Pengukuran '.$namaBalita.' ditolak dan dihapus. Kader dapat melakukan pengukuran ulang.');
    }

    public function export()
    {
        $verifikasi = Verifikasi::with([
            'pengukuran.balita',
        ])
            ->where('status', 'terverifikasi')
            ->orderByDesc('tanggal_verifikasi')
            ->get();

        $pdf = Pdf::loadView(
            'bidan.VerifikasiPDF',
            compact('verifikasi')
        )->setPaper('a4', 'landscape');

        return $pdf->download('rekap-verifikasi-balita.pdf');
    }
}
