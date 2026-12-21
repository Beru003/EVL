@extends('admin.layout')
@section('judul', 'Kelola Pengguna')
@section('admin-content')
    <header class="admin-heading">
        <small>MANAJEMEN AKUN</small>
        <h1>Pengguna</h1>
        <p>Kelola akses akun pengguna EVL.</p>
    </header>
    <section>
        <form method="GET" action="{{ route('admin.users') }}" class="admin-search">
            <label for="cari-pengguna">Cari nama atau email</label>
            <div><input id="cari-pengguna" name="q" value="{{ $search }}" maxlength="100" placeholder="Nama atau email">
                <button class="button" type="submit">Cari</button>
                @if ($search)<a class="button secondary" href="{{ route('admin.users') }}">Reset</a>@endif
            </div>
        </form>
        <div class="table-scroll" role="region" aria-label="Daftar pengguna" tabindex="0">
            <table>
                <thead><tr><th>Nama</th><th>Email</th><th>Verifikasi</th><th>Akses</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td><td>{{ $user->email }}</td>
                        <td>{{ $user->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum' }}</td>
                        <td><small>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</small></td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                <button class="button secondary" type="submit">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Pengguna tidak ditemukan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </section>
@endsection
