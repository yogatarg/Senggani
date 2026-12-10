<?php

/*
|--------------------------------------------------------------------------
| FAQ (Pertanyaan yang Sering Diajukan)
|--------------------------------------------------------------------------
|
| Dipakai halaman/seksi FAQ, data terstruktur FAQPage, dan llms.txt.
| Final, disetujui fakta dari pengguna 2026-10-25. Revisi 2026-12-10: pertanyaan
| MOQ, kirim luar Yogyakarta, dan sampel dihapus (sudah dijawab di beranda).
| Jawaban berupa teks polos (tanpa HTML/markdown) supaya sama persis
| di halaman dan di JSON-LD.
|
| Format setiap item:
|   ['tanya' => 'Berapa minimal pemesanan?', 'jawab' => '...'],
|
*/

return [

    'items' => [
        [
            'tanya' => 'Bagaimana cara memesan kemasan di Senggani Paperbag & Packaging?',
            'jawab' => 'Pemesanan dilakukan lewat WhatsApp di 0838-2920-8316. Kirimkan jenis kemasan, ukuran, jumlah, bahan, dan finishing yang Anda inginkan, atau tekan tombol "Pesan via WhatsApp" di halaman produk. Setelah desain dan harga disepakati, pesanan dikonfirmasi dengan DP minimal 50%.',
        ],
        [
            'tanya' => 'Berapa harga kemasannya?',
            'jawab' => 'Harga tidak tetap karena dihitung dari bahan, ukuran, jumlah, dan finishing yang dipilih. Kirim spesifikasi Anda lewat WhatsApp untuk konsultasi dan penawaran harga.',
        ],
        [
            'tanya' => 'Apakah ukuran kemasan bisa custom?',
            'jawab' => 'Bisa, ukuran kemasan dibuat sesuai kebutuhan Anda. Sampaikan ukuran yang Anda inginkan saat konsultasi lewat WhatsApp.',
        ],
        [
            'tanya' => 'Apakah ada konsultasi dan jasa desain?',
            'jawab' => 'Ada, Anda bisa berkonsultasi desain dengan kami. Desain gratis untuk layout sederhana berupa teks dan logo, sedangkan desain yang lebih kompleks dikenai biaya mulai Rp50.000.',
        ],
        [
            'tanya' => 'Berapa lama proses produksinya?',
            'jawab' => 'Produksi normalnya memakan waktu 7–14 hari kerja setelah desain final. Lama produksi tergantung antrean dan jumlah pesanan. Bila Anda punya deadline tertentu, silakan hubungi admin.',
        ],
    ],

];
