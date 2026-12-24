{{--
    F-NTF-01 Nhật ký hoạt động (component App\Livewire\Activity\Index), chỉ Quản lý.
    Chưa có bản thiết kế riêng: dùng bố cục chung của các trang quản trị (tiêu đề, dải lọc, bảng cột theo tỷ lệ).
--}}
@use('App\Models\CompanySetting')
@use('App\Support\ActivityText')
@php
    $tz = CompanySetting::timezone();
    $logs = $this->logs;
    $select = 'h-11 w-full rounded-[8px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $label = 'text-xs font-semibold text-gray-600';
    $grid = 'grid grid-cols-[minmax(0,1.1fr)_minmax(0,1.2fr)_minmax(0,3.2fr)_minmax(0,1.3fr)] gap-3';
    $filtered = $actor || $action !== '' || $project || $from !== '' || $to !== '';
@endphp

<div class="flex flex-col gap-[18px]">
    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('nav.activity') }}</h1>
        <p class="text-sm text-gray-600">{{ __('activity_page.subtitle') }}</p>
    </header>

    <section aria-label="{{ __('activity_page.filters') }}" class="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] items-end gap-3 rounded-[12px] border border-gray-200 bg-white p-4">
        <label class="flex flex-col gap-1.5">
            <span class="{{ $label }}">{{ __('activity_page.actor') }}</span>
            <select wire:model.live="actor" class="{{ $select }}">
                <option value="">{{ __('activity_page.all') }}</option>
                @foreach ($this->actors as $u)
                    <option value="{{ $u->id }}">{{ $u->full_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="{{ $label }}">{{ __('activity_page.action') }}</span>
            <select wire:model.live="action" class="{{ $select }}">
                <option value="">{{ __('activity_page.all') }}</option>
                @foreach ($this->actions as $group => $codes)
                    <optgroup label="{{ __('activity_page.groups.'.$group) }}">
                        <option value="{{ $group }}.">{{ __('activity_page.all_in_group', ['group' => __('activity_page.groups.'.$group)]) }}</option>
                        @foreach ($codes as $code)
                            <option value="{{ $code }}">{{ \Illuminate\Support\Facades\Lang::has('activity_page.actions.'.$code) ? __('activity_page.actions.'.$code) : $code }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="{{ $label }}">{{ __('activity_page.project') }}</span>
            <select wire:model.live="project" class="{{ $select }}">
                <option value="">{{ __('activity_page.all') }}</option>
                @foreach ($this->projects as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex flex-col gap-1.5">
            <label for="nk-tu" class="{{ $label }}">{{ __('activity_page.from') }}</label>
            <x-date-input id="nk-tu" wire:model.live="from" :class="$select" />
        </div>
        <div class="flex flex-col gap-1.5">
            <label for="nk-den" class="{{ $label }}">{{ __('activity_page.to') }}</label>
            <x-date-input id="nk-den" wire:model.live="to" :class="$select" />
        </div>
        @if ($filtered)
            <button type="button" wire:click="clearFilters"
                    class="min-h-11 cursor-pointer rounded-[8px] border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-700 hover:bg-gray-50">{{ __('activity_page.clear') }}</button>
        @endif
    </section>

    <section class="overflow-hidden rounded-[12px] border border-gray-200 bg-white">
        <div class="{{ $grid }} border-b border-gray-200 bg-gray-50 px-4 py-2.5 text-xs font-semibold text-gray-600" aria-hidden="true">
            <span>{{ __('activity_page.col_time') }}</span>
            <span>{{ __('activity_page.col_actor') }}</span>
            <span>{{ __('activity_page.col_what') }}</span>
            <span>{{ __('activity_page.col_project') }}</span>
        </div>
        <ul>
            @forelse ($logs as $log)
                <li wire:key="nk-{{ $log->id }}" class="{{ $grid }} border-b border-gray-100 px-4 py-3 text-[13px] last:border-b-0">
                    <span class="text-gray-600 tabular-nums">{{ $log->created_at->timezone($tz)->localDateTime() }}</span>
                    <span class="truncate font-semibold">{{ $log->actor?->full_name ?? __('activity_page.system') }}</span>
                    <span class="break-words">{{ ActivityText::describe($log) }}</span>
                    <span class="truncate text-gray-600">{{ $log->project ? $log->project->code.' · '.$log->project->name : '—' }}</span>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-gray-500">{{ $filtered ? __('activity_page.empty_filtered') : __('activity_page.empty') }}</li>
            @endforelse
        </ul>
    </section>

    @if ($logs->hasPages())
        <div>{{ $logs->links() }}</div>
    @endif
</div>
