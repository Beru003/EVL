<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · EVL</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['halaman-unggah' => request()->routeIs('unggah'), 'halaman-admin' => request()->routeIs('admin.*')])>
    <div class="navigation-progress" data-navigation-progress aria-hidden="true" hidden></div>
    @yield('navbar')
    @yield('konten')
    @unless (request()->routeIs('masuk', 'daftar'))
        <footer class="bar"><span>Sistem Evaluasi Risiko Kebocoran Informasi</span><span>Prototipe antarmuka</span></footer>
    @endunless
</body>
</html>
