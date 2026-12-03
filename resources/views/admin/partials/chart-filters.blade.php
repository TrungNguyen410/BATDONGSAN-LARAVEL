{{--
    The filter bar of OverviewSection / ReportsSection: date range, ward and category. The selects
    submit at once; the date pills keep the ward and category.
    $idPrefix: "overview" or "reports"; $actions: optional buttons on the right.
--}}
@php $keep = array_filter(['ward' => $ward === 'all' ? null : $ward, 'category' => $category === 'all' ? null : $category]); @endphp
<div class="admin-filter-bar">
    <x-dashboard.date-range-filter :range="$range" :keep="$keep" />
    <form class="admin-filter-bar-form" method="GET" action="{{ request()->url() }}">
        @foreach ($range->queryFor($range->preset) as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <label class="dashboard-table-sub" for="{{ $idPrefix }}-ward-filter">Lọc theo phường</label>
        <select id="{{ $idPrefix }}-ward-filter" class="input" name="ward" aria-label="Lọc theo phường" data-autosubmit>
            @foreach (\App\Support\Locations::WARDS as $item)
                <option value="{{ $item['code'] }}" @selected($ward === $item['code'])>{{ $item['label'] }}</option>
            @endforeach
        </select>
        <select class="input" name="category" aria-label="Lọc theo danh mục" data-autosubmit>
            <option value="all">Tất cả danh mục</option>
            @foreach (\App\Support\Locations::CATEGORIES as $item)
                <option value="{{ $item['slug'] }}" @selected($category === $item['slug'])>{{ $item['label'] }}</option>
            @endforeach
        </select>
    </form>
    @isset($actions)
        <div class="admin-filter-bar-actions">{!! $actions !!}</div>
    @endisset
</div>
