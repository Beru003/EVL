@if (session('status'))
    <p role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div class="auth-errors" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
