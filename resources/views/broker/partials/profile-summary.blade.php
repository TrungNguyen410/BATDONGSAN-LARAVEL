{{-- ProfileSummary of BrokerDashboard.jsx. --}}
@php
    $profile = $workspace->profile;
    $ready = $workspace->profileReady();
@endphp
<div class="dashboard-profile-summary">
    <div class="dashboard-profile-summary-top">
        @if ($profile?->avatar_url)
            <img class="dashboard-profile-avatar" src="{{ $profile->avatar_url }}" alt="Ảnh đại diện môi giới" width="56" height="56">
        @else
            <div class="dashboard-profile-avatar-placeholder">
                <x-icon name="User" :size="24" class="icon-muted" />
            </div>
        @endif
        <div>
            <p class="dashboard-profile-name">{{ $profile?->full_name ?: 'Chưa cập nhật tên' }}</p>
            <p class="dashboard-profile-email">{{ $profile?->email ?: 'Email tài khoản' }}</p>
        </div>
    </div>
    <div class="dashboard-profile-meta">
        <div class="dashboard-profile-line">
            <span class="dashboard-profile-line-label">Số điện thoại</span>
            <x-dashboard.status-badge tone="muted">{{ $profile?->phone ?: 'Chưa cập nhật' }}</x-dashboard.status-badge>
        </div>
        @foreach (['Facebook' => $profile?->facebook_url, 'TikTok' => $profile?->tiktok_url] as $label => $url)
            @if ($url)
                <div class="dashboard-profile-line">
                    <span class="dashboard-profile-line-label">{{ $label }}</span>
                    <a class="dashboard-profile-line-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $url }}</a>
                </div>
            @endif
        @endforeach
        <div class="dashboard-profile-line">
            <span class="dashboard-profile-line-label">Trạng thái hồ sơ</span>
            <x-dashboard.status-badge :tone="$ready ? 'success' : 'warning'">{{ $ready ? 'Sẵn sàng hiển thị' : 'Cần bổ sung' }}</x-dashboard.status-badge>
        </div>
    </div>
    <a class="auth-btn" href="{{ route('broker.settings') }}">Mở hồ sơ</a>
</div>
