{{-- One room of a dãy trọ (BrokerDashboard.jsx). $index is "__INDEX__" in the <template> copy. --}}
@php $number = is_int($index) ? $index + 1 : '__NUMBER__'; @endphp
<div class="dashboard-room-row" data-room-row>
    <input class="input" type="text" name="rooms[{{ $index }}][label]" value="{{ $room['label'] }}" placeholder="Tên phòng" aria-label="Tên phòng {{ $number }}" data-room-label>
    <input class="input" type="number" min="0" name="rooms[{{ $index }}][price]" value="{{ $room['price'] }}" placeholder="Giá" aria-label="Giá phòng {{ $number }}" data-room-price>
    <label class="dashboard-room-available">
        <input type="hidden" name="rooms[{{ $index }}][available]" value="0">
        <input type="checkbox" name="rooms[{{ $index }}][available]" value="1" @checked($room['available'])>
        Còn trống
    </label>
    <button type="button" class="btn btn-ghost btn-sm" aria-label="Xóa phòng {{ $number }}" data-room-remove>
        <x-icon name="X" :size="16" class="icon-muted" />
    </button>
</div>
