@extends('layouts.auth')

@section('title', 'Đặt mật khẩu mới')

@section('card')
    <h1 class="auth-title">Đặt mật khẩu mới</h1>
    <p class="auth-subtitle">Nhập mã OTP đã nhận qua email và mật khẩu mới của bạn.</p>

    <form method="POST" action="{{ route('password.reset.update') }}" novalidate>
        @csrf
        @include('partials.auth-field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'placeholder' => 'Nhập email cá nhân hoặc email tài khoản', 'value' => old('email', $email)])
        @include('partials.auth-field', ['name' => 'otp_code', 'label' => 'Mã OTP', 'placeholder' => 'Nhập mã 6 số', 'inputmode' => 'numeric', 'maxlength' => 6, 'autocomplete' => 'one-time-code'])
        @include('partials.auth-field', ['name' => 'new_password', 'label' => 'Mật khẩu mới', 'type' => 'password', 'placeholder' => 'Tối thiểu 8 ký tự', 'autocomplete' => 'new-password'])
        @include('partials.auth-field', ['name' => 'new_password_confirmation', 'label' => 'Xác nhận mật khẩu mới', 'type' => 'password', 'placeholder' => 'Nhập lại mật khẩu mới', 'autocomplete' => 'new-password'])

        @include('partials.auth-alerts')

        <button class="auth-btn" type="submit">Đặt lại mật khẩu</button>
    </form>

    <div class="auth-divider"></div>
    <div class="auth-footer-links">
        <a class="auth-link" href="{{ route('login') }}">Quay lại đăng nhập</a>
    </div>
@endsection
