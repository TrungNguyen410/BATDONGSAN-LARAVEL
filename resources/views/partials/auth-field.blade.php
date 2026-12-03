{{-- Port of LoginPage's <Field>: label, input, inline error. --}}
<div class="auth-field">
    <label class="auth-field-label" for="{{ $name }}">{{ $label }}</label>
    <input
        class="input"
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type ?? 'text' }}"
        placeholder="{{ $placeholder ?? '' }}"
        @if (($type ?? 'text') !== 'password') value="{{ $value ?? old($name) }}" @endif
        @isset($inputmode) inputmode="{{ $inputmode }}" @endisset
        @isset($maxlength) maxlength="{{ $maxlength }}" @endisset
        @isset($autocomplete) autocomplete="{{ $autocomplete }}" @endisset
    >
    @error($name)
        <p class="auth-field-error">{{ $message }}</p>
    @enderror
</div>
