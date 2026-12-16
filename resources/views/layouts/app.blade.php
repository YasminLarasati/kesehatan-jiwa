<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Screening Kesehatan Jiwa') - {{ config('puskesmas.nama') }}</title>

    {{-- PALET WARNA: ganti warna cukup di sini, semua halaman ikut berubah --}}
    <style>
        :root {
            --sage:  #A8BFA3; /* warna utama (aksen, garis, progress bar) */
            --deep:  #526B58; /* judul dan tombol */
            --cream: #F6F1E8; /* background halaman */
            --soft:  #FFFDF9; /* card */
            --beige: #E6D9C8; /* aksen */
            --teks:  #33403A; /* teks isi (lebih gelap agar mudah dibaca) */
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Alpine.js: untuk interaksi kecil (usia otomatis, form bertahap) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-[color:var(--cream)] text-lg text-[color:var(--teks)] antialiased">

    <header class="border-b-4 border-[color:var(--sage)] bg-[color:var(--deep)] text-[color:var(--soft)] shadow">
        <div class="mx-auto @yield('lebar', 'max-w-xl') px-4 py-4">
            <p class="text-sm text-[color:var(--beige)]">PENA JIWA</p>
            <p class="text-sm text-[color:var(--beige)]">PBG2B Edukasi, Navigasi, dan Aksi Kesehatan Jiwa Warga</p>
            <h1 class="text-xl font-bold">{{ config('puskesmas.nama') }}</h1>
        </div>
    </header>

    <main class="mx-auto w-full @yield('lebar', 'max-w-xl') px-4 py-6">
        @yield('content')
    </main>

    <footer class="mx-auto @yield('lebar', 'max-w-xl') px-4 pb-8 text-center text-sm text-[color:var(--deep)]">
        @if (config('puskesmas.kontak'))
            <p>Kontak: {{ config('puskesmas.kontak') }}</p>
        @endif
        <p>Data Anda dijaga kerahasiaannya.</p>
        <br><br><br><br><br><br><br><br><br><br><br>
        <p>Kelompok PBG2B</p>
        <p>Profesi Bidan UNAIR 2026</p>
    </footer>

</body>
</html>
