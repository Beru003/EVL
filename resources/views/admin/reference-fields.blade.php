<label>Jenis risiko
    <select name="risk_code" required>
        @foreach ($parameters as $parameter)
            <option value="{{ $parameter->code }}" @selected($code === $parameter->code)>{{ $parameter->label }}</option>
        @endforeach
    </select>
</label>
<label>Teks referensi
    <textarea name="text" required maxlength="1000" rows="3">{{ $text }}</textarea>
</label>
<label>Status
    <select name="is_active">
        <option value="1" @selected($active)>Aktif</option>
        <option value="0" @selected(! $active)>Nonaktif</option>
    </select>
</label>
