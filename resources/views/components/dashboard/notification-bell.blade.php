{{-- NotificationBell (components/dashboard/NotificationBell.jsx); opened by public/js/dashboard.js. --}}
@props(['notifications' => []])
<div class="notif-bell" data-notif-bell>
    <button class="notif-bell-btn" type="button" aria-label="Thông báo" aria-expanded="false" data-notif-toggle>
        <x-icon name="Bell" :size="18" />
        @if (count($notifications) > 0)
            <span class="notif-badge">{{ count($notifications) }}</span>
        @endif
    </button>
    <div class="notif-dropdown" data-notif-dropdown hidden>
        @forelse ($notifications as $item)
            <a class="notif-item" @if (! empty($item['href'])) href="{{ $item['href'] }}" @endif>
                <x-icon :name="$item['icon']" :size="16" :class="$item['tone'] === 'warning' ? 'icon-accent' : 'icon-muted'" />
                {{ $item['text'] }}
            </a>
        @empty
            <p class="notif-empty">Không có thông báo mới.</p>
        @endforelse
    </div>
</div>
