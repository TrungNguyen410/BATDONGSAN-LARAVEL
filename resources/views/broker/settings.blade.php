{{-- section === 'settings' of BrokerDashboard.jsx: profile summary, profile form and password form. --}}
@extends('broker.layout')

@section('dashboard')
    @php
        $profile = $workspace->profile;
        $passwordForm = old('_form') === 'password';
        $passwordError = $passwordForm
            ? ($errors->first('current_password') ?: $errors->first('new_password') ?: $errors->first('general'))
            : null;
    @endphp
    <div class="dashboard-profile-grid">
        <x-dashboard.panel title="Hồ sơ đang hiển thị" :count="$workspace->profileReady() ? 'Sẵn sàng đăng tin' : 'Cần cập nhật'">
            @include('broker.partials.profile-summary')
        </x-dashboard.panel>

        <form class="card dashboard-form-card" method="POST" action="{{ route('broker.profile.update') }}" enctype="multipart/form-data" data-busy-form>
            @csrf
            @method('PATCH')
            <h2 class="dashboard-section-title">Cập nhật hồ sơ môi giới</h2>
            <p class="dashboard-section-subtitle">Số điện thoại và tên môi giới sẽ hiển thị trên các tin đăng.</p>
            <div class="dashboard-form-avatar-row">
                <img class="dashboard-form-avatar-img" @if ($profile?->avatar_url) src="{{ $profile->avatar_url }}" @endif alt="Ảnh đại diện môi giới"
                     width="72" height="72" data-file-preview-target="avatar" @if (! $profile?->avatar_url) hidden @endif>
                <div class="dashboard-form-avatar-placeholder" data-file-preview-placeholder="avatar" @if ($profile?->avatar_url) hidden @endif>
                    <x-icon name="User" :size="32" class="icon-muted" />
                </div>
                <div class="auth-field dashboard-form-field-flex">
                    <label class="auth-field-label" for="profile-avatar">Ảnh đại diện môi giới</label>
                    <input id="profile-avatar" class="input" type="file" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif" data-file-preview="avatar">
                </div>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="profile-full-name">Họ tên</label>
                <input id="profile-full-name" class="input" name="fullName" value="{{ old('fullName', $profile?->full_name) }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="profile-phone">Số điện thoại</label>
                <input id="profile-phone" class="input" name="phone" value="{{ old('phone', $profile?->phone) }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="profile-facebook">Facebook</label>
                <input id="profile-facebook" class="input" type="url" name="facebookUrl" aria-label="Facebook" placeholder="https://facebook.com/..." value="{{ old('facebookUrl', $profile?->facebook_url) }}">
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="profile-tiktok">TikTok</label>
                <input id="profile-tiktok" class="input" type="url" name="tiktokUrl" aria-label="TikTok" placeholder="https://tiktok.com/@..." value="{{ old('tiktokUrl', $profile?->tiktok_url) }}">
            </div>
            <button class="auth-btn" type="submit">
                <x-icon name="Check" :size="16" class="icon-inverse" />
                Lưu hồ sơ
            </button>
        </form>

        <div class="profile-password-section">
            <h3>Đổi mật khẩu</h3>
            <form class="password-form" method="POST" action="{{ route('account.password.update') }}" data-busy-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="_form" value="password">
                <div class="form-group">
                    <label for="password-current">Mật khẩu hiện tại</label>
                    <input id="password-current" type="password" class="input" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="password-new">Mật khẩu mới</label>
                    <input id="password-new" type="password" class="input" name="new_password" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label for="password-confirm">Xác nhận mật khẩu mới</label>
                    <input id="password-confirm" type="password" class="input" name="new_password_confirmation" autocomplete="new-password" required>
                </div>
                @if ($passwordError)
                    <p class="form-error">{{ $passwordError }}</p>
                @endif
                <button class="auth-btn" type="submit" data-busy-label="Đang lưu...">Đổi mật khẩu</button>
            </form>
        </div>
    </div>
@endsection
