{{--
    ViewingsPanel (components/dashboard/ViewingsPanel.jsx), shared by the broker and admin pages.
    $statusRoute  route name that changes the status (renders the "Cập nhật" column)
    $lookup       admin only: propertyId => ['title' => ..., 'broker' => ['name' => ..., 'phone' => ...]];
                  adds the "Môi giới" and "Thời gian gửi" columns. Java's ViewingResponse carries no
                  listing title, so without it the listing reads "Bài đăng không xác định", as in React.
--}}
@props(['viewings' => [], 'statusRoute' => null, 'lookup' => null])
@php
    $labels = ['PENDING' => 'Chờ xác nhận', 'CONFIRMED' => 'Đã xác nhận', 'CANCELLED' => 'Đã hủy'];
    $tones = ['PENDING' => 'warning', 'CONFIRMED' => 'success', 'CANCELLED' => 'muted'];
    $when = fn ($value) => $value ? \App\Support\Format\ViDate::shortDateTime($value) : 'Chưa chọn';
    $showDetails = $lookup !== null;
@endphp
@if (count($viewings) === 0)
    <x-dashboard.state-block icon="Calendar" title="Chưa có lịch hẹn xem"
        description="Khi khách hàng đặt lịch xem trên một tin đăng, yêu cầu sẽ hiển thị tại đây." />
@else
    <div class="dashboard-table-wrap">
        <table class="dashboard-table">
            <thead>
                <tr>
                    <th>Bất động sản</th>
                    @if ($showDetails)<th>Môi giới</th>@endif
                    <th>Khách hàng</th>
                    @if ($showDetails)<th>Thời gian gửi</th>@endif
                    <th>Thời gian muốn xem</th>
                    <th>Trạng thái</th>
                    @if ($statusRoute)<th class="dashboard-table-right">Cập nhật</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($viewings as $viewing)
                    @php
                        $status = $viewing->status->value;
                        $property = $lookup[$viewing->property_id] ?? null;
                        // isOverduePending(): still PENDING more than 24 hours after it was sent.
                        $overdue = $showDetails && $status === 'PENDING' && $viewing->created_at
                            && $viewing->created_at->lt(now()->subHours(24));
                    @endphp
                    <tr>
                        <td>
                            <div class="dashboard-table-name">{{ $property['title'] ?? 'Bài đăng không xác định' }}</div>
                            @if ($viewing->room_label)
                                <div class="dashboard-table-sub">Phòng: {{ $viewing->room_label }}</div>
                            @endif
                            @if ($overdue)
                                <x-dashboard.status-badge tone="danger">Cần liên hệ môi giới</x-dashboard.status-badge>
                            @endif
                        </td>
                        @if ($showDetails)
                            <td>
                                <div class="dashboard-table-name">{{ $property['broker']['name'] ?? 'Chưa rõ' }}</div>
                                @if (! empty($property['broker']['phone']))
                                    <div class="dashboard-table-sub">{{ $property['broker']['phone'] }}</div>
                                @endif
                            </td>
                        @endif
                        <td>
                            <div class="dashboard-table-name">{{ $viewing->visitor_name }}</div>
                            <div class="dashboard-table-sub">{{ $viewing->visitor_phone }}</div>
                        </td>
                        @if ($showDetails)
                            <td class="dashboard-table-sub">{{ $when($viewing->created_at) }}</td>
                        @endif
                        <td class="dashboard-table-sub">{{ $when($viewing->requested_at) }}</td>
                        <td>
                            <x-dashboard.status-badge :tone="$tones[$status] ?? 'muted'">{{ $labels[$status] ?? $status }}</x-dashboard.status-badge>
                        </td>
                        @if ($statusRoute)
                            <td class="dashboard-table-right">
                                <form method="POST" action="{{ route($statusRoute, $viewing->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select class="input" name="status" aria-label="Trạng thái lịch hẹn" data-autosubmit>
                                        @foreach ($labels as $value => $label)
                                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
