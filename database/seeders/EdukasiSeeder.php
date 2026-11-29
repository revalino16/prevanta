<?php

namespace Database\Seeders;

use App\Models\Edukasi;
use App\Models\Users;
use Illuminate\Database\Seeder;

class EdukasiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userId = Users::where('role', 'kader')->first()?->id ?? 1;

        $articles = [
            [
                'users_id' => $userId,
                'judul' => 'Pentingnya Imunisasi untuk Anak',
                'kategori' => 'Imunisasi & Pencegahan',
                'konten' => "Imunisasi membantu melindungi anak dari berbagai penyakit infeksi berbahaya dan mendukung ketahanan tubuh sejak dini.\n\nPemberian imunisasi dasar lengkap secara tepat waktu sangat krusial dalam membentuk kekebalan kelompok (herd immunity) dan mencegah komplikasi penyakit berat seperti polio, campak, rubela, dan hepatitis.",
                'gambar' => 'https://images.unsplash.com/photo-1584515979956-d9f6e5d09982?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'users_id' => $userId,
                'judul' => 'Pentingnya Gizi Seimbang & Protein Hewani',
                'kategori' => 'Gizi & MP-ASI',
                'konten' => "Asupan makanan bergizi dan kaya protein hewani membantu mendukung laju pertumbuhan fisik dan kecerdasan anak secara optimal.\n\nProtein hewani seperti telur, ikan kembung, ayam, dan daging merah mengandung asam amino esensial lengkap dan mikronutrien penting seperti zat besi dan zinc yang mencegah terjadinya stunting.",
                'gambar' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'users_id' => $userId,
                'judul' => 'Stimulasi Tumbuh Kembang Sesuai Usia',
                'kategori' => 'Stimulasi & Tumbuh Kembang',
                'konten' => "Stimulasi yang tepat dan bertahap membantu mengasah perkembangan motorik halus, kemampuan komunikasi bicara, serta kecerdasan emosional anak.\n\nOrang tua disarankan aktif mengajak anak berbicara, bermain balok susun, membaca buku dongeng bersama, dan mengenalkan ekspresi wajah sejak usia dini.",
                'gambar' => 'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'users_id' => $userId,
                'judul' => 'Pentingnya Tidur yang Cukup bagi Balita',
                'kategori' => 'Stimulasi & Tumbuh Kembang',
                'konten' => "Tidur malam yang berkualitas dan cukup memicu pelepasan hormon pertumbuhan (HGH) untuk regenerasi sel tubuh serta perkembangan jaringan otak.\n\nPastikan rutinitas tidur balita konsisten, minimalkan paparan layar gawai sebelum tidur, dan ciptakan kamar tidur yang redup serta nyaman.",
                'gambar' => 'https://images.unsplash.com/photo-1544126592-807ade215a0b?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'users_id' => $userId,
                'judul' => 'Menjaga Kebersihan untuk Cegah Diare',
                'kategori' => 'Imunisasi & Pencegahan',
                'konten' => "Praktik cuci tangan pakai sabun dan menjaga kebersihan botol serta peralatan makan sangat efektif mencegah infeksi saluran cerna pada balita.\n\nDiare berulang merupakan salah satu faktor utama yang menghambat penyerapan nutrisi dan memicu gizi kurang.",
                'gambar' => 'https://images.unsplash.com/photo-1584515933487-779824d29309?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'users_id' => $userId,
                'judul' => 'Mengatasi Gerakan Tutup Mulut (GTM) Santai',
                'kategori' => 'Kebutuhan Khusus / GTM',
                'konten' => "Kenali sinyal lapar dan ciptakan suasana makan yang menyenangkan tanpa paksaan agar anak kembali menikmati waktu makannya dengan gembira.\n\nTerapkan feeding rules yang jelas: batasi waktu makan maksimal 30 menit, jangan jadikan gawai sebagai distraksi, dan libatkan anak dalam memilih menu bergizi.",
                'gambar' => 'https://images.unsplash.com/photo-1505377059067-e285a7bac49b?auto=format&fit=crop&w=800&q=80',
            ],
        ];

        foreach ($articles as $article) {
            Edukasi::firstOrCreate(
                ['judul' => $article['judul']],
                $article
            );
        }
    }
}
