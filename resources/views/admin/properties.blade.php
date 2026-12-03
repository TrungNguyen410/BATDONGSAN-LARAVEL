{{-- PropertiesSection.jsx: every loaded listing with ward/category/status filters, hide and restore. --}}
@extends('admin.layout')
@use(App\Support\Locations)
@use(App\ViewModels\AdminTables)
@use(App\ViewModels\AdminWorkspace)

@section('dashboard')
    @php
        $keep = array_filter([
            'ward' => $ward === 'all' ? null : $ward,
            'category' => $category === 'all' ? null : $category,
            'status' => $status === 'all' ? null : $status,
        ]);
        $tone = fn (string $raw) => match ($raw) {
            'AVAILABLE' => 'success',
            'SOLD', 'RENTED' => 'info',
            default => 'muted',
        };
    @endphp
    <x-dashboard.panel title="Bài đăng từ môi giới" :count="count($filtered).'/'.count($workspace->properties).' tin đăng'">
        <x-dashboard.data-table :table="$table" :keep="$keep" search-placeholder="Tìm tin, địa chỉ..."
            empty-title="Không có bài đăng phù hợp" empty-description="Thử đổi từ khóa hoặc bộ lọc trạng thái.">
            <x-slot:toolbar>
                <select class="input" name="ward" aria-label="Lọc theo phường" data-autosubmit>
                    @foreach (Locations::WARDS as $item)
                        <option value="{{ $item['code'] }}" @selected($ward === $item['code'])>{{ $item['label'] }}</option>
                    @endforeach
                </select>
                <select class="input" name="category" aria-label="Lọc theo danh mục" data-autosubmit>
                    <option value="all">Tất cả danh mục</option>
                    @foreach (Locations::CATEGORIES as $item)
                        <option value="{{ $item['slug'] }}" @selected($category === $item['slug'])>{{ $item['label'] }}</option>
                    @endforeach
                </select>
                <select class="input" name="status" aria-label="Lọc theo trạng thái" data-autosubmit>
                    <option value="all">Tất cả trạng thái</option>
                    @foreach (AdminWorkspace::PROPERTY_STATUS_FILTERS as $id => $label)
                        <option value="{{ $id }}" @selected($status === $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-slot:toolbar>
            @foreach ($table->visible as $property)
                @php $hidden = $property['rawStatus'] === 'HIDDEN'; @endphp
                <tr>
                    <td><a class="dashboard-table-name" href="{{ route('properties.show', $property['id']) }}">{{ $property['title'] }}</a></td>
                    <td>{{ $property['brokerName'] ?: 'Công Tín Land' }}</td>
                    <td>{{ Locations::wardLabel($property['ward']) }}</td>
                    <td>{{ AdminTables::categoryLabel($property['category']) }}</td>
                    <td>{{ $property['priceLabel'] }}</td>
                    <td>
                        <x-dashboard.status-badge :tone="$tone($property['rawStatus'])">{{ $property['statusLabel'] ?: $property['rawStatus'] }}</x-dashboard.status-badge>
                    </td>
                    <td>{{ AdminTables::propertyDate($property) }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.properties.status', $property['id']) }}"
                              @unless ($hidden) data-confirm="Gỡ bài đăng này khỏi trang công khai?" @endunless>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $hidden ? 'AVAILABLE' : 'HIDDEN' }}">
                            <button class="btn btn-ghost btn-sm" type="submit" aria-label="{{ $hidden ? 'Khôi phục bài đăng' : 'Gỡ bài đăng' }}">
                                <x-icon :name="$hidden ? 'Eye' : 'EyeOff'" :size="16" class="icon-muted" />
                                {{ $hidden ? 'Khôi phục' : 'Gỡ bài đăng' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    </x-dashboard.panel>
@endsection
