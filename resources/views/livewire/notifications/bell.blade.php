{{-- Chuông thông báo ở menu trái (F-NTF-01). Số chưa đọc tự cập nhật mỗi phút khi trang đang mở. --}}
<div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" wire:poll.visible.60s>
    @php $unread = $this->unread; @endphp
    <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="ds-thong-bao"
            aria-label="{{ $unread > 0 ? __('notification.bell_unread', ['count' => $unread]) : __('notification.bell') }}"
            class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-lg px-3 text-left text-sm font-medium text-gray-300 hover:bg-gray-800/60 hover:text-white">
        <svg aria-hidden="true" class="shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/></svg>
        <span class="flex-1">{{ __('notification.title') }}</span>
        @if ($unread > 0)
            <span aria-hidden="true" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-[#DC2626] px-1.5 text-[11px] font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </button>

    <div id="ds-thong-bao" x-cloak x-show="open" x-transition.opacity
         class="absolute top-full left-0 z-50 mt-1 flex w-[360px] max-w-[calc(100vw-2rem)] flex-col rounded-[14px] border border-gray-200 bg-white text-gray-900 shadow-xl">
        <div class="flex items-center justify-between gap-2 border-b border-gray-200 px-4 py-3">
            <h2 class="text-[15px] font-bold">{{ __('notification.title') }}</h2>
            @if ($unread > 0)
                <button type="button" wire:click="markAllRead" class="cursor-pointer text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('notification.mark_all') }}</button>
            @endif
        </div>
        <ul class="flex max-h-[420px] flex-col overflow-y-auto">
            @forelse ($this->items as $item)
                <li wire:key="tb-{{ $item['id'] }}">
                    <button type="button" wire:click="openItem('{{ $item['id'] }}')"
                            class="flex w-full cursor-pointer items-start gap-2.5 border-b border-gray-100 px-4 py-3 text-left hover:bg-gray-50 {{ $item['unread'] ? 'bg-[#EFF6FF]' : '' }}">
                        <span aria-hidden="true" class="mt-1.5 size-2 shrink-0 rounded-full {{ $item['unread'] ? 'bg-primary' : 'bg-transparent' }}"></span>
                        <span class="flex min-w-0 flex-col gap-0.5">
                            <span class="text-[13px] leading-snug {{ $item['unread'] ? 'font-semibold' : 'text-gray-700' }}">{{ $item['text'] }}</span>
                            <span class="text-xs text-gray-500">
                                {{ $item['when'] }}@if ($item['unread']) · <span class="sr-only">{{ __('notification.unread') }}</span>@endif
                            </span>
                        </span>
                    </button>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-[13px] text-gray-600">{{ __('notification.empty') }}</li>
            @endforelse
        </ul>
        @if ($this->items->count() >= \App\Livewire\Notifications\Bell::LIMIT)
            <p class="px-4 py-2 text-center text-xs text-gray-500">{{ __('notification.more', ['count' => \App\Livewire\Notifications\Bell::LIMIT]) }}</p>
        @endif
    </div>
</div>
