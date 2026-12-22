@extends('admin.layout')
@section('judul', 'Referensi Semantik')
@section('admin-content')
    <header class="admin-heading">
        <small>ATURAN EVALUASI</small>
        <h1>Referensi Semantik</h1>
        <p>Kelola contoh teks untuk pencocokan makna. Bobot mengikuti Parameter Risiko.</p>
    </header>
    <section>
        <h2>Tambah referensi</h2>
        <form method="POST" action="{{ route('admin.references.store') }}">
            @csrf
            @include('admin.reference-fields', ['code' => old('risk_code'), 'text' => old('text', ''), 'active' => (bool) old('is_active', true)])
            <button class="button" type="submit">Tambah</button>
        </form>
    </section>
    <section>
        <h2>Daftar referensi</h2>
        @forelse ($references as $reference)
            <details class="text-preview">
                <summary>{{ $reference->riskParameter?->label }} · #{{ $reference->id }} · {{ $reference->is_active ? 'Aktif' : 'Nonaktif' }}</summary>
                <form method="POST" action="{{ route('admin.references.update', $reference) }}">
                    @csrf @method('PATCH')
                    @include('admin.reference-fields', ['code' => $reference->risk_code, 'text' => $reference->text, 'active' => $reference->is_active])
                    <button class="button" type="submit">Simpan</button>
                </form>
            </details>
        @empty
            <p>Belum ada referensi.</p>
        @endforelse
        <nav aria-label="Halaman referensi">
            @if ($references->previousPageUrl()) <a href="{{ $references->previousPageUrl() }}">← Sebelumnya</a> @endif
            <span>Halaman {{ $references->currentPage() }} dari {{ $references->lastPage() }}</span>
            @if ($references->nextPageUrl()) <a href="{{ $references->nextPageUrl() }}">Berikutnya →</a> @endif
        </nav>
    </section>
    <p>Gunakan contoh sintetis tanpa data pribadi asli.</p>
@endsection
