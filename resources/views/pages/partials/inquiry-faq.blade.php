{{-- FAQ singkat alur Tanya Ketersediaan → pesanan. Dipakai di Katalog dan formulir Tanya Ketersediaan. --}}
@foreach ([
    [__('Bagaimana cara menanyakan ketersediaan produk?'), __('Klik "Tanya Ketersediaan" pada produk, isi nama, nomor WhatsApp, ukuran, jumlah, dan catatan kebutuhan, lalu kirim. Inquiry Anda tersimpan dengan nomor resmi dan WhatsApp perusahaan terbuka otomatis.')],
    [__('Apakah harus membuat akun terlebih dahulu?'), __('Tidak. Melihat katalog dan mengirim Tanya Ketersediaan tidak memerlukan registrasi. Akun Member baru diperlukan ketika Anda melanjutkan ke tahap transaksi.')],
    [__('Apa yang terjadi setelah inquiry dikirim?'), __('Tim Marketing mengecek ketersediaan bahan ke Gudang, lalu menghubungi Anda via WhatsApp dengan hasilnya. Jika Anda setuju, inquiry dikonversi menjadi pesanan yang dapat dikonfirmasi dan dipantau di Member Portal.')],
    [__('Produk yang saya cari tidak ada di katalog?'), __('Pilih "Produk custom" di formulir Tanya Ketersediaan lalu tuliskan nama dan spesifikasinya. Kami menerima gambar teknik maupun sampel fisik.')],
    [__('Apakah inquiry sudah mengikat sebagai pembelian?'), __('Belum. Harga dan ketentuan dibahas bersama Tim Marketing. Pesanan baru berlaku setelah Anda mengonfirmasinya di Member Portal.')],
] as [$question, $answer])
    <details class="group py-4">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-white">
            {{ $question }}
            <span class="text-red-400 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
        </summary>
        <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ $answer }}</p>
    </details>
@endforeach
