@extends('layouts.evl')
@section('navbar')
    @include('components.navbar')
@endsection
@section('konten')
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-sidebar-header">
            <div>
                <small>AREA ADMIN</small>
                <h2>Manajemen EVL</h2>
            </div>
            <button class="admin-menu-toggle" type="button" aria-label="Buka menu navigasi admin"
                aria-controls="admin-sidebar-menu" aria-expanded="false" hidden>
                <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
            </button>
        </div>
        <nav id="admin-sidebar-menu" aria-label="Navigasi admin">
            <a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.index')) aria-current="page" @endif>Ringkasan</a>
            <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users*')) aria-current="page" @endif>Pengguna</a>
            <a href="{{ route('admin.parameters') }}" @if(request()->routeIs('admin.parameters*')) aria-current="page" @endif>Parameter Risiko</a>
            <a href="{{ route('admin.references') }}" @if(request()->routeIs('admin.references*')) aria-current="page" @endif>Referensi Semantik</a>
        </nav>
    </aside>
    <main class="admin-main" id="konten-utama">
        @include('components.auth-messages')
        @yield('admin-content')
    </main>
</div>
@endsection
