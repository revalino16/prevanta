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
use App\Support\HeightForAgeZScoreCalculator;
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

        $this->seedJenisImunisasiDanVitamin();
        $this->seedJadwalPosyandu($kader);

        $parents = $this->getDummyParentData();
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
     * Daftar akun orang tua dan balita dummy dengan berbagai variasi kondisi pengujian.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getDummyParentData(): array
    {
        $today = Carbon::today();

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
                        'tanggal_lahir' => $today->copy()->subYears(5)->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(2)->toDateString(),
                                'berat_badan' => 18.00,
                                'tinggi_badan' => 108.50,
                                'lingkar_kepala' => 50.80,
                                'lingkar_lengan_atas' => 16.80,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(2)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Pertumbuhan balita baik dan proporsional sesuai grafik KMS.',
                                    'tindak_lanjut' => 'tidak_perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(1)->toDateString(),
                                'berat_badan' => 18.30,
                                'tinggi_badan' => 109.20,
                                'lingkar_kepala' => 51.00,
                                'lingkar_lengan_atas' => 17.00,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(1)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Kenaikan berat badan dan tinggi badan adekuat. Pertahankan asupan gizi seimbang.',
                                    'tindak_lanjut' => 'tidak_perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(5)->toDateString(),
                                'berat_badan' => 18.60,
                                'tinggi_badan' => 110.00,
                                'lingkar_kepala' => 51.20,
                                'lingkar_lengan_atas' => 17.20,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subDays(5)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Pertumbuhan normal sesuai kurva WHO. Lanjutkan pola makan bergizi dan aktivitas fisik.',
                                    'tindak_lanjut' => 'tidak_perlu',
                                ],
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subYears(5)->addDays(2)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subYears(5)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subYears(5)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'DPT-HB-Hib 1', 'tanggal' => $today->copy()->subYears(5)->addMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Campak Rubella (MR 1)', 'tanggal' => $today->copy()->subYears(5)->addMonths(9)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $today->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Obat Cacing', 'tanggal' => $today->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Aisyah Humaira',
                        'nik' => '3512015508240002',
                        'tanggal_lahir' => $today->copy()->subYears(2)->toDateString(),
                        'jenis_kelamin' => 'P',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(1)->toDateString(),
                                'berat_badan' => 9.40,
                                'tinggi_badan' => 78.20,
                                'lingkar_kepala' => 45.20,
                                'lingkar_lengan_atas' => 13.20,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(1)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Tinggi badan berada di kategori pendek (-2 SD s.d. -3 SD). Tingkatkan asupan protein hewani.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(4)->toDateString(),
                                'berat_badan' => 9.60,
                                'tinggi_badan' => 78.80,
                                'lingkar_kepala' => 45.40,
                                'lingkar_lengan_atas' => 13.40,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subDays(4)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Masih memerlukan pemantauan tinggi badan dan pemberian PMT tinggi protein hewani setiap hari.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subYears(2)->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subYears(2)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subYears(2)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Campak Rubella (MR 1)', 'tanggal' => $today->copy()->subYears(2)->addMonths(9)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $today->copy()->subMonths(14)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $today->copy()->subMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Arka Putra Pratama',
                        'nik' => '3512010809260003',
                        'tanggal_lahir' => $today->copy()->subMonths(3)->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(2)->toDateString(),
                                'berat_badan' => 6.10,
                                'tinggi_badan' => 61.00,
                                'lingkar_kepala' => 40.50,
                                'lingkar_lengan_atas' => 12.60,
                                // Belum diverifikasi bidan -> tidak tampil di halaman orang tua sampai bidan memverifikasi
                                'verifikasi' => null,
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subMonths(3)->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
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
                        'tanggal_lahir' => $today->copy()->subYears(2)->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(1)->toDateString(),
                                'berat_badan' => 8.30,
                                'tinggi_badan' => 75.50,
                                'lingkar_kepala' => 44.20,
                                'lingkar_lengan_atas' => 12.00,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(1)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Tinggi badan berada di bawah -3 SD (sangat pendek). Diperlukan intervensi gizi intensif.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(3)->toDateString(),
                                'berat_badan' => 8.50,
                                'tinggi_badan' => 76.00,
                                'lingkar_kepala' => 44.50,
                                'lingkar_lengan_atas' => 12.20,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subDays(3)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Kategori sangat pendek (stunting berat). Rujuk ke Puskesmas untuk evaluasi tumbuh kembang dan PMT pemulihan.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subYears(2)->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subYears(2)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subYears(2)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $today->copy()->subMonths(14)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $today->copy()->subMonths(2)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Nadia Putri Rahayu',
                        'nik' => '3512015006260005',
                        'tanggal_lahir' => $today->copy()->subMonths(6)->toDateString(),
                        'jenis_kelamin' => 'P',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(1)->toDateString(),
                                'berat_badan' => 6.90,
                                'tinggi_badan' => 64.50,
                                'lingkar_kepala' => 41.80,
                                'lingkar_lengan_atas' => 13.00,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(1)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Pertumbuhan normal sesuai kurva WHO. Lanjutkan ASI eksklusif.',
                                    'tindak_lanjut' => 'tidak_perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(4)->toDateString(),
                                'berat_badan' => 7.40,
                                'tinggi_badan' => 66.00,
                                'lingkar_kepala' => 42.40,
                                'lingkar_lengan_atas' => 13.40,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subDays(4)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Pertumbuhan optimal. Mulai berikan MP-ASI bergizi seimbang sesuai usia 6 bulan.',
                                    'tindak_lanjut' => 'tidak_perlu',
                                ],
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subMonths(6)->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subMonths(5)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subMonths(5)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'DPT-HB-Hib 1', 'tanggal' => $today->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $today->copy()->subDays(4)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // AKUN 3: Ratna Dewi Sari (2 Anak: 4 tahun [Pendek], 9 bulan [Sangat Pendek])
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
                        'tanggal_lahir' => $today->copy()->subYears(4)->toDateString(),
                        'jenis_kelamin' => 'P',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(1)->toDateString(),
                                'berat_badan' => 12.60,
                                'tinggi_badan' => 92.20,
                                'lingkar_kepala' => 47.50,
                                'lingkar_lengan_atas' => 14.20,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(1)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Tinggi badan berada di kategori pendek. Edukasi peningkatan frekuensi protein hewani.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(5)->toDateString(),
                                'berat_badan' => 12.90,
                                'tinggi_badan' => 92.80,
                                'lingkar_kepala' => 47.70,
                                'lingkar_lengan_atas' => 14.40,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subDays(5)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Perlu pemantauan rutin dan tambahan PMT pemulihan untuk mengejar ketertinggalan tinggi badan.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subYears(4)->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subYears(4)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subYears(4)->addMonths(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Campak Rubella (MR 1)', 'tanggal' => $today->copy()->subYears(4)->addMonths(9)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Merah', 'tanggal' => $today->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Obat Cacing', 'tanggal' => $today->copy()->subMonths(4)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                    [
                        'nama' => 'Danendra Bilal Pratama',
                        'nik' => '3512012003260007',
                        'tanggal_lahir' => $today->copy()->subMonths(9)->toDateString(),
                        'jenis_kelamin' => 'L',
                        'measurements' => [
                            [
                                'tanggal_pengukuran' => $today->copy()->subMonths(1)->toDateString(),
                                'berat_badan' => 6.50,
                                'tinggi_badan' => 62.50,
                                'lingkar_kepala' => 42.20,
                                'lingkar_lengan_atas' => 11.30,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subMonths(1)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Panjang badan jauh di bawah standar (-3 SD). Segera konsultasi dengan dokter Puskesmas.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                            [
                                'tanggal_pengukuran' => $today->copy()->subDays(3)->toDateString(),
                                'berat_badan' => 6.70,
                                'tinggi_badan' => 63.50,
                                'lingkar_kepala' => 42.50,
                                'lingkar_lengan_atas' => 11.40,
                                'verifikasi' => [
                                    'tanggal_verifikasi' => $today->copy()->subDays(3)->toDateString(),
                                    'status' => 'terverifikasi',
                                    'catatan_penyuluhan' => 'Kategori sangat pendek (stunting berat). Segera dirujuk ke Puskesmas untuk pemeriksaan dokter spesialis anak.',
                                    'tindak_lanjut' => 'perlu',
                                ],
                            ],
                        ],
                        'immunizations' => [
                            ['nama' => 'HB-0', 'tanggal' => $today->copy()->subMonths(9)->addDays(1)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'BCG', 'tanggal' => $today->copy()->subMonths(8)->toDateString(), 'status' => 'sudah_diberikan'],
                            ['nama' => 'Polio Tetes 1', 'tanggal' => $today->copy()->subMonths(8)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                        'vitamins' => [
                            ['nama' => 'Vitamin A Biru', 'tanggal' => $today->copy()->subMonths(3)->toDateString(), 'status' => 'sudah_diberikan'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
