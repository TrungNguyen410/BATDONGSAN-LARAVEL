{{-- AuditLogSection.jsx: the newest 50 audit entries, filtered by date range and action. --}}
@extends('admin.layout')
@use(App\Support\Format\ViDate)
@use(App\ViewModels\AdminWorkspace)

@section('dashboard')
    @php
        $keep = array_merge($range->queryFor($range->preset), array_filter(['action' => $action === 'all' ? null : $action]));
        $pillKeep = array_filter(['action' => $action === 'all' ? null : $action, 'q' => $table->query]);
    @endphp
    <x-dashboard.panel title="Nhật ký hoạt động" :count="count($table->filtered).' bản ghi'">
        <x-dashboard.data-table :table="$table" :keep="$keep" search-placeholder="Tìm đối tượng, chi tiết..."
            empty-title="Chưa có nhật ký"
            empty-description="Khi admin cấp tài khoản, khóa/mở tài khoản, đổi trạng thái bài đăng hoặc lịch hẹn, hoạt động sẽ hiển thị tại đây.">
            <x-slot:toolbar>
                <x-dashboard.date-range-filter :range="$range" :keep="$pillKeep" embedded />
                @if ($range->preset !== 'custom' && $range->preset !== 'all')
                    <input type="hidden" name="range" value="{{ $range->preset }}">
                @endif
                <select class="input" name="action" aria-label="Lọc theo hành động" data-autosubmit>
                    <option value="all">Tất cả hành động</option>
                    @foreach (AdminWorkspace::AUDIT_ACTION_LABELS as $id => $label)
                        <option value="{{ $id }}" @selected($action === $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-slot:toolbar>
            @foreach ($table->visible as $log)
                <tr>
                    <td>{{ ViDate::shortDateTime($log['createdAtDate']) }}</td>
                    <td>{{ AdminWorkspace::AUDIT_ACTION_LABELS[$log['action']] ?? $log['action'] }}</td>
                    <td>{{ $log['targetLabel'] }}</td>
                    <td>{{ $log['detail'] }}</td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    </x-dashboard.panel>
@endsection
