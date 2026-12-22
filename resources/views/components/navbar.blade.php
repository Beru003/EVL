<header class="navbar">
    <a class="navbar-brand" href="{{ route('unggah') }}" aria-label="Evaluasi Risiko, ke halaman unggah">
        <img src="{{ asset('images/LOGO%20EVL.svg') }}" alt="" width="44" height="44">
        <span>
            EVALUASI RISIKO
            <span class="navbar-subtitle">Sistem Perlindungan Informasi</span>
        </span>
    </a>

    <button class="navbar-menu-toggle" type="button" aria-label="Buka menu navigasi"
        aria-controls="navbar-main-links" aria-expanded="false" hidden>
        <span aria-hidden="true"></span>
        <span aria-hidden="true"></span>
        <span aria-hidden="true"></span>
    </button>
    <nav class="navbar-links" id="navbar-main-links" aria-label="Navigasi utama">
        @unless (request()->routeIs('admin.*'))
            @unless (request()->routeIs('unggah'))
                <a href="{{ route('unggah') }}">Unggah Dokumen</a>
            @endunless

            <a href="{{ route('riwayat') }}">Riwayat Evaluasi</a>
        @endunless
        @can('access-admin')
            <a href="{{ route('admin.index') }}">Dashboard Admin</a>
        @endcan

        @auth
            <span class="navbar-avatar" role="img" aria-label="{{ auth()->user()->name }}">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button class="navbar-button" type="submit">Keluar</button>
            </form>
        @else
            <a class="navbar-button" href="{{ route('masuk') }}">Masuk</a>
        @endauth
    </nav>
</header>
