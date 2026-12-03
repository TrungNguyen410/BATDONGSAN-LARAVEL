{{--
    The notice / error banners of the dashboards. React showed the API's message: for a rejected form
    that was Java's "Dữ liệu không hợp lệ", whose field messages are listed underneath here.
    Errors of the settings password form are shown next to that form instead.
--}}
@php
    $passwordForm = old('_form') === 'password';
    $generalError = session('error')
        ?? ($passwordForm ? null : $errors->first('general'))
        ?: ($workspace->loadError ?? null);
    $fieldErrors = $passwordForm ? [] : collect($errors->getMessages())->except('general')->flatten()->unique()->values()->all();
@endphp
@if (session('notice'))
    <div class="alert dashboard-notice">{{ session('notice') }}</div>
@endif
@if ($generalError)
    <div class="alert alert-error">{{ $generalError }}</div>
@endif
@if ($fieldErrors)
    <div class="alert alert-error">
        Dữ liệu không hợp lệ
        <ul class="dashboard-field-errors">
            @foreach ($fieldErrors as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
