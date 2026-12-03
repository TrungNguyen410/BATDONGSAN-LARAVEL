{{-- section === 'dashboard' of BrokerDashboard.jsx --}}
@extends('broker.layout')
@use(App\Support\Format\ViDate)
@use(App\ViewModels\BrokerWorkspace)

@section('title_extra')
    <div class="dashboard-period-chip">
        <x-icon name="Calendar" :size="16" />
        Tháng {{ $overview['monthLabel'] }}
        <x-icon name="ChevronDown" :size="15" class="icon-muted" />
    </div>
@endsection

@section('dashboard')
    @php $stats = $overview['stats']; @endphp
    <div class="admin-filter-bar">
        <x-dashboard.date-range-filter :range="$range" />
    </div>

    <div class="grid-2 dashboard-stats-row">
        <x-dashboard.stat-card icon="Building" title="Tin đăng đang hoạt động" :value="$stats['active']" tone="navy"
            :trend="$overview['trend']" trend-context="so với kỳ trước" :series="$overview['sparkline']" series-caption="7 ngày gần nhất" />
        <x-dashboard.stat-card icon="CalendarCheck" title="Lịch hẹn xác nhận tháng này" :value="$overview['confirmedThisMonth']" tone="navy" />
    </div>

    <div class="dashboard-charts-row">
        <div class="dashboard-chart-span-2">
            <x-dashboard.trend-chart title="Hoạt động môi giới theo ngày"
                :subtitle="'Số bài đăng mới và lịch hẹn đã xác nhận theo từng ngày trong tháng '.$overview['monthLabel']"
                :data="$overview['activity']" current-label="Bài đăng" previous-label="Lịch hẹn xác nhận" />
        </div>
        <x-dashboard.panel title="Lịch hẹn sắp tới" :count="count($overview['upcoming']).' lịch'">
            @if (count($overview['upcoming']) === 0)
                <x-dashboard.state-block icon="Calendar" title="Chưa có lịch hẹn" description="Các lịch hẹn xem nhà sắp tới sẽ hiển thị tại đây." />
            @else
                <div class="dashboard-appointment-list">
                    @foreach ($overview['upcoming'] as $viewing)
                        @php $when = $viewing->requested_at ?? $viewing->created_at; @endphp
                        <div class="dashboard-appointment-item">
                            <div>
                                <div class="dashboard-table-name">{{ $viewing->visitor_name ?: 'Khách hàng' }}</div>
                                {{-- Java's ViewingResponse has no listing title, so React always fell back to "Bất động sản". --}}
                                <div class="dashboard-table-sub">Bất động sản · {{ $when ? ViDate::timeDayMonth($when) : 'Chưa có thời gian' }}</div>
                            </div>
                            <x-dashboard.status-badge :tone="$viewing->status->value === 'PENDING' ? 'warning' : 'success'">{{ $viewing->status->label() }}</x-dashboard.status-badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>
    </div>

    <div class="dashboard-charts-row">
        <div class="dashboard-chart-span-2">
            <x-dashboard.category-breakdown title="Tin đăng theo phường" :data="$overview['wardChart']" total-label="Tổng cộng" />
        </div>
        <x-dashboard.category-breakdown title="Loại hình BĐS đang quản lý" subtitle="Trọ, nhà và đất đang quản lý"
            :data="$overview['managedTypes']" total-label="Tổng cộng" />
    </div>

    <div class="dashboard-panels-row">
        <x-dashboard.panel title="Trạng thái hồ sơ" :count="$workspace->profileReady() ? 'Đủ thông tin liên hệ' : 'Cần bổ sung'">
            @include('broker.partials.profile-summary')
        </x-dashboard.panel>
        <x-dashboard.panel title="Tin gần đây" :count="count($overview['recent']).' tin mới'">
            @if (count($overview['recent']) === 0)
                <x-dashboard.state-block title="Bạn chưa có tin đăng nào" description="Tạo tin đầu tiên trong mục Tin đăng của tôi." />
            @else
                <div class="dashboard-table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>Bất động sản</th><th>Loại</th><th>Trạng thái</th><th>Thao tác</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($overview['recent'] as $listing)
                                <tr>
                                    <td>
                                        <div class="dashboard-property-cell">
                                            <x-listing-thumb class="dashboard-property-thumb" :src="$listing->image" :alt="$listing->title" width="48" height="36" />
                                            <div>
                                                <div class="dashboard-table-name dashboard-table-name-clip">{{ $listing->title }}</div>
                                                <div class="dashboard-table-sub">{{ $listing->address }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ BrokerWorkspace::categoryLabel($listing->category) }}</td>
                                    <td><x-dashboard.status-badge :tone="BrokerWorkspace::statusTone($listing)">{{ $listing->statusLabel }}</x-dashboard.status-badge></td>
                                    <td>
                                        <div class="dashboard-row-actions">
                                            <a class="dashboard-icon-link" href="{{ route('broker.properties') }}" aria-label="Sửa {{ $listing->title }}">
                                                <x-icon name="Pencil" :size="15" />
                                            </a>
                                            <a class="dashboard-icon-link" href="{{ route('properties.show', $listing->id) }}" aria-label="Xem {{ $listing->title }}">
                                                <x-icon name="Eye" :size="15" />
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-dashboard.panel>
    </div>
@endsection
