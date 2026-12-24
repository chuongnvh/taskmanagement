{{--
    F-PRJ-01 Tổng quan (component App\Livewire\Overview\Index), theo bản thiết kế "Tổng quan".
    Bỏ (ngoài đặc tả): "Kết luận nhanh", nút "Xuất báo cáo PDF", khối "Mốc quan trọng sắp tới", nhãn "Số liệu mẫu",
    dòng "Cần quyết định" ở rủi ro. Cột Ngân sách và ô Ngân sách chỉ hiện với người có quyền budget.view.
--}}
@use('App\Models\CompanySetting')
@use('App\Support\Money')
@php
    $data = $this->data;
    $summary = $data['summary'];
    $tz = CompanySetting::timezone();
    $canBudget = auth()->user()->can('budget.view');
    $lights = [
        'green' => ['dot' => 'bg-[#16A34A]', 'badge' => 'bg-[#DCFCE7] text-[#14532D]', 'fill' => 'bg-[#15803D]'],
        'yellow' => ['dot' => 'bg-[#D97706]', 'badge' => 'bg-[#FEF3C7] text-[#78350F]', 'fill' => 'bg-[#D97706]'],
        'red' => ['dot' => 'bg-[#DC2626]', 'badge' => 'bg-[#FEE2E2] text-[#7F1D1D]', 'fill' => 'bg-[#DC2626]'],
    ];
    $levels = [
        'high' => ['card' => 'border-[#FCA5A5] bg-[#FEF2F2]', 'chip' => 'bg-[#DC2626] text-white'],
        'medium' => ['card' => 'border-[#FDE68A] bg-[#FFFBEB]', 'chip' => 'bg-[#FEF3C7] text-[#78350F]'],
        'low' => ['card' => 'border-gray-200 bg-gray-50', 'chip' => 'bg-gray-200 text-gray-700'],
    ];
    $grid = $canBudget
        ? 'grid grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,1.1fr)_minmax(0,1.2fr)] gap-4'
        : 'grid grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,1.1fr)] gap-4';
    $card = 'flex flex-[1_1_200px] flex-col gap-1.5 rounded-[12px] border px-[18px] py-4';
    $date = fn ($d) => $d ? $d->localDate() : '—';
    $riskLimit = 8;
@endphp

<div class="flex flex-col gap-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <p class="text-sm text-gray-600">
                {{ __('overview.updated', ['time' => now()->timezone($tz)->localDateTime()]) }}
                · {{ __('overview.running', ['count' => $summary['count']]) }}
            </p>
            <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('nav.overview') }}</h1>
        </div>
        @can('admin.manage')
            <a href="{{ route('projects.create') }}" wire:navigate
               class="inline-flex h-11 items-center gap-2 rounded-[10px] bg-primary px-[18px] text-sm font-bold text-white hover:bg-[#1D4ED8]">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('overview.new_project') }}
            </a>
        @endcan
    </header>

    {{-- 4 ô tóm tắt --}}
    <section aria-label="{{ __('overview.cards') }}" class="flex flex-wrap gap-4">
        <div class="{{ $card }} gap-2.5 border-gray-200 bg-white">
            <span class="text-[13px] text-gray-600">{{ __('overview.card_status') }}</span>
            <div class="flex flex-wrap gap-3.5">
                @foreach (['green', 'yellow', 'red'] as $l)
                    <span class="flex items-center gap-1.5">
                        <span aria-hidden="true" class="size-3 rounded-full {{ $lights[$l]['dot'] }}"></span>
                        <span class="text-2xl font-bold">{{ $summary['lights'][$l] }}</span>
                        <span class="text-xs text-gray-700">{{ __('overview.light.'.$l) }}</span>
                    </span>
                @endforeach
            </div>
        </div>

        @if ($canBudget)
            <div class="{{ $card }} border-gray-200 bg-white">
                <span class="text-[13px] text-gray-600">{{ __('overview.card_budget') }}</span>
                @if ($summary['budget_pct'] === null)
                    <span class="text-[26px] font-bold">{{ Money::format($summary['used']) }}</span>
                    <span class="text-xs text-gray-700">{{ __('overview.no_budget') }}</span>
                @else
                    <span class="text-[26px] font-bold">{{ Money::format($summary['used']) }}
                        <span class="text-sm font-medium text-gray-600">/ {{ Money::format($summary['budget']) }}</span></span>
                    <div role="img" aria-label="{{ __('overview.card_budget_aria', ['pct' => $summary['budget_pct']]) }}" class="h-2 overflow-hidden rounded-full bg-gray-200">
                        <div class="h-full rounded-full bg-gray-700" style="width: {{ min(100, $summary['budget_pct']) }}%"></div>
                    </div>
                @endif
            </div>
        @endif

        <div class="{{ $card }} border-[#FECACA] bg-[#FEF2F2]">
            <span class="text-[13px] text-[#7F1D1D]">{{ auth()->user()->isAdmin() ? __('overview.card_late') : __('overview.card_late_mine') }}</span>
            <span class="text-[26px] font-bold text-[#B91C1C]">{{ $summary['late'] }}</span>
            <span class="text-xs text-[#7F1D1D]">{{ $summary['late'] ? $summary['late_where'] : __('overview.no_late') }}</span>
        </div>

        <div class="{{ $card }} border-gray-200 bg-white">
            <span class="text-[13px] text-gray-600">{{ __('overview.card_delay') }}</span>
            <span class="text-[26px] font-bold">{{ __('overview.days', ['count' => $summary['worst']['delay'] ?? 0]) }}</span>
            <span class="text-xs text-gray-700">
                @if ($summary['worst'])
                    {{ __('overview.worst', ['name' => $summary['worst']['project']->name,
                        'target' => $date($summary['worst']['project']->target_date), 'forecast' => $date($summary['worst']['project']->forecast_date)]) }}
                @else
                    {{ __('overview.no_delay') }}
                @endif
            </span>
        </div>
    </section>

    {{-- Danh sách dự án (biểu đồ tiến độ) --}}
    <section aria-label="{{ __('overview.projects') }}" class="flex flex-col gap-3.5 rounded-[14px] border border-gray-200 bg-white px-[22px] py-5">
        <div class="flex flex-col gap-1">
            <h2 class="text-lg font-bold">{{ __('overview.projects') }}</h2>
            <p class="text-[13px] text-gray-600">{{ __('overview.projects_hint') }}</p>
        </div>

        <div class="flex flex-col">
            <div class="{{ $grid }} border-b border-gray-200 pb-2.5 text-xs font-semibold text-gray-600" aria-hidden="true">
                <span>{{ __('overview.col_project') }}</span>
                <span>{{ __('overview.col_status') }}</span>
                <span>{{ __('overview.col_progress') }}</span>
                <span>{{ __('overview.col_launch') }}</span>
                @if ($canBudget)
                    <span>{{ __('overview.col_budget') }}</span>
                @endif
            </div>

            @forelse ($data['active'] as $r)
                @php
                    $p = $r['project'];
                    $gap = $r['actual'] - $r['plan'];
                    $st = $lights[$r['light']];
                @endphp
                <div wire:key="da-{{ $p->id }}" class="{{ $grid }} items-center border-b border-gray-100 py-4">
                    <div class="flex min-w-0 flex-col gap-1">
                        <a href="{{ route('projects.show', $p) }}" wire:navigate class="flex items-center gap-2 text-[15px] font-bold text-gray-900 hover:underline">
                            <span aria-hidden="true" class="size-2.5 flex-none rounded-[3px]" style="background: {{ $p->color }}"></span>
                            <span class="truncate">{{ $p->name }}</span>
                            <svg aria-hidden="true" class="flex-none" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                        </a>
                        @if ($r['process'])
                            <span class="text-xs text-gray-600">{{ __('overview.process', ['code' => $r['process']->code]) }} · {{ __('overview.lead', ['name' => $r['process']->lead?->full_name ?? '—']) }}</span>
                        @else
                            <span class="text-xs text-gray-600">{{ __('overview.no_process') }}</span>
                        @endif
                        @if ($p->status_note)
                            <span class="text-[13px] leading-[1.45] text-gray-700">{{ $p->status_note }}</span>
                        @endif
                        @if ($r['late'])
                            <span class="text-xs font-semibold text-[#B91C1C]">{{ __('overview.late_tasks', ['count' => $r['late']]) }}</span>
                        @endif
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-[5px] text-xs font-bold {{ $st['badge'] }}">
                            <span aria-hidden="true" class="size-2 rounded-full {{ $st['dot'] }}"></span>{{ __('overview.light.'.$r['light']) }}
                        </span>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <div role="img" aria-label="{{ __('overview.progress_aria', ['name' => $p->name, 'actual' => $r['actual'], 'plan' => $r['plan']]) }}"
                             class="relative h-3 rounded-full bg-gray-200">
                            <div class="h-full rounded-full {{ $st['fill'] }}" style="width: {{ $r['actual'] }}%"></div>
                            <div class="absolute -top-1 -bottom-1 w-[3px] rounded-[2px] bg-gray-900" style="left: calc({{ $r['plan'] }}% - 1px)"></div>
                        </div>
                        <span class="text-xs text-gray-700">
                            <b class="text-sm text-gray-900">{{ $r['actual'] }}%</b> {{ __('overview.actual') }} · {{ __('overview.plan', ['pct' => $r['plan']]) }} ·
                            @if ($gap > 0)
                                <span class="font-bold text-[#15803D]">{{ __('overview.ahead', ['points' => $gap]) }}</span>
                            @elseif ($gap < 0)
                                <span class="font-bold text-[#B91C1C]">{{ __('overview.behind', ['points' => -$gap]) }}</span>
                            @else
                                <span class="font-bold text-[#15803D]">{{ __('overview.on_plan') }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="text-[13px] text-gray-700">{{ __('overview.deadline') }} <b>{{ $date($p->target_date) }}</b> · {{ __('overview.forecast') }} <b>{{ $date($p->forecast_date) }}</b></span>
                        <span class="self-start rounded-full px-[9px] py-[3px] text-xs font-bold {{ $r['delay'] > 0 ? 'bg-[#FEE2E2] text-[#7F1D1D]' : 'bg-[#DCFCE7] text-[#14532D]' }}">
                            {{ $r['delay'] > 0 ? __('overview.late_days', ['days' => $r['delay']]) : ($r['delay'] < 0 ? __('overview.early_days', ['days' => -$r['delay']]) : __('overview.on_time')) }}
                        </span>
                    </div>
                    @if ($canBudget)
                        <div class="flex flex-col gap-1.5">
                            @if ($r['budget_pct'] === null)
                                <span class="text-xs text-gray-600">{{ __('overview.no_budget') }}</span>
                            @else
                                <div role="img" aria-label="{{ __('overview.budget_aria', ['name' => $p->name, 'used' => Money::format($r['used']), 'budget' => Money::format($r['budget'])]) }}"
                                     class="h-2 overflow-hidden rounded-full bg-gray-200">
                                    <div class="h-full rounded-full {{ $r['overspend'] ? 'bg-[#DC2626]' : 'bg-gray-700' }}" style="width: {{ min(100, $r['budget_pct']) }}%"></div>
                                </div>
                                <span class="text-xs text-gray-700"><b class="text-sm text-gray-900">{{ $r['budget_pct'] }}%</b> · {{ Money::format($r['used']) }} / {{ Money::format($r['budget']) }}</span>
                                @if ($r['overspend'])
                                    <span class="text-xs font-semibold text-[#B91C1C]">{{ __('overview.overspend') }}</span>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <p class="py-6 text-center text-sm text-gray-500">{{ __('overview.empty') }}</p>
            @endforelse
        </div>

        @if ($data['done']->isNotEmpty())
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-[10px] border border-gray-200 bg-gray-50 px-3.5 py-2">
                <span class="text-[13px] font-semibold text-gray-700">{{ __('overview.done') }}</span>
                @foreach ($data['done'] as $d)
                    <span class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('projects.show', $d['project']) }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold hover:underline">
                            <span aria-hidden="true" class="size-2.5 rounded-[3px]" style="background: {{ $d['project']->color }}"></span>{{ $d['project']->name }}
                        </a>
                        @if ($d['process'])
                            <span class="text-[13px] text-gray-600">
                                · {{ __('overview.done_detail', ['code' => $d['process']->code]) }}@if ($d['accepted_at']), {{ __('overview.done_accepted', ['date' => $d['accepted_at']->timezone($tz)->localDate()]) }}@endif
                            </span>
                        @endif
                    </span>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Rủi ro cần chú ý --}}
    <section aria-label="{{ __('overview.risks') }}" x-data="{ all: false }" class="flex flex-col gap-3.5 rounded-[14px] border border-gray-200 bg-white px-[22px] py-5">
        <div class="flex flex-col gap-1">
            <h2 class="text-lg font-bold">{{ __('overview.risks') }}</h2>
            <p class="text-[13px] text-gray-600">{{ __('overview.risks_hint') }}</p>
        </div>
        @forelse ($data['risks'] as $i => $risk)
            <article wire:key="rr-{{ $i }}" @if ($i >= $riskLimit) x-show="all" x-cloak @endif
                     class="flex flex-wrap items-center justify-between gap-2.5 rounded-[12px] border p-4 {{ $levels[$risk['level']]['card'] }}">
                <div class="flex min-w-0 flex-[1_1_360px] flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-[3px] text-xs font-bold {{ $levels[$risk['level']]['chip'] }}">{{ __('overview.level.'.$risk['level']) }}</span>
                        <span class="text-[13px] font-semibold text-gray-700">{{ $risk['project']->name }}</span>
                    </div>
                    <h3 class="text-[15px] leading-[1.45] font-semibold">{{ $risk['text'] }}</h3>
                </div>
                <a href="{{ route('projects.show', $risk['project']) }}" wire:navigate
                   class="inline-flex min-h-11 items-center rounded-[8px] bg-white px-3.5 text-[13px] font-semibold text-[#1D4ED8] shadow-[inset_0_0_0_1px_#D1D5DB] hover:bg-gray-50">{{ __('overview.open_history') }}</a>
            </article>
        @empty
            <p class="text-sm text-gray-500">{{ __('overview.no_risks') }}</p>
        @endforelse
        @if ($data['risks']->count() > $riskLimit)
            <button type="button" x-show="! all" @click="all = true"
                    class="min-h-11 cursor-pointer self-start rounded-[8px] border border-gray-300 bg-white px-3.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                {{ __('overview.show_all', ['count' => $data['risks']->count()]) }}
            </button>
        @endif
    </section>
</div>
