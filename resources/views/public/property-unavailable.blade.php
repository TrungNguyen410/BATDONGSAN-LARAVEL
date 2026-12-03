{{-- The error state of PropertyDetailPage.jsx: a missing or hidden listing, never a made-up one. --}}
@extends('layouts.main')

@section('page_title', 'Chi tiết bất động sản — Công Tín Land')
@section('description', 'Thông tin chi tiết bất động sản tại Trà Vinh: giá, diện tích, pháp lý, tiện ích và liên hệ môi giới.')

@section('content')
    <div class="container">
        <div class="detail-state" role="alert">
            <x-icon name="AlertCircle" size="32" class="icon-muted" />
            <h1 class="detail-state-title">Không tải được tin đăng</h1>
            <p class="detail-state-text">Tin có thể đã bị gỡ, hoặc kết nối đang gặp sự cố.</p>
            <div class="detail-state-actions">
                <a href="{{ url()->current() }}" class="detail-state-retry">Thử lại</a>
                <a href="{{ route('properties.search') }}" class="detail-state-browse">Xem các tin đang đăng</a>
            </div>
        </div>
    </div>
@endsection
