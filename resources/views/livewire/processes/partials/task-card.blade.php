{{--
    Thẻ việc trên Bảng phân công việc. Nhận: $task, $due (Board::dueInfo), và từ trang cha: $tone, $priorityBadge, $dueTone.
    Việc trễ hạn có viền đỏ (trễ = qua hạn chót và đang Chưa làm, Đang làm, Lỗi sửa lại).
--}}
@php
    $t = $tone[$task->status->value];
    $late = $due['tone'] === 'late';
@endphp
<article wire:key="card-{{ $task->id }}" class="flex min-w-0 flex-col gap-2 rounded-[10px] border p-2.5 {{ $t['card'] }} {{ $late ? 'border-[#F87171] ring-1 ring-[#F87171]' : '' }}">
    <div class="flex flex-wrap items-center gap-1">
        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $t['badge'] }}">{{ $task->status->label() }}</span>
        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $priorityBadge[$task->priority->value] }}">{{ $task->priority->label() }}</span>
    </div>
    <h4 class="text-[13px] leading-snug font-semibold break-words {{ in_array($task->status->value, ['done', 'cancelled'], true) ? 'text-gray-600 line-through' : 'text-gray-900' }}">{{ $task->title }}</h4>
    @if ($task->requirement)
        <span class="truncate text-[11px] text-gray-600">{{ $task->requirement->label() }} · {{ $task->requirement->title }}</span>
    @endif
    @if ($task->carriedFrom?->process)
        <span class="text-[11px] text-gray-600">{{ __('board.carried_from', ['code' => $task->carriedFrom->process->code]) }}</span>
    @endif
    <div class="flex flex-col gap-1">
        <div class="flex items-center justify-between text-[11px] text-gray-600"><span>{{ __('board.progress') }}</span><b class="text-gray-900">{{ $task->progress_pct }}%</b></div>
        <div role="img" aria-label="{{ __('board.progress_aria', ['pct' => $task->progress_pct]) }}" class="h-1.5 overflow-hidden rounded-full {{ $t['track'] }}">
            <div class="h-full {{ $t['fill'] }}" style="width: {{ $task->progress_pct }}%"></div>
        </div>
    </div>
    <div class="flex items-center gap-1.5">
        <span aria-hidden="true" class="flex size-6 shrink-0 items-center justify-center rounded-full bg-white text-[10px] font-bold text-gray-700 ring-1 ring-gray-200">{{ $task->assignee?->initials() }}</span>
        <span class="min-w-0 truncate text-xs text-gray-700">{{ $task->assignee?->full_name }}</span>
    </div>
    <span class="text-[11px] {{ $dueTone[$due['tone']] }}">{{ __('board.due_date', ['date' => $task->due_date->format('d/m/Y')]) }} · {{ $due['text'] }}</span>
    @if ($task->needs_help)
        <span class="rounded-[6px] bg-[#FEE2E2] px-2 py-1 text-[11px] font-semibold text-[#991B1B]">{{ __('board.needs_help') }}</span>
    @endif
    @if ($canManage)
        <button type="button" wire:click="openEdit({{ $task->id }})" aria-label="{{ __('board.form.edit_aria', ['title' => $task->title]) }}"
                class="h-8 cursor-pointer rounded-[8px] border border-gray-300 bg-white text-xs font-semibold text-gray-800 hover:bg-gray-50">
            {{ __('board.form.edit') }}
        </button>
    @endif
</article>
