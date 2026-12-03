@extends('layouts.base')

@section('body')
    <div class="auth-shell">
        <div class="auth-card">
            <div class="auth-brand-wrap">
                <a href="{{ route('home') }}" aria-label="{{ config('app.name') }}">
                    @include('partials.brand-logo')
                </a>
            </div>
            @yield('card')
        </div>
    </div>
@endsection
