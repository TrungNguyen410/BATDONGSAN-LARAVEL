@extends('layouts.auth')

@section('title', 'Đổi mật khẩu')

@section('card')
    {{-- Standalone page for now; the broker settings section reuses the same form later. --}}
    <h1 class="auth-title">Đổi mật khẩu</h1>
    <p class="auth-subtitle">{{ auth()->user()->email }}</p>

    <form method="POST" action="{{ route('account.password.update') }}" novalidate>
        @csrf
        @method('PATCH')
        @include('partials.auth-field', ['name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'type' => 'password', 'autocomplete' => 'current-password'])
        @include('partials.auth-field', ['name' => 'new_password', 'label' => 'Mật khẩu mới', 'type' => 'password', 'placeholder' => 'Tối thiểu 8 ký tự', 'autocomplete' => 'new-password'])
        @include('partials.auth-field', ['name' => 'new_password_confirmation', 'label' => 'Xác nhận mật khẩu mới', 'type' => 'password', 'autocomplete' => 'new-password'])

        @include('partials.auth-alerts')

        <button class="auth-btn" type="submit">Đổi mật khẩu</button>
    </form>
@endsection
