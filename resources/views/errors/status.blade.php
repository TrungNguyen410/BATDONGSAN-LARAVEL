@extends('layouts.auth')

@section('title', 'Lỗi '.$status)

@section('card')
    <h1 class="auth-title">{{ $status }}</h1>
    <p class="auth-subtitle">{{ $message }}</p>
    <a class="auth-btn" href="{{ route('home') }}">Về trang chủ</a>
@endsection
