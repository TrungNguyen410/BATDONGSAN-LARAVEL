@extends('layouts.auth')

@section('title', 'Đăng nhập')

@section('card')
    @if ($homePath)
        <h1 class="auth-title">Bạn đã đăng nhập</h1>
        <p class="auth-subtitle">{{ auth()->user()->email }}</p>
        <a class="auth-btn" href="{{ $homePath }}">Vào trang làm việc</a>
    @else
        <h1 class="auth-title">Đăng nhập</h1>
        <p class="auth-subtitle">Tiếp tục vào {{ config('app.name') }}.</p>

        <form method="POST" action="{{ route('login.attempt') }}" novalidate>
            @csrf
            @include('partials.auth-field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'placeholder' => 'email@domain.com', 'autocomplete' => 'username'])
            @include('partials.auth-field', ['name' => 'password', 'label' => 'Mật khẩu', 'type' => 'password', 'placeholder' => 'Tối thiểu 8 ký tự', 'autocomplete' => 'current-password'])

            <div class="auth-row">
                {{-- Decorative in the React page as well: there is no remember-me behaviour. --}}
                <label class="auth-remember">
                    <input type="checkbox">
                    Ghi nhớ đăng nhập
                </label>
                <a class="auth-link" href="{{ route('password.forgot') }}">Quên mật khẩu?</a>
            </div>

            @include('partials.auth-alerts')

            <button class="auth-btn" type="submit">Đăng nhập</button>
        </form>

        <div class="auth-divider"></div>
        <div class="auth-footer-links"></div>
    @endif
@endsection
