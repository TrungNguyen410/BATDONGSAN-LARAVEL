@error('general')
    <div class="alert alert-error">{{ $message }}</div>
@enderror
@if (session('status'))
    <div class="alert">{{ session('status') }}</div>
@endif
