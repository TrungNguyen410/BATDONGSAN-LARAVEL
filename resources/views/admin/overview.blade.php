{{-- OverviewSection.jsx --}}
@extends('admin.layout')
@use(App\Support\Format\ViDate)

@section('title_extra')
    <div class="dashboard-period-chip">
        <x-icon name="Calendar" :size="16" />
        Tháng {{ $monthLabel }}
        <x-icon name="ChevronDown" :size="15" class="icon-muted" />
    </div>
@endsection

@section('dashboard')
    @php
        $exportUrl = request()->url().'?'.http_build_query(array_merge(request()->query(), ['export' => 'csv']));
        $actions = '<a class="btn btn-primary btn-sm" href="'.e(route('admin.brokers')).'">＋ Cấp tài khoản môi giới</a>'
            .'<a class="btn btn-ghost btn-sm" href="'.e($exportUrl).'">Xuất báo cáo</a>';
    @endphp
    @include('admin.partials.chart-filters', ['idPrefix' => 'overview', 'actions' => $actions])

    <div class="grid-3 dashboard-stats-row">
        @foreach ($overview['kpis'] as $kpi)
            <x-dashboard.stat-card :icon="$kpi['icon']" :title="$kpi['title']" :value="$kpi['value']" :tone="$kpi['tone']" :href="$kpi['href']" />
        @endforeach
    </div>

    <div class="dashboard-hero-row">
        <div class="dashboard-hero-col-narrow">
            <x-dashboard.stat-card icon="Building" title="Tổng số tin đăng" :value="$overview['filteredCount']" tone="navy"
                :href="route('admin.properties')" :trend="$overview['trend']" trend-context="so với kỳ trước"
                :series="$overview['sparkline']" series-caption="7 ngày gần nhất" />
            <x-dashboard.category-breakdown title="Phân bổ theo danh mục" :data="$overview['categories']" total-label="Tổng cộng" />
        </div>
        <div class="dashboard-hero-col-wide">
            <x-dashboard.trend-chart title="Hoạt động hệ thống theo tháng"
                subtitle="Tin đăng mới và lịch hẹn đã xác nhận, tính từ khi có dữ liệu thực tế"
                :data="$overview['activity']" current-label="Tin đăng" previous-label="Lịch hẹn xác nhận" />
            <x-dashboard.panel title="Log hoạt động hệ thống" :count="count($overview['auditItems']).' mục mới'">
                <div class="dashboard-audit-list">
                    @foreach ($overview['auditItems'] as $item)
                        <div class="dashboard-audit-item">
                            <div class="dashboard-audit-meta">
                                <p class="dashboard-audit-title">{{ $item['title'] }}</p>
                                <p class="dashboard-audit-sub">{{ $item['description'] }}</p>
                            </div>
                            <span class="dashboard-table-sub">{{ $item['date'] ? ViDate::fullDate($item['date']) : 'Chưa rõ' }}</span>
                        </div>
                    @endforeach
                </div>
            </x-dashboard.panel>
        </div>
    </div>

    <x-dashboard.panel title="Tình trạng hệ thống" :count="$overview['filteredCount'].' tin trong bộ lọc'">
        <div class="dashboard-system-lines">
            @foreach ($overview['system'] as $label => $value)
                <div class="dashboard-system-line">
                    <span class="dashboard-system-line-label">{{ $label }}</span>
                    <span class="dashboard-system-line-value">{{ $value }}</span>
                </div>
            @endforeach
        </div>
    </x-dashboard.panel>
@endsection
