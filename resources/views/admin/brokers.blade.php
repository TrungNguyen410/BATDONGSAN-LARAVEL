{{-- BrokersSection.jsx: create-broker form and the broker table with lock/unlock. --}}
@extends('admin.layout')

@section('dashboard')
    <div class="dashboard-profile-grid">
        <form class="card dashboard-form-card" method="POST" action="{{ route('admin.brokers.store') }}" data-busy-form>
            @csrf
            <h2 class="dashboard-section-title">Cấp tài khoản môi giới</h2>
            <p class="dashboard-section-subtitle">Admin tạo tài khoản và gửi thông tin đăng nhập cho broker bên ngoài hệ thống.</p>
            <div class="auth-field">
                <label class="auth-field-label" for="broker-username">Tên đăng nhập</label>
                <input id="broker-username" class="input" name="username" value="{{ old('username') }}" required minlength="3">
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="broker-email">Email</label>
                <input id="broker-email" class="input" type="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="broker-password">Mật khẩu</label>
                <input id="broker-password" class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="broker-full-name">Họ tên</label>
                <input id="broker-full-name" class="input" name="fullName" value="{{ old('fullName') }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="broker-phone">Số điện thoại</label>
                <input id="broker-phone" class="input" type="tel" name="phone" value="{{ old('phone') }}" required
                       pattern="0(3[2-9]|5[25689]|7[06-9]|8[1-9]|9[0-46-9])[0-9]{7}" maxlength="10"
                       title="Số điện thoại di động Việt Nam hợp lệ, VD: 0912345678">
            </div>
            <button class="auth-btn" type="submit">
                <x-icon name="Plus" :size="16" class="icon-inverse" />
                Tạo môi giới
            </button>
        </form>

        <x-dashboard.panel title="Môi giới đang quản lý" :count="count($workspace->brokers).' hồ sơ'">
            <x-dashboard.data-table :table="$table" search-placeholder="Tìm tên, SĐT, email..."
                empty-title="Không có môi giới phù hợp" empty-description="Thử đổi từ khóa hoặc bộ lọc trạng thái.">
                @foreach ($table->visible as $broker)
                    <tr>
                        <td>{{ $broker['fullName'] ?: $broker['username'] }}</td>
                        <td>{{ $broker['phone'] ?: 'Chưa có SĐT' }}</td>
                        <td>{{ $broker['email'] }}</td>
                        <td>
                            {{-- AccountStatusToggle: the single admin account can never be locked. --}}
                            @if ($broker['role'] === 'ADMIN')
                                <x-dashboard.status-badge tone="muted">Quản trị viên</x-dashboard.status-badge>
                            @else
                                @php $locked = $broker['status'] !== 'ACTIVE'; @endphp
                                <form method="POST" action="{{ route('admin.users.status', $broker['id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $locked ? 'ACTIVE' : 'LOCKED' }}">
                                    <button class="btn btn-ghost btn-sm" type="submit">
                                        <x-icon :name="$locked ? 'Eye' : 'EyeOff'" :size="14" class="icon-muted" />
                                        {{ $locked ? 'Mở khóa' : 'Khóa' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-dashboard.data-table>
        </x-dashboard.panel>
    </div>
@endsection
