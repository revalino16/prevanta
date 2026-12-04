<?php

namespace Database\Seeders;

use App\Models\Balita;
use App\Models\ImunisasiBalita;
use App\Models\Jadwal;
use App\Models\JenisImunisasi;
use App\Models\JenisVitamin;
use App\Models\OrangTua;
use App\Models\Pengukuran;
use App\Models\Users;
use App\Models\Verifikasi;
use App\Models\VitaminBalita;
use App\Support\AnthropometricMeasurementLimits;
use App\Support\HeightForAgeZScoreCalculator;
use App\Support\WhoWeightGrowthReferences;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrangTuaBalitaSeeder extends Seeder
{
    /**
     * Run the database seeds for testing the mobile and web applications.
     */
    public function run(): void
    {
        $kader = $this->ensureKaderExists();
        $bidan = $this->ensureBidanExists();
        $calculator = app(HeightForAgeZScoreCalculator::class);
        $weightReferences = app(WhoWeightGrowthReferences::class);

        $this->seedJenisImunisasiDanVitamin();
        $this->seedJadwalPosyandu($kader);

        $parents = $this->getDummyParentData($calculator, $weightReferences);
        $allowedParentEmails = array_column($parents, 'email');
        $allowedChildNiks = [];
        foreach ($parents as $parentData) {
            foreach ($parentData['children'] as $childData) {
                $allowedChildNiks[] = $childData['nik'];
            }
        }

        // Hapus akun orang tua lama di luar 3 akun seeder terbaru beserta relasinya
        $obsoleteParentIds = Users::where('role', 'orang_tua')
            ->whereNotIn('email', $allowedParentEmails)
            ->pluck('id');

        if ($obsoleteParentIds->isNotEmpty()) {
            $obsoleteOrangTuaIds = OrangTua::whereIn('users_id', $obsoleteParentIds)->pluck('id');
            if ($obsoleteOrangTuaIds->isNotEmpty()) {
                Balita::whereIn('orang_tua_id', $obsoleteOrangTuaIds)->delete();
                OrangTua::whereIn('id', $obsoleteOrangTuaIds)->delete();
            }
            Users::whereIn('id', $obsoleteParentIds)->delete();
        }

        // Hapus balita dummy lama milik 3 akun utama yang NIK-nya sudah diganti di seeder terbaru
        Balita::whereIn('nik', [
            '3512011205240001',
            '3512015508250002',
            '3512011409240003',
            '3512012011240004',
            '3512014512230005',
            '3512010807260006',
        ])->whereNotIn('nik', $allowedChildNiks)->delete();

        foreach ($parents as $parentData) {
            $existingOrangTua = OrangTua::where('nik', $parentData['nik'])->first();

            if ($existingOrangTua && $existingOrangTua->user) {
                $user = $existingOrangTua->user;
                $user->update([
                    'nama' => $parentData['nama'],
                    'email' => $parentData['email'],
                    'password' => Hash::make($parentData['password']),
                    'no_hp' => $parentData['no_hp'],
                    'role' => 'orang_tua',
                ]);
            } else {
                $user = Users::updateOrCreate(
                    ['email' => $parentData['email']],
                    [
                        'nama' => $parentData['nama'],
                        'password' => Hash::make($parentData['password']),
                        'no_hp' => $parentData['no_hp'],
                        'role' => 'orang_tua',
                    ]
                );
            }

            $orangTua = OrangTua::updateOrCreate(
                ['users_id' => $user->id],
                [
                    'nik' => $parentData['nik'],
                    'hubungan_dengan_balita' => $parentData['hubungan_dengan_balita'],
                    'jenis_kelamin' => $parentData['jenis_kelamin'],
                    'alamat' => $parentData['alamat'],
                ]
            );

            foreach ($parentData['children'] as $childData) {
                $balita = Balita::updateOrCreate(
                    ['nik' => $childData['nik']],
                    [
                        'orang_tua_id' => $orangTua->id,
                        'nama' => $childData['nama'],
                        'tanggal_lahir' => $childData['tanggal_lahir'],
                        'jenis_kelamin' => $childData['jenis_kelamin'],
                    ]
                );

                if (! empty($childData['measurements'])) {
                    $birthDate = Carbon::parse($childData['tanggal_lahir']);
                    $seededMeasurementDates = array_column($childData['measurements'], 'tanggal_pengukuran');

                    // Hapus pengukuran dummy lama di luar rentang bulanan terbaru agar grafik tidak duplikat atau loncat
                    $obsoleteMeasurementIds = Pengukuran::where('balita_id', $balita->id)
                        ->whereNotIn('tanggal_pengukuran', $seededMeasurementDates)
                        ->pluck('id');

                    if ($obsoleteMeasurementIds->isNotEmpty()) {
                        Verifikasi::whereIn('pengukuran_id', $obsoleteMeasurementIds)->delete();
                        Pengukuran::whereIn('id', $obsoleteMeasurementIds)->delete();
                    }

                    foreach ($childData['measurements'] as $measurementData) {
                        $measurementDate = Carbon::parse($measurementData['tanggal_pengukuran']);
                        $posisiPengukuran = $birthDate->diffInDays($measurementDate) <= 730 ? 'terlentang' : 'berdiri';
                        $zScore = $calculator->calculate(
                            $childData['jenis_kelamin'],
                            $birthDate,
                            $measurementDate,
                            (float) $measurementData['tinggi_badan'],
                            $posisiPengukuran,
                        );
                        $statusPertumbuhan = $calculator->status($zScore);

                        $pengukuran = Pengukuran::updateOrCreate(
                            [
                                'balita_id' => $balita->id,
                                'tanggal_pengukuran' => $measurementData['tanggal_pengukuran'],
                            ],
                            [
                                'kader_id' => $kader->id,
                                'berat_badan' => $measurementData['berat_badan'],
                                'tinggi_badan' => $measurementData['tinggi_badan'],
                                'posisi_pengukuran' => $posisiPengukuran,
                                'lingkar_kepala' => $measurementData['lingkar_kepala'],
                                'lingkar_lengan_atas' => $measurementData['lingkar_lengan_atas'],
                                'z_score' => $zScore,
                                'status_pertumbuhan' => $statusPertumbuhan,
                            ]
                        );

                        if (! empty($measurementData['verifikasi'])) {
                            Verifikasi::updateOrCreate(
                                ['pengukuran_id' => $pengukuran->id],
                                [
                                    'bidan_id' => $bidan->id,
                                    'tanggal_verifikasi' => $measurementData['verifikasi']['tanggal_verifikasi'],
                                    'status' => $measurementData['verifikasi']['status'],
                                    'catatan_penyuluhan' => $measurementData['verifikasi']['catatan_penyuluhan'],
                                    'tindak_lanjut' => $measurementData['verifikasi']['tindak_lanjut'],
                                ]
                            );
                        } else {
                            // Pengukuran dari kader yang belum diverifikasi bidan tidak memiliki baris verifikasi terverifikasi
                            Verifikasi::where('pengukuran_id', $pengukuran->id)->delete();
                        }
                    }
                }

                if (! empty($childData['immunizations'])) {
                    foreach ($childData['immunizations'] as $imunisasiData) {
                        $jenis = JenisImunisasi::where('nama_imunisasi', 'LIKE', '%'.$imunisasiData['nama'].'%')->first();
                        if ($jenis) {
                            ImunisasiBalita::updateOrCreate(
                                [
                                    'balita_id' => $balita->id,
                                    'jenis_imunisasi_id' => $jenis->id,
                                ],
                                [
                                    'kader_id' => $kader->id,
                                    'tanggal_pemberian' => $imunisasiData['tanggal'],
                                    'status' => $imunisasiData['status'],
                                ]
                            );
                        }
                    }
                }

                if (! empty($childData['vitamins'])) {
                    foreach ($childData['vitamins'] as $vitaminData) {
                        $jenis = JenisVitamin::where('nama_vitamin', 'LIKE', '%'.$vitaminData['nama'].'%')->first();
                        if ($jenis) {
                            VitaminBalita::updateOrCreate(
                                [
                                    'balita_id' => $balita->id,
                                    'jenis_vitamin_id' => $jenis->id,
                                ],
                                [
                                    'kader_id' => $kader->id,
                                    'tanggal_pemberian' => $vitaminData['tanggal'],
                                    'status' => $vitaminData['status'],
                                ]
                            );
                        }
                    }
                }
            }
        }
    }

    /**
     * Pastikan akun kader tersedia untuk relasi pencatatan.
     */
    protected function ensureKaderExists(): Users
    {
        return Users::firstOrCreate(
            ['email' => 'kader@prevanta.id'],
            [
                'nama' => 'Ibu Kader Mawar',
                'password' => Hash::make('password123'),
                'no_hp' => '081234567890',
                'role' => 'kader',
            ]
        );
    }

    /**
     * Pastikan akun bidan tersedia untuk relasi verifikasi.
     */
    protected function ensureBidanExists(): Users
    {
        return Users::firstOrCreate(
            ['email' => 'bidan@prevanta.id'],
            [
                'nama' => 'Bidan Mawar',
                'password' => Hash::make('password123'),
                'no_hp' => '081234567891',
                'role' => 'bidan',
            ]
        );
    }

    /**
     * Seed master data jenis imunisasi dan jenis vitamin jika belum ada.
     */
    protected function seedJenisImunisasiDanVitamin(): void
    {
        $this->call([
            JenisImunisasiSeeder::class,
            JenisVitaminSeeder::class,
        ]);
    }

    /**
     * Seed agenda kegiatan posyandu mendatang untuk pengujian API dashboard mobile.
     */
    protected function seedJadwalPosyandu(Users $kader): void
    {
        $jadwalItems = [
            [
                'jenis_kegiatan' => 'Posyandu Rutin & Penimbangan Balita',
                'tanggal' => Carbon::today()->addDays(3)->toDateString(),
                'lokasi' => 'Balai RW 01 Posyandu Mawar',
                'keterangan' => 'Penimbangan berat badan, pengukuran panjang/tinggi badan, dan pemantauan tumbuh kembang.',
            ],
            [
                'jenis_kegiatan' => 'Bulan Imunisasi & Pembagian Vitamin A',
                'tanggal' => Carbon::today()->addDays(10)->toDateString(),
                'lokasi' => 'Puskesmas Pembantu Sukamaju',
                'keterangan' => 'Pemberian vitamin A dosis tinggi dan imunisasi lengkap balita.',
            ],
            [
                'jenis_kegiatan' => 'Penyuluhan Pencegahan Stunting & MP-ASI',
                'tanggal' => Carbon::today()->addDays(20)->toDateString(),
                'lokasi' => 'Balai Desa Rowo Indah',
                'keterangan' => 'Edukasi pengolahan makanan bergizi tinggi protein hewani bersama Bidan Desa.',
            ],
        ];

        foreach ($jadwalItems as $item) {
            Jadwal::firstOrCreate(
                [
                    'jenis_kegiatan' => $item['jenis_kegiatan'],
                    'tanggal' => $item['tanggal'],
                ],
                [
                    'users_id' => $kader->id,
                    'lokasi' => $item['lokasi'],
                    'keterangan' => $item['keterangan'],
                ]
            );
        }
    }

    /**
     * Daftar akun orang tua dan balita dummy dengan riwayat pengukuran penuh dari usia 1 bulan hingga usia saat ini.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getDummyParentData(
        HeightForAgeZScoreCalculator $calculator,
        WhoWeightGrowthReferences $weightReferences,
    ): array {
        $today = Carbon::today();
        // Kunci hari maksimal ke tanggal 28 agar penambahan bulan tidak pernah overflow di Februari
        // sehingga setiap bulan ke-1..N memiliki selisih tepat N bulan dari tanggal lahir.
        $anchorDate = $today->copy()->setDay(min($today->day, 28));

        $rayyanBirthDate = $anchorDate->copy()->subMonths(60);
        $aisyahBirthDate = $anchorDate->copy()->subMonths(24);
        $arkaBirthDate = $anchorDate->copy()->subMonths(3);
        $kenzoBirthDate = $anchorDate->copy()->subMonths(24);
        $nadiaBirthDate = $anchorDate->copy()->subMonths(6);
        $clarissaBirthDate = $anchorDate->copy()->subMonths(48);
        $danendraBirthDate = $anchorDate->copy()->subMonths(9);

        return [
            // =========================================================================
            // AKUN 1: Siti Aminah (3 Anak: 5 tahun [Normal], 2 tahun [Pendek], 3 bulan [Belum Verifikasi Bidan])
            // =========================================================================
            [
                'nama' => 'Siti Aminah',
                'email' => 'orangtua@gmail.com',
                'password' => 'password123',
                'no_hp' => '081234567001',
                'nik' => '3512015203900001',
                'hubungan_dengan_balita' => 'orangtua',
                'jenis_kelamin' => 'P',
                'alamat' => 'Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju',
                'children' => [
                    [
                        'nama' => 'Muhammad Rayyan Al Fatih',
                        'nik' => '3512011205210001',
                        'tanggal_lahir' => $rayyanBirthDate->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'L',
                            birthDate: $rayyanBirthDate,
                            ageMonths: 60,
                            startZScore: -0.08,
                            endZScore: 0.05,
                            weightZStart: -0.05,
                            weightZEnd: 0.08,
                            verified: true,
                            curvePower: 1.0,
                            waveAmplitude: 0.12,
                            wavePhase: 0.2,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $rayyanBirthDate->copy()->addDays(2)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $rayyanBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $rayyanBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'DPT-HB-Hib 1', 'tanggal' => $rayyanBirthDate->copy()->addMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Campak Rubella (MR 1)', 'tanggal' => $rayyanBirthDate->copy()->addMonths(9)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $anchorDate->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Obat Cacing', 'tanggal' => $anchorDate->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Aisyah Humaira',
                        'nik' => '3512015508240002',
                        'tanggal_lahir' => $aisyahBirthDate->toDateString(),
                        'jenis_kelamin' => 'P',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'P',
                            birthDate: $aisyahBirthDate,
                            ageMonths: 24,
                            startZScore: -0.75,
                            endZScore: -2.45,
                            weightZStart: -0.25,
                            weightZEnd: -0.45,
                            verified: true,
                            curvePower: 0.85,
                            waveAmplitude: 0.08,
                            wavePhase: 0.7,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $aisyahBirthDate->copy()->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $aisyahBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $aisyahBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Campak Rubella (MR 1)', 'tanggal' => $aisyahBirthDate->copy()->addMonths(9)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $aisyahBirthDate->copy()->addMonths(10)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $anchorDate->copy()->subMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Arka Putra Pratama',
                        'nik' => '3512010809260003',
                        'tanggal_lahir' => $arkaBirthDate->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'L',
                            birthDate: $arkaBirthDate,
                            ageMonths: 3,
                            startZScore: -0.10,
                            endZScore: -0.15,
                            weightZStart: -0.05,
                            weightZEnd: -0.10,
                            verified: false,
                            curvePower: 1.0,
                            waveAmplitude: 0.04,
                            wavePhase: 0.3,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $arkaBirthDate->copy()->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $arkaBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $arkaBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [],
                    ],
                ],
            ],

            // =========================================================================
            // AKUN 2: Budi Santoso (2 Anak: 2 tahun [Sangat Pendek], 6 bulan [Normal])
            // =========================================================================
            [
                'nama' => 'Budi Santoso',
                'email' => 'budi.santoso@gmail.com',
                'password' => 'password123',
                'no_hp' => '081234567002',
                'nik' => '3512011006880002',
                'hubungan_dengan_balita' => 'orangtua',
                'jenis_kelamin' => 'L',
                'alamat' => 'Dusun Krajan, RT 01/RW 03, Desa Karangharjo',
                'children' => [
                    [
                        'nama' => 'Kenzo Al Ghifari',
                        'nik' => '3512011409240004',
                        'tanggal_lahir' => $kenzoBirthDate->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'L',
                            birthDate: $kenzoBirthDate,
                            ageMonths: 24,
                            startZScore: -1.45,
                            endZScore: -3.55,
                            weightZStart: -0.45,
                            weightZEnd: -1.35,
                            verified: true,
                            curvePower: 0.85,
                            waveAmplitude: 0.08,
                            wavePhase: 1.1,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $kenzoBirthDate->copy()->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $kenzoBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $kenzoBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $kenzoBirthDate->copy()->addMonths(10)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $anchorDate->copy()->subMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Nadia Putri Rahayu',
                        'nik' => '3512015006260005',
                        'tanggal_lahir' => $nadiaBirthDate->toDateString(),
                        'jenis_kelamin' => 'P',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'P',
                            birthDate: $nadiaBirthDate,
                            ageMonths: 6,
                            startZScore: 0.02,
                            endZScore: 0.12,
                            weightZStart: 0.00,
                            weightZEnd: 0.10,
                            verified: true,
                            curvePower: 1.0,
                            waveAmplitude: 0.06,
                            wavePhase: 0.5,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $nadiaBirthDate->copy()->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $nadiaBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $nadiaBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'DPT-HB-Hib 1', 'tanggal' => $nadiaBirthDate->copy()->addMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $anchorDate->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // AKUN 3: Ratna Dewi Sari (2 Anak: 4 tahun [Pendek], 9 bulan [Normal - Pulih dari Stunting])
            // =========================================================================
            [
                'nama' => 'Ratna Dewi Sari',
                'email' => 'ratna.sari@gmail.com',
                'password' => 'password123',
                'no_hp' => '081234567003',
                'nik' => '3512016508930003',
                'hubungan_dengan_balita' => 'orangtua',
                'jenis_kelamin' => 'P',
                'alamat' => 'Jl. Anggrek No. 5, RT 03/RW 02, Desa Rowo Indah',
                'children' => [
                    [
                        'nama' => 'Clarissa Putri Maharani',
                        'nik' => '3512016212220006',
                        'tanggal_lahir' => $clarissaBirthDate->toDateString(),
                        'jenis_kelamin' => 'P',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'P',
                            birthDate: $clarissaBirthDate,
                            ageMonths: 48,
                            startZScore: -0.85,
                            endZScore: -2.45,
                            weightZStart: -0.25,
                            weightZEnd: -0.40,
                            verified: true,
                            curvePower: 0.55,
                            waveAmplitude: 0.10,
                            wavePhase: 1.4,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $clarissaBirthDate->copy()->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $clarissaBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $clarissaBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Campak Rubella (MR 1)', 'tanggal' => $clarissaBirthDate->copy()->addMonths(9)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $anchorDate->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Obat Cacing', 'tanggal' => $anchorDate->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Danendra Bilal Pratama',
                        'nik' => '3512012003260007',
                        'tanggal_lahir' => $danendraBirthDate->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => $this->buildMonthlyMeasurements(
                            calculator: $calculator,
                            weightReferences: $weightReferences,
                            sex: 'L',
                            birthDate: $danendraBirthDate,
                            ageMonths: 9,
                            startZScore: -3.20,
                            endZScore: -1.55,
                            weightZStart: -0.45,
                            weightZEnd: -0.10,
                            verified: true,
                            curvePower: 2.8,
                            waveAmplitude: 0.06,
                            wavePhase: 0.9,
                        ),
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $danendraBirthDate->copy()->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $danendraBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $danendraBirthDate->copy()->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $danendraBirthDate->copy()->addMonths(6)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Bangun rangkaian pengukuran bulanan yang utuh dari usia 1 bulan hingga usia balita saat ini.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildMonthlyMeasurements(
        HeightForAgeZScoreCalculator $calculator,
        WhoWeightGrowthReferences $weightReferences,
        string $sex,
        Carbon $birthDate,
        int $ageMonths,
        float $startZScore,
        float $endZScore,
        float $weightZStart,
        float $weightZEnd,
        bool $verified,
        float $curvePower = 1.0,
        float $waveAmplitude = 0.08,
        float $wavePhase = 0.0,
    ): array {
        $measurements = [];
        $previousHeight = 0.0;
        $previousWeight = 0.0;
        $previousHead = 0.0;
        $previousArm = 0.0;

        for ($month = 1; $month <= $ageMonths; $month++) {
            $progress = $ageMonths > 1 ? ($month - 1) / ($ageMonths - 1) : 1.0;
            $easedProgress = $progress ** $curvePower;
            $wave = sin(($month * 0.55) + $wavePhase) * $waveAmplitude * sin(M_PI * $progress);

            $targetZScore = $startZScore + (($endZScore - $startZScore) * $easedProgress) + $wave;
            $targetWeightZScore = $weightZStart + (($weightZEnd - $weightZStart) * $easedProgress) + ($wave * 0.5);

            $measurementDate = $birthDate->copy()->addMonths($month);
            $posisiPengukuran = $birthDate->diffInDays($measurementDate) <= 730 ? 'terlentang' : 'berdiri';

            $tinggiBadan = $this->calculateHeightForTargetZScore(
                $calculator,
                $sex,
                $birthDate,
                $measurementDate,
                $posisiPengukuran,
                $targetZScore,
                $month,
            );

            if ($previousHeight > 0.0 && $tinggiBadan < $previousHeight + 0.1) {
                $tinggiBadan = round($previousHeight + 0.1, 2);
            }

            $beratBadan = $this->calculateWeightForLengthHeight(
                $weightReferences,
                $sex,
                $tinggiBadan,
                $targetWeightZScore,
            );

            if ($previousWeight > 0.0 && $beratBadan < $previousWeight + 0.05) {
                $beratBadan = round($previousWeight + 0.05, 2);
            }

            $lingkarKepala = $this->calculateHeadCircumference($sex, $month, $targetZScore);
            if ($previousHead > 0.0 && $lingkarKepala < $previousHead + 0.05) {
                $lingkarKepala = round($previousHead + 0.05, 2);
            }

            $lingkarLenganAtas = $this->calculateArmCircumference($sex, $month, $targetZScore);
            if ($previousArm > 0.0 && $lingkarLenganAtas < $previousArm + 0.02) {
                $lingkarLenganAtas = round($previousArm + 0.02, 2);
            }

            $actualZScore = $calculator->calculate(
                $sex,
                $birthDate,
                $measurementDate,
                $tinggiBadan,
                $posisiPengukuran,
            );
            $statusPertumbuhan = $calculator->status($actualZScore);

            $measurements[] = [
                'tanggal_pengukuran' => $measurementDate->toDateString(),
                'berat_badan' => $beratBadan,
                'tinggi_badan' => $tinggiBadan,
                'lingkar_kepala' => $lingkarKepala,
                'lingkar_lengan_atas' => $lingkarLenganAtas,
                'verifikasi' => $verified ? [
                    'tanggal_verifikasi' => $measurementDate->toDateString(),
                    'status' => 'terverifikasi',
                    'catatan_penyuluhan' => $this->counselingNoteForMeasurement($statusPertumbuhan, $month),
                    'tindak_lanjut' => $statusPertumbuhan === 'normal' ? 'tidak_perlu' : 'perlu',
                ] : null,
            ];

            $previousHeight = $tinggiBadan;
            $previousWeight = $beratBadan;
            $previousHead = $lingkarKepala;
            $previousArm = $lingkarLenganAtas;
        }

        return $measurements;
    }

    /**
     * Hitung tinggi/panjang badan (cm) yang sesuai dengan target Z-score TB/U WHO pada tanggal pengukuran.
     */
    protected function calculateHeightForTargetZScore(
        HeightForAgeZScoreCalculator $calculator,
        string $sex,
        Carbon $birthDate,
        Carbon $measurementDate,
        string $posisiPengukuran,
        float $targetZScore,
        int $month,
    ): float {
        $reference = HeightForAgeZScoreCalculator::getReferenceForMonth($sex, $month);
        $height = $reference['median'] + ($targetZScore * $reference['sd']);

        // Satu langkah koreksi linear menyelaraskan nilai terhadap interpolasi mingguan/harian & tahun kabisat kalkulator
        $z0 = $calculator->calculate($sex, $birthDate, $measurementDate, $height, $posisiPengukuran);
        $z1 = $calculator->calculate($sex, $birthDate, $measurementDate, $height + 1.0, $posisiPengukuran);
        $slope = $z1 - $z0;

        if (abs($slope) > 0.0001) {
            $height += ($targetZScore - $z0) / $slope;
        }

        return round(
            max(
                AnthropometricMeasurementLimits::HEIGHT_MIN_CM,
                min(AnthropometricMeasurementLimits::HEIGHT_MAX_CM, $height)
            ),
            2
        );
    }

    /**
     * Hitung berat badan (kg) proporsional dari tabel referensi WHO BB/PB-TB agar grafik BB/U dan BB/TB tetap selaras.
     */
    protected function calculateWeightForLengthHeight(
        WhoWeightGrowthReferences $weightReferences,
        string $sex,
        float $heightCm,
        float $targetZScore,
    ): float {
        $rows = $weightReferences->weightForLengthHeight($sex);
        $minHeight = $rows[0][0];
        $maxHeight = $rows[count($rows) - 1][0];
        $clampedHeight = max($minHeight, min($maxHeight, $heightCm));

        $lowerRow = $rows[0];
        $upperRow = $rows[count($rows) - 1];

        foreach ($rows as $index => $row) {
            if ($row[0] >= $clampedHeight) {
                $upperRow = $row;
                $lowerRow = $rows[max(0, $index - 1)];
                break;
            }
        }

        $span = $upperRow[0] - $lowerRow[0];
        $ratio = $span > 0.0 ? ($clampedHeight - $lowerRow[0]) / $span : 0.0;

        $sdMinus3 = $lowerRow[1] + (($upperRow[1] - $lowerRow[1]) * $ratio);
        $sdMinus2 = $lowerRow[2] + (($upperRow[2] - $lowerRow[2]) * $ratio);
        $median = $lowerRow[3] + (($upperRow[3] - $lowerRow[3]) * $ratio);
        $sdPlus2 = $lowerRow[4] + (($upperRow[4] - $lowerRow[4]) * $ratio);
        $sdPlus3 = $lowerRow[5] + (($upperRow[5] - $lowerRow[5]) * $ratio);

        if ($targetZScore >= 0.0) {
            $weight = $targetZScore <= 2.0
                ? $median + (($sdPlus2 - $median) * ($targetZScore / 2.0))
                : $sdPlus2 + (($sdPlus3 - $sdPlus2) * ($targetZScore - 2.0));
        } else {
            $absZ = abs($targetZScore);
            $weight = $absZ <= 2.0
                ? $median - (($median - $sdMinus2) * ($absZ / 2.0))
                : $sdMinus2 - (($sdMinus2 - $sdMinus3) * ($absZ - 2.0));
        }

        return round(
            max(
                AnthropometricMeasurementLimits::WEIGHT_MIN_KG,
                min(AnthropometricMeasurementLimits::WEIGHT_MAX_KG, $weight)
            ),
            2
        );
    }

    /**
     * Estimasi lingkar kepala (cm) berdasarkan kurva median WHO menurut usia dan penyesuaian Z-score.
     */
    protected function calculateHeadCircumference(string $sex, int $month, float $targetZScore): float
    {
        $anchors = strtoupper($sex) === 'P'
            ? [0 => 33.9, 1 => 36.5, 3 => 39.5, 6 => 42.2, 9 => 43.8, 12 => 44.9, 18 => 46.2, 24 => 47.2, 36 => 48.5, 48 => 49.3, 60 => 49.9]
            : [0 => 34.5, 1 => 37.3, 3 => 40.5, 6 => 43.3, 9 => 45.0, 12 => 46.1, 18 => 47.4, 24 => 48.3, 36 => 49.5, 48 => 50.3, 60 => 51.0];

        $base = $this->interpolateMonthAnchors($anchors, $month);
        $offset = max(-3.0, min(1.0, $targetZScore * 0.65));

        return round(
            max(
                AnthropometricMeasurementLimits::HEAD_CIRCUMFERENCE_MIN_CM,
                min(AnthropometricMeasurementLimits::HEAD_CIRCUMFERENCE_MAX_CM, $base + $offset)
            ),
            2
        );
    }

    /**
     * Estimasi lingkar lengan atas / LiLA (cm) menurut usia dan penyesuaian Z-score.
     */
    protected function calculateArmCircumference(string $sex, int $month, float $targetZScore): float
    {
        $anchors = strtoupper($sex) === 'P'
            ? [0 => 10.4, 1 => 11.5, 3 => 12.7, 6 => 13.8, 9 => 14.2, 12 => 14.4, 18 => 14.7, 24 => 15.0, 36 => 15.6, 48 => 16.3, 60 => 17.0]
            : [0 => 10.6, 1 => 11.8, 3 => 13.0, 6 => 14.2, 9 => 14.6, 12 => 14.8, 18 => 15.0, 24 => 15.2, 36 => 15.8, 48 => 16.5, 60 => 17.2];

        $base = $this->interpolateMonthAnchors($anchors, $month);
        $offset = max(-3.2, min(0.8, $targetZScore * 0.85));

        return round(
            max(
                AnthropometricMeasurementLimits::ARM_CIRCUMFERENCE_MIN_CM,
                min(AnthropometricMeasurementLimits::ARM_CIRCUMFERENCE_MAX_CM, $base + $offset)
            ),
            2
        );
    }

    /**
     * Interpolasi linear nilai referensi berdasarkan titik-titik usia bulan.
     *
     * @param  array<int, float>  $anchors
     */
    protected function interpolateMonthAnchors(array $anchors, int $month): float
    {
        $months = array_keys($anchors);
        $lowerMonth = $months[0];
        $upperMonth = $months[count($months) - 1];

        foreach ($months as $index => $anchorMonth) {
            if ($anchorMonth >= $month) {
                $upperMonth = $anchorMonth;
                $lowerMonth = $months[max(0, $index - 1)];
                break;
            }
        }

        if ($upperMonth === $lowerMonth) {
            return $anchors[$lowerMonth];
        }

        $ratio = ($month - $lowerMonth) / ($upperMonth - $lowerMonth);

        return $anchors[$lowerMonth] + (($anchors[$upperMonth] - $anchors[$lowerMonth]) * $ratio);
    }

    /**
     * Buat catatan penyuluhan yang kontekstual sesuai status pertumbuhan dan usia bulan pemeriksaan.
     */
    protected function counselingNoteForMeasurement(string $statusPertumbuhan, int $month): string
    {
        if ($statusPertumbuhan === 'sangat pendek') {
            return $month < 6
                ? 'Panjang badan di bawah -3 SD (sangat pendek). Evaluasi kecukupan ASI dan segera rujuk ke Puskesmas.'
                : 'Kategori sangat pendek (stunting berat). Diperlukan intervensi gizi intensif, PMT pemulihan, dan rujukan Puskesmas.';
        }

        if ($statusPertumbuhan === 'pendek') {
            return $month < 6
                ? 'Panjang badan berada di kategori pendek (-2 SD s.d. -3 SD). Optimalkan frekuensi menyusui dan pemantauan rutin.'
                : 'Tinggi badan berada di kategori pendek (-2 SD s.d. -3 SD). Tingkatkan asupan protein hewani dan berikan PMT rutin.';
        }

        if ($month < 6) {
            return 'Pertumbuhan normal sesuai kurva WHO. Lanjutkan pemberian ASI eksklusif dan pemantauan rutin di Posyandu.';
        }

        if ($month === 6) {
            return 'Pertumbuhan optimal sesuai kurva WHO. Mulai berikan MP-ASI bergizi seimbang kaya protein hewani sesuai usia 6 bulan.';
        }

        $notes = [
            'Pertumbuhan balita baik dan proporsional sesuai grafik KMS. Pertahankan pola makan bergizi seimbang.',
            'Kenaikan berat badan dan tinggi badan adekuat. Lanjutkan asupan protein hewani dan pemantauan rutin.',
            'Pertumbuhan normal sesuai kurva WHO. Lanjutkan pola makan bergizi dan stimulasi aktivitas fisik.',
        ];

        return $notes[$month % count($notes)];
    }
}
