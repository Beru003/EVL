@extends('admin.layout')
@section('judul', 'Dashboard Admin')
@section('admin-content')
    <header class="admin-heading">
        <small>DASHBOARD ADMIN</small>
        <h1>Ringkasan EVL</h1>
        <p>Pantau penggunaan dan kelola konfigurasi evaluasi.</p>
    </header>
    <div class="admin-stats">
        <a href="{{ route('admin.users') }}"><span>Pengguna</span><strong>{{ $userCount }}</strong></a>
        <div><span>Evaluasi tersimpan</span><strong>{{ $evaluationCount }}</strong></div>
        <a href="{{ route('admin.parameters') }}"><span>Parameter aktif</span><strong>{{ $activeParameters }}</strong></a>
    </div>
    <section>
        <h2>Aktivitas admin terbaru</h2>
        @forelse ($logs as $log)
            <div class="admin-log">
                <span>{{ str_replace('_', ' ', $log->action) }} · {{ $log->subject }}</span>
                <time>{{ $log->created_at->copy()->setTimezone(config('evaluasi.display_timezone'))->format('d/m/Y H:i') }}</time>
            </div>
        @empty
            <p>Belum ada perubahan oleh admin.</p>
        @endforelse
    </section>
@endsection
