{{--
    Khối "Hỏi & đáp (n)" của một công việc (F-QA-01), dùng ở Việc của tôi và Bảng phân công việc.
    Biến: $task (có process). Chỉ liệt kê; đặt câu hỏi, trả lời ở trang Hỏi & đáp của dự án.
--}}
@php
    $qaProcess = $task->process;
    $qaProject = $qaProcess->project;
    $qaItems = $task->questions()->with(['asker', 'recipient'])->orderByRaw("status = 'open' desc")->orderByDesc('id')->get();
    $qaTz = \App\Models\CompanySetting::timezone();
    $qaCanAsk = ! $qaProcess->isLocked() && auth()->user()->can('ask', [\App\Models\Question::class, $qaProcess]);
@endphp
<section class="flex flex-col gap-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-base font-bold">{{ __('qa.task_block', ['count' => $qaItems->count()]) }}</h3>
        @if ($qaCanAsk)
            <a href="{{ route('projects.qa', ['project' => $qaProject, 'v' => $qaProcess->code, 'viec' => $task->id, 'moi' => 1]) }}"
               class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">+ {{ __('qa.ask_about_task') }}</a>
        @endif
    </div>
    @forelse ($qaItems as $q)
        <a wire:key="tq-{{ $q->id }}" href="{{ route('projects.qa', ['project' => $qaProject, 'v' => $qaProcess->code, 'cau-hoi' => $q->id]) }}"
           class="flex flex-col gap-1 rounded-[10px] border border-gray-200 px-3 py-2 hover:border-gray-400">
            <span class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="rounded-full px-2 py-0.5 font-semibold {{ $q->status === \App\Enums\QuestionStatus::Open ? 'bg-[#FEF3C7] text-[#92400E]' : 'bg-[#DCFCE7] text-[#14532D]' }}">{{ $q->status->label() }}</span>
                @if ($q->urgent)
                    <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 font-semibold text-[#991B1B]">{{ __('qa.urgent') }}</span>
                @endif
            </span>
            <span class="text-sm font-semibold break-words">{{ $q->title }}</span>
            <span class="text-xs text-gray-600">{{ __('qa.asker_to', ['asker' => $q->askerName(), 'to' => $q->recipient?->full_name ?? '—', 'date' => $q->created_at->timezone($qaTz)->format('d/m/Y')]) }}</span>
        </a>
    @empty
        <p class="text-[13px] text-gray-600">{{ __('qa.task_empty') }}</p>
    @endforelse
</section>
