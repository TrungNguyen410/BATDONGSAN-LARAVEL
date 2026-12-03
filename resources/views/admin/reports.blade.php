{{-- ReportsSection.jsx --}}
@extends('admin.layout')

@section('dashboard')
    @include('admin.partials.chart-filters', ['idPrefix' => 'reports'])

    <div class="dashboard-live-row">
        <x-dashboard.trend-chart title="Tăng trưởng người dùng mới" subtitle="Tính từ khi có dữ liệu thực tế"
            :data="$reports['growth']" current-label="Tài khoản mới" previous-label="Kỳ trước" />
        <x-dashboard.category-breakdown title="Phân bổ tin đăng theo khu vực"
            subtitle="Theo các phường/khu vực đang có dữ liệu trong hệ thống"
            :data="$reports['distribution']" total-label="Tổng cộng" />
    </div>

    <x-dashboard.ward-matrix title="Mật độ tin theo phường" subtitle="Số lượng tin đăng theo từng danh mục, theo phường"
        :rows="$reports['matrix']" />

    <div class="dashboard-charts-row">
        <div class="dashboard-chart-span-2">
            <x-dashboard.ranking-list title="Top môi giới theo hoạt động"
                subtitle="Xếp hạng theo tổng số tin đăng và lịch hẹn đã xác nhận"
                :data="$reports['topBrokers']" primary-label="tin đăng" secondary-label="lịch hẹn xác nhận" />
        </div>
        <x-dashboard.panel title="Danh sách môi giới" :count="count($workspace->brokers).' tài khoản'">
            @if (count($reports['brokerRows']) === 0)
                <x-dashboard.state-block icon="IdCard" title="Chưa có môi giới" description="Tài khoản môi giới mới sẽ hiển thị tại đây." />
            @else
                <div class="dashboard-broker-list">
                    @foreach ($reports['brokerRows'] as $row)
                        <div class="dashboard-broker-row">
                            <div>
                                <div class="dashboard-table-name">{{ $row['name'] }}</div>
                                <div class="dashboard-table-sub">{{ $row['listings'] }} tin đăng · hiệu suất {{ $row['performance'] }}%</div>
                            </div>
                            <x-dashboard.status-badge :tone="$row['status'] === 'ACTIVE' ? 'success' : 'warning'">
                                {{ $row['status'] === 'ACTIVE' ? 'Hoạt động' : 'Tạm khóa' }}
                            </x-dashboard.status-badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>
    </div>
@endsection
