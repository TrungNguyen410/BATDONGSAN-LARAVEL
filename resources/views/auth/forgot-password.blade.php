@extends('layouts.auth')

@section('title', 'Quên mật khẩu')

@section('card')
    <h1 class="auth-title">Quên mật khẩu?</h1>
    <p class="auth-subtitle">Không sao, nhập email để nhận hướng dẫn đặt lại mật khẩu.</p>

    <form method="POST" action="{{ route('password.forgot.send') }}" novalidate>
        @csrf
        @include('partials.auth-field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'placeholder' => 'Nhập email cá nhân hoặc email tài khoản'])

        @include('partials.auth-alerts')

        <button class="auth-btn" type="submit">Gửi liên kết đặt lại</button>
    </form>

    <div class="auth-divider"></div>
    <div class="auth-footer-links">
        <a class="auth-link" href="{{ route('login') }}">Quay lại đăng nhập</a>
    </div>
@endsection
