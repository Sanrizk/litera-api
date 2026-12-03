<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();

        if (! $admin) {
            return;
        }

        $books = [
            [
                'title' => 'Senja di Pelabuhan Kecil',
                'author' => 'Raka Pratama',
                'category' => 'Fiksi',
                'synopsis' => 'Kisah perjalanan seorang pelaut muda yang mencari arti rumah di sepanjang pesisir Nusantara.',
                'cover_image_path' => 'covers/senja-pelabuhan.jpg',
                'file_path' => 'ebooks/senja-pelabuhan.epub',
            ],
            [
                'title' => 'Arsitektur Backend Modern',
                'author' => 'Dimas Wijaya',
                'category' => 'Teknologi',
                'synopsis' => 'Panduan praktis merancang API yang skalabel, aman, dan mudah dirawat dengan Laravel.',
                'cover_image_path' => 'covers/arsitektur-backend.jpg',
                'file_path' => 'ebooks/arsitektur-backend.pdf',
            ],
            [
                'title' => 'Jejak Kosmos & Lubang Hitam',
                'author' => 'Dr. Nadia Kusuma',
                'category' => 'Sains',
                'synopsis' => 'Pengantar astrofisika populer tentang asal-usul alam semesta dan misteri gravitasi.',
                'cover_image_path' => 'covers/jejak-kosmos.jpg',
                'file_path' => 'ebooks/jejak-kosmos.epub',
            ],
            [
                'title' => 'Nusantara Abad ke-15',
                'author' => 'Hendra Gunawan',
                'category' => 'Sejarah',
                'synopsis' => 'Menelusuri jalur perdagangan rempah dan dinamika kerajaan maritim di Asia Tenggara.',
                'cover_image_path' => 'covers/nusantara-abad-15.jpg',
                'file_path' => 'ebooks/nusantara-abad-15.pdf',
            ],
            [
                'title' => 'Dialog di Bawah Pohon Zaitun',
                'author' => 'Arief Budiman',
                'category' => 'Filsafat',
                'synopsis' => 'Esai-esai reflektif tentang etika, kebebasan, dan makna hidup di era digital.',
                'cover_image_path' => 'covers/dialog-zaitun.jpg',
                'file_path' => 'ebooks/dialog-zaitun.epub',
            ],
            [
                'title' => 'Strategi Produk Digital',
                'author' => 'Sinta Maharani',
                'category' => 'Bisnis',
                'synopsis' => 'Cara membangun produk teknologi dari nol hingga menemukan product-market fit.',
                'cover_image_path' => 'covers/strategi-produk.jpg',
                'file_path' => 'ebooks/strategi-produk.pdf',
            ],
            [
                'title' => 'Seni Mengelola Fokus',
                'author' => 'Budi Santoso',
                'category' => 'Psikologi',
                'synopsis' => 'Memahami cara kerja perhatian manusia dan teknik deep work di tengah distraksi modern.',
                'cover_image_path' => 'covers/seni-fokus.jpg',
                'file_path' => 'ebooks/seni-fokus.epub',
            ],
            [
                'title' => 'Antologi Puisi Hujan Bulan Juni',
                'author' => 'Lestari Putri',
                'category' => 'Sastra',
                'synopsis' => 'Kumpulan puisi kontemporer tentang rindu, alam, dan ketabahan manusia.',
                'cover_image_path' => 'covers/antologi-puisi.jpg',
                'file_path' => 'ebooks/antologi-puisi.epub',
            ],
            [
                'title' => 'Catatan Sang Perintis',
                'author' => 'Fajar Nugroho',
                'category' => 'Biografi',
                'synopsis' => 'Kisah nyata perjuangan tokoh pendidikan membangun sekolah di pelosok negeri.',
                'cover_image_path' => 'covers/catatan-perintis.jpg',
                'file_path' => 'ebooks/catatan-perintis.pdf',
            ],
            [
                'title' => 'Kebiasaan Kecil Dampak Besar',
                'author' => 'Maya Sari',
                'category' => 'Pengembangan Diri',
                'synopsis' => 'Panduan langkah demi langkah membentuk rutinitas harian yang konsisten dan produktif.',
                'cover_image_path' => 'covers/kebiasaan-kecil.jpg',
                'file_path' => 'ebooks/kebiasaan-kecil.epub',
            ],
        ];

        foreach ($books as $book) {
            Book::firstOrCreate(
                ['title' => $book['title']],
                array_merge($book, [
                    'user_id' => $admin->id,
                    'status' => Book::STATUS_APPROVED,
                    'rejection_note' => null,
                ])
            );
        }
    }
}
