
<!DOCTYPE html>
<html lang="id">
<head>
    <!--
        BAGIAN HEAD
        Bagian ini berisi informasi dasar halaman, seperti karakter,
        pengaturan tampilan, judul halaman, font, dan CSS.
    -->

    <!-- Mengatur karakter agar teks seperti huruf dan simbol tampil dengan benar. -->
    <meta charset="UTF-8">

    <!--
        Mengatur tampilan halaman agar menyesuaikan ukuran layar perangkat.
        Dengan begitu, halaman tetap nyaman dilihat melalui komputer maupun HP.
    -->
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <!--
        Judul yang muncul pada tab browser.
        {{ config('app.name', 'Laboratorium') }} merupakan sintaks Blade Laravel
        untuk mengambil nama aplikasi dari file konfigurasi.
        Jika nama aplikasi tidak tersedia, tulisan "Laboratorium" digunakan.
    -->
    <title>404 — Halaman Tidak Ditemukan | {{ config('app.name', 'Laboratorium') }}</title>

    <!--
        Mengambil font dari Google Fonts.
        Plus Jakarta Sans digunakan untuk teks utama,
        sedangkan JetBrains Mono digunakan untuk teks bergaya teknis.
    -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">

    <!--
        Memuat Tailwind CSS melalui CDN.
        Tailwind menyediakan class siap pakai untuk mengatur warna,
        ukuran, jarak, posisi, dan tampilan elemen HTML.
    -->
    @vite(['resources/css/app.css'])

    <!--
        BAGIAN CSS CUSTOM
        Digunakan untuk membuat beberapa gaya tambahan
        yang tidak ditulis langsung menggunakan class Tailwind.
    -->
    <style>
        /* Mengatur font utama, warna latar belakang, dan warna teks seluruh halaman. */
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F2E7C9;
            color: #1A1D2B;
        }

        /* Membuat class khusus untuk menggunakan font JetBrains Mono. */
        .font-mono-tech {
            font-family: 'JetBrains Mono', monospace;
        }

        /* Membuat bayangan tebal berwarna gelap untuk elemen utama. */
        .hard-shadow {
            box-shadow: 6px 6px 0px #1A1D2B;
        }

        /* Membuat bayangan yang lebih kecil untuk tombol. */
        .hard-shadow-sm {
            box-shadow: 3px 3px 0px #1A1D2B;
        }

        /*
            Mengatur transisi animasi tombol.
            Perubahan posisi dan bayangan akan berlangsung secara halus.
        */
        .tactile-btn {
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }

        /*
            Efek ketika kursor diarahkan ke tombol.
            Tombol sedikit bergerak ke atas dan ke kiri,
            kemudian bayangannya menjadi lebih besar.
        */
        .tactile-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 8px 8px 0px #1A1D2B;
        }

        /*
            Efek ketika tombol ditekan.
            Tombol bergerak sedikit ke bawah dan ke kanan
            sehingga terlihat seperti tombol fisik yang ditekan.
        */
        .tactile-btn:active {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0px #1A1D2B;
        }
    </style>
</head>

<!--
    BAGIAN BODY
    Berisi seluruh elemen yang ditampilkan kepada pengguna.

    min-h-screen : tinggi halaman minimal sama dengan tinggi layar.
    flex         : menggunakan sistem Flexbox untuk mengatur posisi elemen.
    items-center: menempatkan elemen di tengah secara vertikal.
    justify-center: menempatkan elemen di tengah secara horizontal.
    p-4          : memberikan jarak di sekitar isi halaman.
-->
<body class="min-h-screen flex items-center justify-center p-4">

    <!--
        KARTU UTAMA 404

        Elemen ini menjadi wadah utama seluruh informasi error.

        max-w-md : membatasi lebar maksimum kartu.
        w-full   : membuat kartu menggunakan lebar yang tersedia.
        bg-white: memberikan latar belakang putih.
        rounded-3xl: membuat sudut kartu membulat.
        border-2: memberikan garis tepi setebal 2 piksel.
        p-8      : memberikan ruang di dalam kartu.
        hard-shadow: menambahkan bayangan tebal.
        text-center: membuat teks berada di tengah.
        space-y-6: memberikan jarak vertikal antarbagian.
    -->
    <div class="max-w-md w-full bg-white rounded-3xl border-2 border-[#1A1D2B] p-8 hard-shadow text-center space-y-6">

        <!--
            BADGE KODE ERROR

            Menampilkan angka 404 sebagai identitas halaman error.

            Angka 404 merupakan kode HTTP yang berarti halaman
            atau sumber daya yang diminta tidak ditemukan.

            w-20 h-20 : menentukan lebar dan tinggi kotak.
            rounded-2xl: membuat sudut kotak membulat.
            bg-[#EC5928]: memberikan warna latar belakang oranye.
            text-white: membuat angka berwarna putih.
            text-3xl: memperbesar ukuran angka.
            mx-auto: menempatkan kotak di tengah secara horizontal.
        -->
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-[#EC5928] border-2 border-[#1A1D2B] text-white font-mono-tech text-3xl font-extrabold hard-shadow mx-auto">
            404
        </div>

        <!--
            INFORMASI UTAMA

            Berisi judul dan penjelasan mengenai penyebab
            halaman tidak dapat ditemukan.
        -->
        <div class="space-y-2">

            <!-- Judul utama yang ditampilkan kepada pengguna. -->
            <h1 class="text-2xl font-extrabold uppercase tracking-tight text-[#1A1D2B]">
                Halaman / Alat Tidak Ditemukan
            </h1>

            <!--
                Penjelasan mengenai error yang terjadi.

                font-mono-tech : menggunakan font bergaya teknis.
                text-xs        : menggunakan ukuran teks kecil.
                leading-relaxed: memberikan jarak antarbaris agar mudah dibaca.
            -->
            <p class="font-mono-tech text-xs text-[#5C6475] leading-relaxed">
                Unit inventaris atau halaman peminjaman yang Anda tuju tidak tersedia atau telah dihapus dari sistem laboratorium.
            </p>
        </div>

        <!--
            DETAIL URL / PATH

            Menampilkan alamat bagian halaman yang sedang dibuka pengguna.

            request()->path() adalah fungsi Laravel untuk mengambil
            bagian path dari URL yang sedang diakses.

            Contoh:
            Jika pengguna membuka alamat:
            https://contoh.com/user/alats/10

            Maka hasil path yang ditampilkan adalah:
            user/alats/10

            truncate : memotong teks yang terlalu panjang agar tidak
                       merusak tampilan kartu.
            justify-between: memberikan jarak antara informasi path
                             dan label status.
        -->
        <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3 text-left font-mono-tech text-xs text-[#1A1D2B] flex items-center justify-between">

            <!-- Menampilkan path URL yang tidak ditemukan. -->
            <span class="truncate text-gray-500">
                Jalur: {{ request()->path() }}
            </span>

            <!-- Label yang menandakan halaman atau alamat tidak ditemukan. -->
            <span class="bg-[#237DE1] text-white px-2 py-0.5 rounded text-[10px] font-extrabold uppercase">
                TIDAK DITEMUKAN
            </span>
        </div>

        <!--
            TOMBOL NAVIGASI

            Bagian ini menyediakan dua pilihan bagi pengguna:
            1. Kembali ke halaman sebelumnya.
            2. Kembali ke halaman utama aplikasi.
        -->
        <div class="pt-2 flex flex-col sm:flex-row gap-3">

            <!--
                TOMBOL KEMBALI

                javascript:history.back() merupakan perintah JavaScript
                untuk mengembalikan pengguna ke halaman sebelumnya
                berdasarkan riwayat navigasi browser.

                Jika tidak ada halaman sebelumnya, tombol ini mungkin
                tidak membawa pengguna ke halaman lain.
            -->
            <a href="javascript:history.back()"
               class="tactile-btn flex-1 rounded-xl border-2 border-[#1A1D2B] bg-white py-3 px-4 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9] text-center">

                <!-- Simbol panah dan tulisan tombol. -->
                &larr; Kembali
            </a>

            <!--
                TOMBOL KE KATALOG

                {{ url('/') }} merupakan fungsi helper Laravel
                untuk menghasilkan URL menuju halaman utama aplikasi.

                Pengguna dapat menekan tombol ini untuk meninggalkan
                halaman error dan kembali ke halaman utama.
            -->
            <a href="{{ url('/') }}"
               class="tactile-btn flex-1 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] py-3 px-4 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#1d69bf] text-center">

                <!-- Simbol panah dan tulisan tombol. -->
                Ke Katalog &rarr;
            </a>
        </div>

    </div>

</body>
</html>
