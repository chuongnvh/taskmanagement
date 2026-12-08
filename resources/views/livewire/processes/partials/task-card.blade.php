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
        @php
            $status = $task->status->value;
            $small = 'min-h-8 cursor-pointer rounded-[8px] border px-2 text-xs font-semibold';
        @endphp
        @if ($actionTaskId === $task->id)
            {{-- Ô nhập lý do: Trả lại / Hủy / Mở lại --}}
            <form wire:submit="submitAction" class="flex flex-col gap-1.5 rounded-[8px] border border-gray-300 bg-white p-2">
                <label for="ly-do-{{ $task->id }}" class="text-xs font-semibold text-gray-700">{{ __('board.status.reason_'.$actionType) }} <span class="text-[#B91C1C]">*</span></label>
                <textarea id="ly-do-{{ $task->id }}" rows="2" wire:model="actionReason" placeholder="{{ __('board.status.reason_placeholder_'.$actionType) }}"
                          @error('actionReason') aria-invalid="true" aria-describedby="ly-do-{{ $task->id }}-loi" @enderror
                          class="w-full rounded-[6px] border border-gray-300 px-2 py-1.5 text-xs focus:border-primary focus:outline-none @error('actionReason') border-[#DC2626] @enderror"></textarea>
                @error('actionReason') <span id="ly-do-{{ $task->id }}-loi" class="text-xs font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                <div class="flex flex-wrap gap-1.5">
                    <button type="submit" class="{{ $small }} border-gray-900 bg-gray-900 text-white">{{ __('board.status.submit_'.$actionType) }}</button>
                    <button type="button" wire:click="cancelAction" class="{{ $small }} border-gray-300 bg-white text-gray-800">{{ __('process.open.cancel') }}</button>
                </div>
            </form>
        @else
            <div class="flex flex-wrap gap-1.5">
                @if ($status === 'review')
                    <button type="button" wire:click="confirmTask({{ $task->id }})" class="{{ $small }} border-[#15803D] bg-[#15803D] text-white hover:bg-[#166534]"
                            aria-label="{{ __('board.status.confirm_aria', ['title' => $task->title]) }}">{{ __('board.status.confirm') }}</button>
                    <button type="button" wire:click="startAction({{ $task->id }}, 'return')" class="{{ $small }} border-[#FDBA74] bg-white text-[#9A3412] hover:bg-[#FFF7ED]"
                            aria-label="{{ __('board.status.return_aria', ['title' => $task->title]) }}">{{ __('board.status.return') }}</button>
                @endif
                @if (in_array($status, ['done', 'cancelled'], true))
                    <button type="button" wire:click="startAction({{ $task->id }}, 'reopen')" class="{{ $small }} border-gray-300 bg-white text-gray-800 hover:bg-gray-50"
                            aria-label="{{ __('board.status.reopen_aria', ['title' => $task->title]) }}">{{ __('board.status.reopen') }}</button>
                @else
                    <button type="button" wire:click="startAction({{ $task->id }}, 'cancel')" class="{{ $small }} border-gray-300 bg-white text-gray-600 hover:bg-gray-50"
                            aria-label="{{ __('board.status.cancel_aria', ['title' => $task->title]) }}">{{ __('board.status.cancel') }}</button>
                @endif
                @if ($status !== 'cancelled')
                    <button type="button" wire:click="openEdit({{ $task->id }})" aria-label="{{ __('board.form.edit_aria', ['title' => $task->title]) }}"
                            class="{{ $small }} border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('board.form.edit') }}</button>
                @endif
            </div>
        @endif
    @endif
</article>
