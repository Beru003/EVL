@extends('admin.layout')
@section('judul', 'Parameter Risiko')
@section('admin-content')
    <header class="admin-heading">
        <small>ATURAN EVALUASI</small>
        <h1>Parameter Risiko</h1>
        <p>Atur bobot dampak 1–5 dan status empat jenis deteksi. Perubahan berlaku untuk evaluasi berikutnya.</p>
    </header>
    @foreach ($parameters as $parameter)
        <section>
            <h2>{{ $parameter->label }}</h2>
            <form class="admin-parameter-form" method="POST" action="{{ route('admin.parameters.update', $parameter) }}">
                @csrf @method('PATCH')
                <label>Bobot dampak
                    <select name="impact">
                        @foreach (range(1, 5) as $impact)
                            <option value="{{ $impact }}" @selected($parameter->impact === $impact)>{{ $impact }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="is_active">
                        <option value="1" @selected($parameter->is_active)>Aktif</option>
                        <option value="0" @selected(! $parameter->is_active)>Nonaktif</option>
                    </select>
                </label>
                <button class="button" type="submit">Simpan</button>
            </form>
        </section>
    @endforeach
    <p>Nilai ini tetap merupakan parameter prototipe sampai divalidasi bersama pembimbing.</p>
@endsection
