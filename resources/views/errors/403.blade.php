
<!DOCTYPE html>
<html lang="id">
<head>
    <!--
        BAGIAN HEAD
        Berisi informasi dasar halaman, seperti pengaturan karakter,
        ukuran tampilan, judul halaman, font, dan CSS.
    -->

    <!-- Mengatur karakter agar teks dan simbol ditampilkan dengan benar. -->
    <meta charset="UTF-8">

    <!--
        Mengatur halaman agar menyesuaikan ukuran layar perangkat.
        Berguna supaya halaman dapat ditampilkan dengan baik
        di komputer, tablet, maupun HP.
    -->
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <!--
        Menentukan judul halaman yang muncul pada tab browser.

        config('app.name', 'Laboratorium') merupakan fungsi Blade Laravel
        untuk mengambil nama aplikasi dari file konfigurasi.
        Jika nama aplikasi tidak tersedia, maka menggunakan
        tulisan "Laboratorium" sebagai nama pengganti.
    -->
    <title>403 — Akses Ditolak | {{ config('app.name', 'Laboratorium') }}</title>

    <!--
        Mengambil font dari Google Fonts.

        Plus Jakarta Sans digunakan untuk teks utama.
        JetBrains Mono digunakan untuk teks yang memiliki
        tampilan seperti tulisan pada sistem komputer.
    -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">

    <!--
        Memuat Tailwind CSS melalui CDN.
        Tailwind CSS menyediakan class siap pakai untuk mengatur
        warna, ukuran, jarak, posisi, dan tampilan elemen HTML.
    -->
    @vite(['resources/css/app.css'])

    <!--
        BAGIAN CSS CUSTOM
        Digunakan untuk membuat gaya tambahan yang digunakan
        pada halaman error 403.
    -->
    <style>

        /* Mengatur font utama, warna latar belakang, dan warna teks halaman. */
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F2E7C9;
            color: #1A1D2B;
        }

        /* Membuat class khusus untuk menggunakan font JetBrains Mono. */
        .font-mono-tech {
            font-family: 'JetBrains Mono', monospace;
        }

        /* Memberikan bayangan tebal pada elemen utama. */
        .hard-shadow {
            box-shadow: 6px 6px 0px #1A1D2B;
        }

        /* Memberikan bayangan yang lebih kecil, biasanya digunakan pada tombol. */
        .hard-shadow-sm {
            box-shadow: 3px 3px 0px #1A1D2B;
        }

        /*
            Mengatur animasi perubahan posisi dan bayangan tombol.
            Transisi dibuat singkat agar respons tombol terasa cepat.
        */
        .tactile-btn {
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }

        /*
            Efek ketika kursor diarahkan ke tombol.
            Tombol bergerak sedikit ke atas dan ke kiri,
            serta memiliki bayangan yang lebih besar.
        */
        .tactile-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 8px 8px 0px #1A1D2B;
        }

        /*
            Efek ketika tombol ditekan.
            Tombol bergerak sedikit ke bawah dan ke kanan
            untuk memberikan kesan seperti menekan tombol fisik.
        */
        .tactile-btn:active {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0px #1A1D2B;
        }
    </style>
</head>

<!--
    BAGIAN BODY
    Berisi seluruh elemen yang akan ditampilkan kepada pengguna.

    min-h-screen    : tinggi halaman minimal sama dengan tinggi layar.
    flex            : menggunakan sistem Flexbox untuk mengatur posisi.
    items-center    : menempatkan elemen di tengah secara vertikal.
    justify-center  : menempatkan elemen di tengah secara horizontal.
    p-4             : memberikan jarak di sekitar isi halaman.
-->
<body class="min-h-screen flex items-center justify-center p-4">

    <!--
        KARTU UTAMA 403

        Menjadi wadah utama untuk menampilkan informasi akses ditolak.

        max-w-md       : membatasi lebar maksimum kartu.
        w-full         : menggunakan lebar yang tersedia.
        bg-white       : memberikan latar belakang putih.
        rounded-3xl    : membuat sudut kartu membulat.
        border-2       : memberikan garis tepi setebal 2 piksel.
        p-8            : memberikan jarak di bagian dalam kartu.
        hard-shadow    : memberikan bayangan tebal.
        text-center    : membuat teks berada di tengah.
        space-y-6      : memberikan jarak vertikal antarbagian.
        relative       : menjadi acuan posisi untuk elemen absolute di dalamnya.
    -->
    <div class="max-w-md w-full bg-white rounded-3xl border-2 border-[#1A1D2B] p-8 hard-shadow text-center space-y-6 relative">

        <!--
            BADGE STATUS AKSES

            Menampilkan label RESTRICTED_ACCESS sebagai tanda
            bahwa halaman yang diminta memiliki pembatasan akses.

            absolute      : membuat posisi elemen berada secara bebas
                            berdasarkan elemen induk yang memiliki relative.
            -top-4        : menggeser elemen sedikit ke atas kartu.
            left-1/2      : menempatkan titik awal elemen di tengah.
            -translate-x-1/2 : menggeser elemen agar benar-benar berada
                               di tengah secara horizontal.
            bg-[#EC5928]  : memberikan warna latar belakang oranye.
            rounded-xl    : membuat sudut label membulat.
            tracking-widest: memberikan jarak antarhuruf.
            flex          : mengatur ikon dan teks secara sejajar.
            gap-1.5       : memberikan jarak antara ikon dan teks.
        -->
        <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-[#EC5928] border-2 border-[#1A1D2B] px-4 py-1 rounded-xl text-white font-mono-tech text-[11px] font-extrabold uppercase tracking-widest hard-shadow-sm flex items-center gap-1.5">

            <!-- Ikon gembok sebagai simbol pembatasan akses. -->
            <span>🔒</span>

            <!-- Tulisan status akses yang dibatasi. -->
            AKSES DIBATASI
        </div>

        <!--
            NOMOR KODE ERROR 403

            Menampilkan angka 403 dengan ukuran besar agar pengguna
            dapat langsung mengetahui jenis kesalahan yang terjadi.

            HTTP 403 berarti server memahami permintaan pengguna,
            tetapi menolak memberikan akses ke halaman atau sumber daya.

            inline-flex : mengatur isi elemen menggunakan Flexbox.
            w-20 h-20   : menentukan lebar dan tinggi kotak.
            rounded-2xl : membuat sudut kotak membulat.
            bg-[#EC5928]: memberikan warna oranye.
            text-white  : membuat angka berwarna putih.
            text-3xl    : memperbesar ukuran angka.
            mx-auto     : menempatkan elemen di tengah secara horizontal.
            mt-2        : memberikan jarak pada bagian atas.
        -->
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-[#EC5928] border-2 border-[#1A1D2B] text-white font-mono-tech text-3xl font-extrabold hard-shadow mx-auto mt-2">
            403
        </div>

        <!--
            INFORMASI UTAMA

            Berisi judul dan penjelasan mengenai alasan
            pengguna tidak dapat membuka halaman tersebut.
        -->
        <div class="space-y-2">

            <!-- Judul utama halaman error. -->
            <h1 class="text-2xl font-extrabold uppercase tracking-tight text-[#1A1D2B]">
                Akses Ditolak
            </h1>

            <!--
                Penjelasan kepada pengguna bahwa akun mereka
                tidak mempunyai hak akses yang diperlukan.

                privilege berarti hak atau kewenangan yang dimiliki
                pengguna untuk mengakses fitur tertentu dalam aplikasi.
            -->
            <p class="font-mono-tech text-xs text-[#5C6475] leading-relaxed">
                Anda tidak memiliki hak akses (*privilege*) yang cukup untuk membuka modul atau halaman pengelolaan inventaris ini.
            </p>
        </div>

        <!--
            KOTAK INFORMASI STATUS ROLE

            Menampilkan role atau peran akun yang sedang login.

            Role digunakan untuk membedakan hak akses setiap pengguna.
            Contohnya:
            - admin   : memiliki hak untuk mengelola sistem.
            - petugas : memiliki hak untuk mengelola proses pelayanan.
            - user    : memiliki hak untuk menggunakan fitur peminjaman.
            - Tamu    : pengguna yang belum login.
        -->
        <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3 text-left font-mono-tech text-xs text-[#1A1D2B] flex items-center justify-between">

            <!--
                MENAMPILKAN ROLE PENGGUNA

                auth() merupakan helper Laravel untuk mengakses
                informasi autentikasi pengguna yang sedang login.

                user() mengambil data pengguna yang sedang login.

                ->role mengambil nilai kolom role dari tabel users.

                ?? 'Tamu' merupakan operator null coalescing.
                Artinya, jika nilai role tidak tersedia atau null,
                maka tulisan "Tamu" akan ditampilkan.

                Contoh hasil:
                Status: admin
                Status: petugas
                Status: user
                Status: Tamu
            -->
            <span class="text-gray-500">
                Status:
                <strong class="text-[#1A1D2B]">
                    {{ ['admin' => 'Admin', 'petugas' => 'Petugas', 'user' => 'Pengguna'][auth()->user()->role ?? ''] ?? 'Tamu' }}
                </strong>
            </span>

            <!--
                Label DENIED menunjukkan bahwa permintaan akses
                pengguna ditolak oleh sistem.
            -->
            <span class="bg-[#EC5928] text-white px-2 py-0.5 rounded text-[10px] font-extrabold uppercase">
                DITOLAK
            </span>
        </div>

        <!--
            TOMBOL NAVIGASI

            Menyediakan dua pilihan agar pengguna dapat
            meninggalkan halaman error.
        -->
        <div class="pt-2 flex flex-col sm:flex-row gap-3">

            <!--
                TOMBOL KEMBALI

                javascript:history.back() adalah perintah JavaScript
                untuk mengembalikan pengguna ke halaman sebelumnya
                berdasarkan riwayat navigasi browser.

                Jika tidak ada riwayat halaman sebelumnya,
                tombol ini mungkin tidak membawa pengguna ke halaman lain.
            -->
            <a href="javascript:history.back()"
               class="tactile-btn flex-1 rounded-xl border-2 border-[#1A1D2B] bg-white py-3 px-4 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9] text-center">

                <!-- Simbol panah dan tulisan tombol kembali. -->
                &larr; Kembali
            </a>

            <!--
                TOMBOL BERANDA

                {{ url('/') }} merupakan helper Laravel
                untuk menghasilkan URL menuju halaman utama aplikasi.

                Ketika tombol ditekan, pengguna diarahkan
                kembali ke halaman beranda.
            -->
            <a href="{{ url('/') }}"
               class="tactile-btn flex-1 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] py-3 px-4 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#1d69bf] text-center">

                <!-- Simbol panah dan tulisan tombol beranda. -->
                Beranda &rarr;
            </a>
        </div>

    </div>

</body>
</html>
