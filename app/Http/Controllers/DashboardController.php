<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\Pengukuran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now('Asia/Jakarta');

        $batas023 = $now->copy()->subMonths(24)->toDateString();
        $batas59 = $now->copy()->subMonths(60)->toDateString();

        // 1. Total balita & kelompok usia dihitung dalam satu query ringkasan
        $balitaSummary = Balita::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN tanggal_lahir > ? THEN 1 ELSE 0 END) as total_023,
            SUM(CASE WHEN tanggal_lahir BETWEEN ? AND ? THEN 1 ELSE 0 END) as total_2459
        ', [$batas023, $batas59, $batas023])->first();

        $totalBalita = (int) ($balitaSummary?->total ?? 0);
        $total023 = (int) ($balitaSummary?->total_023 ?? 0);
        $total2459 = (int) ($balitaSummary?->total_2459 ?? 0);

        // 2. Balita diukur bulan ini (unique per balita) — hanya yang terverifikasi
        $hadirDitimbang = Pengukuran::whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
            ->whereMonth('tanggal_pengukuran', $now->month)
            ->whereYear('tanggal_pengukuran', $now->year)
            ->distinct('balita_id')
            ->count('balita_id');

        // 3. Status terbaru per balita (DI BULAN INI) — hanya yang terverifikasi
        $latestIds = Pengukuran::whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
            ->whereMonth('tanggal_pengukuran', $now->month)
            ->whereYear('tanggal_pengukuran', $now->year)
            ->selectRaw('MAX(id) as id')
            ->groupBy('balita_id')
            ->pluck('id');

        // 4. Pengukuran terkini & tanggal lahir balita via JOIN tunggal
        $latestMeasurements = Pengukuran::whereIn('pengukuran.id', $latestIds)
            ->join('balita', 'pengukuran.balita_id', '=', 'balita.id')
            ->select('pengukuran.id', 'pengukuran.status_pertumbuhan', 'balita.tanggal_lahir')
            ->get();

        $giziNormal = 0;
        $pendek = 0;
        $sangatPendek = 0;
        $giziKurang = 0;

        $stat023Normal = 0;
        $stat023Pendek = 0;
        $stat023Sangat = 0;

        $stat2459Normal = 0;
        $stat2459Pendek = 0;
        $stat2459Sangat = 0;

        foreach ($latestMeasurements as $p) {
            $s = strtolower(trim($p->status_pertumbuhan ?? ''));
            if ($s === 'normal') {
                $giziNormal++;
            } elseif ($s === 'pendek') {
                $pendek++;
            } elseif ($s === 'sangat pendek') {
                $sangatPendek++;
            } elseif ($s === 'gizi kurang') {
                $giziKurang++;
            }

            if ($p->tanggal_lahir) {
                $age = Carbon::parse($p->tanggal_lahir)->diffInMonths($now);
                if ($age < 24) {
                    if ($s === 'normal') {
                        $stat023Normal++;
                    } elseif ($s === 'pendek') {
                        $stat023Pendek++;
                    } elseif ($s === 'sangat pendek') {
                        $stat023Sangat++;
                    }
                } elseif ($age >= 24 && $age <= 59) {
                    if ($s === 'normal') {
                        $stat2459Normal++;
                    } elseif ($s === 'pendek') {
                        $stat2459Pendek++;
                    } elseif ($s === 'sangat pendek') {
                        $stat2459Sangat++;
                    }
                }
            }
        }

        $stat023 = [
            'total' => $total023,
            'normal' => $stat023Normal,
            'pendek' => $stat023Pendek,
            'sangat' => $stat023Sangat,
        ];

        $stat2459 = [
            'total' => $total2459,
            'normal' => $stat2459Normal,
            'pendek' => $stat2459Pendek,
            'sangat' => $stat2459Sangat,
        ];

        // Prevalensi stunting (pendek + sangat pendek)
        $totalDiukur = $latestIds->count();
        $stuntingCount = $pendek + $sangatPendek;
        $prevalensi = $totalDiukur > 0
            ? round(($stuntingCount / $totalDiukur) * 100, 1)
            : 0;

        // 5. Tren prevalensi stunting 6 bulan terakhir — satu query agregasi
        [$trenLabels, $trenValues] = $this->trendData($now);

        // 6. Total diukur hari ini — hanya yang terverifikasi
        $totalDiukurHariIni = Pengukuran::whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
            ->whereDate('tanggal_pengukuran', $now->toDateString())
            ->distinct('balita_id')
            ->count('balita_id');

        return view('kader.dashboard', compact(
            'totalBalita',
            'hadirDitimbang',
            'giziNormal',
            'pendek',
            'sangatPendek',
            'giziKurang',
            'prevalensi',
            'stuntingCount',
            'totalDiukur',
            'trenLabels',
            'trenValues',
            'stat023',
            'stat2459',
            'totalDiukurHariIni',
        ));
    }

    public function exportTrendExcel()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Tren Prevalensi');

        // Header tabel
        $sheet->setCellValue('A1', 'Bulan');
        $sheet->setCellValue('B1', 'Prevalensi Stunting (%)');
        $sheet->setCellValue('C1', 'Target Nasional (%)');

        // Ambil data enam bulan terakhir — satu query agregasi
        $now = Carbon::now('Asia/Jakarta');
        [$labels, $values] = $this->trendData($now);

        // Masukkan data ke tabel Excel
        foreach ($labels as $index => $label) {
            $row = $index + 2;

            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $values[$index]);
            $sheet->setCellValue("C{$row}", 14);
        }

        // Atur tampilan tabel
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        foreach (['A', 'B', 'C'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Nama seri grafik
        $seriesLabels = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "'Tren Prevalensi'!\$B\$1",
                null,
                1
            ),
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "'Tren Prevalensi'!\$C\$1",
                null,
                1
            ),
        ];

        // Label bulan pada sumbu horizontal (satu per seri data)
        $categories = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "'Tren Prevalensi'!\$A\$2:\$A\$7",
                null,
                6
            ),
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "'Tren Prevalensi'!\$A\$2:\$A\$7",
                null,
                6
            ),
        ];

        // Nilai untuk kedua garis
        $dataSeriesValues = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Tren Prevalensi'!\$B\$2:\$B\$7",
                null,
                6
            ),
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Tren Prevalensi'!\$C\$2:\$C\$7",
                null,
                6
            ),
        ];

        // Buat satu grafik garis dengan dua seri data
        $series = [
            new DataSeries(
                DataSeries::TYPE_LINECHART,
                DataSeries::GROUPING_STANDARD,
                [0, 1],
                $seriesLabels,
                $categories,
                $dataSeriesValues
            ),
        ];

        $chart = new Chart(
            'trenPrevalensi',
            new Title('Tren Prevalensi Stunting'),
            new Legend(Legend::POSITION_BOTTOM),
            new PlotArea(null, $series)
        );

        $chart->setTopLeftPosition('E2');
        $chart->setBottomRightPosition('N18');

        // Tambahkan grafik asli ke worksheet
        $sheet->addChart($chart);

        // Ekspor file Excel beserta grafiknya
        $filename = 'tren_prevalensi_stunting.xlsx';

        $writer = new Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }

    /**
     * Hitung tren prevalensi stunting 6 bulan terakhir menggunakan satu query agregasi.
     *
     * @return array{0: list<string>, 1: list<float>}
     */
    private function trendData(Carbon $now): array
    {
        $startDate = $now->copy()->subMonths(5)->startOfMonth()->toDateString();
        $endDate = $now->copy()->endOfMonth()->toDateString();

        $driver = DB::connection()->getDriverName();
        $ymSql = $driver === 'sqlite'
            ? "strftime('%Y-%m', tanggal_pengukuran)"
            : "DATE_FORMAT(tanggal_pengukuran, '%Y-%m')";

        // Satu query: jumlah total dan jumlah stunting per bulan
        $rows = Pengukuran::whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
            ->whereBetween('tanggal_pengukuran', [$startDate, $endDate])
            ->selectRaw("
                {$ymSql} AS ym,
                COUNT(*) AS total,
                SUM(CASE WHEN LOWER(TRIM(status_pertumbuhan)) IN ('pendek', 'sangat pendek') THEN 1 ELSE 0 END) AS stunting
            ")
            ->groupByRaw($ymSql)
            ->get()
            ->keyBy('ym');

        $labels = [];
        $values = [];

        for ($i = 5; $i >= 0; $i--) {
            $tgl = $now->copy()->subMonths($i);
            $ym = $tgl->format('Y-m');
            $row = $rows->get($ym);
            $total = (int) ($row?->total ?? 0);
            $stunting = (int) ($row?->stunting ?? 0);

            $labels[] = $tgl->isoFormat('MMM YYYY');
            $values[] = $total > 0 ? round(($stunting / $total) * 100, 1) : 0;
        }

        return [$labels, $values];
    }
}
