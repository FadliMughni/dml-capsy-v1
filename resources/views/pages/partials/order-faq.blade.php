{{-- FAQ singkat cara memesan (Help & documentation). Dipakai di Katalog dan Daftar Permintaan. --}}
@foreach ([
    [__('Bagaimana cara memesan?'), __('Klik "+ Tambah ke Daftar Pesanan" pada produk yang Anda butuhkan, buka Daftar Permintaan, isi jumlah (dan ukuran/warna bila perlu), lalu klik "Kirim Permintaan via WhatsApp". Pesan berisi daftar produk akan terbuka otomatis di WhatsApp.')],
    [__('Apakah harus membuat akun atau mengisi data diri?'), __('Tidak. Daftar Permintaan tersimpan di browser Anda tanpa login. Nama, perusahaan, dan email bersifat opsional — Anda bisa memilih "Lewati & Kirim".')],
    [__('Bisa pesan beberapa produk sekaligus?'), __('Bisa. Tambahkan semua produk yang Anda perlukan ke Daftar Permintaan; semuanya dikirim dalam satu pesan dengan satu nomor permintaan (LOI).')],
    [__('Produk yang saya cari tidak ada di katalog?'), __('Di Daftar Permintaan, klik "+ Tambah produk custom" lalu tuliskan nama dan spesifikasinya. Kami menerima gambar teknik maupun sampel fisik.')],
    [__('Berapa lama dibalas dan apakah harga langsung muncul?'), __('Tim Marketing akan membalas di WhatsApp pada jam operasional dengan informasi ketersediaan, harga, dan estimasi produksi. Pengiriman permintaan belum mengikat sebagai pembelian.')],
] as [$question, $answer])
    <details class="group py-4">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-white">
            {{ $question }}
            <span class="text-red-400 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
        </summary>
        <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ $answer }}</p>
    </details>
@endforeach
