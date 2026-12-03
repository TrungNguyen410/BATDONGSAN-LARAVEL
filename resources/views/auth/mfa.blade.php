@extends('layouts.auth')

@section('title', 'Xác minh 2 bước')

@section('card')
    <h1 class="auth-title">Xác minh 2 bước</h1>
    <p class="auth-subtitle">Nhập mã OTP đã gửi đến email của bạn để hoàn tất đăng nhập.</p>

    <form method="POST" action="{{ route('login.mfa.verify') }}" novalidate>
        @csrf
        @include('partials.auth-field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'placeholder' => 'email@domain.com', 'value' => old('email', $email)])
        @include('partials.auth-field', ['name' => 'otp_code', 'label' => 'Mã OTP', 'placeholder' => 'Nhập mã 6 số', 'inputmode' => 'numeric', 'maxlength' => 6, 'autocomplete' => 'one-time-code'])

        @include('partials.auth-alerts')

        <button class="auth-btn" type="submit">Xác nhận</button>
    </form>

    <div class="auth-divider"></div>
    <div class="auth-footer-links">
        <a class="auth-link" href="{{ route('login') }}">Quay lại đăng nhập</a>
    </div>
@endsection
