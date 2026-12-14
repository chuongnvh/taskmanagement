{{--
    F-QA-01 Hỏi & đáp dự án (component App\Livewire\Projects\Questions).
    Theo bản thiết kế "Hỏi & đáp dự án": đầu trang + nút đặt câu hỏi, biểu mẫu đặt câu hỏi, lọc,
    danh sách bên trái, chi tiết + chuỗi trả lời + khung trả lời bên phải.
    Không làm khung "Claude trích được câu hỏi" (không có trong đặc tả).
--}}
@use('App\Enums\AnswerKind')
@use('App\Enums\QuestionStatus')
@use('App\Models\CompanySetting')
@php
    $project = $this->project;
    $questions = $this->questions;
    $counts = $this->counts;
    $current = $this->current;
    $modes = $this->replyModes();
    $tz = CompanySetting::timezone();
    $date = fn ($d) => $d?->timezone($tz)->format('d/m/Y H:i') ?? '—';
    $label = 'text-[13px] font-semibold text-gray-700';
    $input = 'h-10 w-full rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $area = 'w-full rounded-[10px] border border-gray-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $button = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-[10px] px-4 text-sm font-bold';
    $chip = 'inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-semibold';
    $on = 'border-gray-900 bg-gray-900 text-white';
    $off = 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50';
    $statusTone = [
        'open' => 'bg-[#FEF3C7] text-[#92400E]',
        'answered' => 'bg-[#DCFCE7] text-[#14532D]',
    ];
    $kindTone = [
        'first' => 'bg-[#DBEAFE] text-[#1E3A8A]',
        'supplement' => 'bg-[#EDE9FE] text-[#4C1D95]',
        'replace' => 'bg-[#FFEDD5] text-[#9A3412]',
        'followup' => 'bg-gray-100 text-gray-700',
    ];
    $canAskAny = $this->askableProcesses->isNotEmpty();
@endphp

<div class="flex flex-col gap-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex min-w-0 flex-col gap-1.5">
            <nav aria-label="{{ __('history.breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                @can('overview.view')
                    <a href="{{ route('overview') }}" class="hover:underline">{{ __('nav.overview') }}</a>
                @else
                    <a href="{{ route('my-projects') }}" class="hover:underline">{{ __('project.mine.title') }}</a>
                @endcan
                <span aria-hidden="true">/</span>
                <a href="{{ route('projects.show', $project) }}" class="hover:underline">{{ $project->name }}</a>
                <span aria-hidden="true">/</span>
                <span>{{ __('qa.breadcrumb') }}</span>
            </nav>
            <h1 class="text-[30px] font-bold tracking-[-0.02em] break-words">{{ __('qa.title') }}</h1>
            <p class="text-sm text-gray-600">{{ __('qa.subtitle') }}</p>
        </div>
        @if ($canAskAny && ! $showAsk)
            <button type="button" wire:click="openAsk" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]">+ {{ __('qa.ask') }}</button>
        @endif
    </header>

    @if ($notice)
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-semibold text-[#14532D]">{{ $notice }}</p>
    @endif
    @if (! $canAskAny && $this->processes->isNotEmpty() && $this->processes->every(fn ($p) => $p->isLocked()))
        <p class="rounded-[10px] border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">🔒 {{ __('qa.no_open_process') }}</p>
    @endif

    {{-- Biểu mẫu đặt câu hỏi --}}
    @if ($showAsk && $canAskAny)
        <form wire:submit="ask" class="flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            <h2 class="text-base font-bold">{{ __('qa.ask') }}</h2>
            <div class="flex flex-col gap-1.5">
                <label for="cau-hoi-tieu-de" class="{{ $label }}">{{ __('qa.f_title') }} <span class="text-[#B91C1C]">*</span></label>
                <input id="cau-hoi-tieu-de" type="text" wire:model="aTitle" maxlength="255" placeholder="{{ __('qa.f_title_placeholder') }}" class="{{ $input }}"
                       @error('aTitle') aria-invalid="true" aria-describedby="cau-hoi-tieu-de-loi" @enderror>
                @error('aTitle') <span id="cau-hoi-tieu-de-loi" class="{{ $error }}">{{ $message }}</span> @enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="cau-hoi-noi-dung" class="{{ $label }}">{{ __('qa.f_body') }}</label>
                <textarea id="cau-hoi-noi-dung" wire:model="aBody" rows="3" maxlength="5000" placeholder="{{ __('qa.f_body_placeholder') }}" class="{{ $area }}"></textarea>
                @error('aBody') <span class="{{ $error }}">{{ $message }}</span> @enderror
            </div>
            <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)_minmax(0,3fr)_minmax(0,1fr)] items-start gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="cau-hoi-qua-trinh" class="{{ $label }}">{{ __('qa.f_process') }}</label>
                    <select id="cau-hoi-qua-trinh" wire:model.live="aProcessId" class="{{ $input }}">
                        @foreach ($this->askableProcesses as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('aProcessId') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="cau-hoi-viec" class="{{ $label }}">{{ __('qa.f_task') }}</label>
                    <select id="cau-hoi-viec" wire:model="aTaskId" class="{{ $input }}">
                        <option value="">{{ __('qa.f_no_task') }}</option>
                        @foreach ($this->askTasks as $t)
                            <option value="{{ $t->id }}">{{ $t->title }}</option>
                        @endforeach
                    </select>
                    @error('aTaskId') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    @php $askProcess = $this->askableProcesses->firstWhere('id', (int) $aProcessId); @endphp
                    <label for="cau-hoi-gui-cho" class="{{ $label }}">{{ __('qa.f_to') }} <span class="text-[#B91C1C]">*</span></label>
                    <select id="cau-hoi-gui-cho" wire:model="aAskedTo" class="{{ $input }}"
                            @error('aAskedTo') aria-invalid="true" aria-describedby="cau-hoi-gui-cho-loi" @enderror>
                        <option value="">—</option>
                        @foreach ($this->recipients as $r)
                            <option value="{{ $r->id }}">{{ $askProcess && $r->id === $askProcess->lead_id ? __('qa.f_lead', ['name' => $r->full_name, 'code' => $askProcess->code]) : $r->full_name }}</option>
                        @endforeach
                    </select>
                    @error('aAskedTo') <span id="cau-hoi-gui-cho-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <span class="{{ $label }}">{{ __('qa.urgent') }}</span>
                    <label class="inline-flex h-10 cursor-pointer items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="aUrgent" class="size-4 rounded border-gray-300 text-primary">
                        {{ __('qa.f_urgent') }}
                    </label>
                </div>
            </div>
            @if ($this->canAttach())
                <div class="flex flex-col gap-1.5">
                    <label for="cau-hoi-tep" class="{{ $label }}">{{ __('qa.f_files') }}</label>
                    <input id="cau-hoi-tep" type="file" multiple wire:model="aFiles" class="text-sm file:mr-3 file:h-9 file:cursor-pointer file:rounded-[8px] file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-semibold">
                    <span class="text-xs text-gray-600">{{ __('qa.f_files_hint') }} {{ __('document.file_hint') }}</span>
                    <span wire:loading wire:target="aFiles" class="text-xs font-semibold text-primary">{{ __('document.uploading') }}</span>
                    @if ($aFiles)
                        <ul class="flex flex-col gap-1">
                            @foreach ($aFiles as $i => $f)
                                <li wire:key="af-{{ $i }}" class="flex items-center gap-2 text-[13px]">
                                    <span class="min-w-0 flex-1 truncate">{{ $f->getClientOriginalName() }}</span>
                                    <button type="button" wire:click="removeAskFile({{ $i }})" class="cursor-pointer font-semibold text-[#B91C1C] hover:underline">{{ __('qa.cancel') }}</button>
                                </li>
                                @error('aFiles.'.$i) <li class="{{ $error }}">{{ $message }}</li> @enderror
                            @endforeach
                        </ul>
                    @endif
                    @error('aFiles') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
            @endif
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="closeAsk" class="{{ $button }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('qa.cancel') }}</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="aFiles,ask" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8] disabled:opacity-60">{{ __('qa.send_question') }}</button>
            </div>
        </form>
    @endif

    {{-- Lọc --}}
    <div class="flex flex-col gap-3">
        @if ($this->processes->count() > 1)
            <div role="group" aria-label="{{ __('qa.filter_process') }}" class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="filterProcess('')" aria-pressed="{{ $processCode === '' ? 'true' : 'false' }}" class="{{ $chip }} {{ $processCode === '' ? $on : $off }}">{{ __('qa.all_processes') }}</button>
                @foreach ($this->processes as $p)
                    <button type="button" wire:click="filterProcess(@js($p->code))" aria-pressed="{{ $processCode === $p->code ? 'true' : 'false' }}"
                            class="{{ $chip }} {{ $processCode === $p->code ? $on : $off }}">{{ $p->code }}</button>
                @endforeach
            </div>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div role="group" aria-label="{{ __('qa.filter_status') }}" class="flex flex-wrap gap-2">
                @foreach (['' => __('qa.all'), 'open' => __('qa.status.open'), 'answered' => __('qa.status.answered'), 'mine' => __('qa.asked_to_me')] as $value => $text)
                    <button type="button" wire:click="filterStatus('{{ $value }}')" aria-pressed="{{ $status === $value ? 'true' : 'false' }}"
                            class="{{ $chip }} {{ $status === $value ? $on : $off }}">{{ $text }} <span>{{ $counts[$value] }}</span></button>
                @endforeach
            </div>
            <div class="w-[320px] max-w-full">
                <label for="tim-cau-hoi" class="sr-only">{{ __('qa.search') }}</label>
                <input id="tim-cau-hoi" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('qa.search_placeholder') }}" class="{{ $input }}">
            </div>
        </div>
    </div>

    <div class="grid grid-cols-[minmax(0,5fr)_minmax(0,6fr)] items-start gap-5">
        {{-- Danh sách câu hỏi --}}
        <section aria-label="{{ __('qa.list') }}" class="flex min-w-0 flex-col gap-2 rounded-[14px] border border-gray-200 bg-white p-3">
            @forelse ($questions as $q)
                @php $active = $current && $current->id === $q->id; @endphp
                <button type="button" wire:key="q-{{ $q->id }}" wire:click="select({{ $q->id }})" aria-label="{{ __('qa.select_aria', ['title' => $q->title]) }}"
                        @if ($active) aria-current="true" @endif
                        class="flex w-full min-w-0 cursor-pointer flex-col gap-1.5 rounded-[12px] border p-3 text-left {{ $active ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-200 hover:border-gray-400' }}">
                    <span class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="rounded-full bg-gray-900 px-2 py-0.5 font-semibold text-white">{{ $q->process->code }}</span>
                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $statusTone[$q->status->value] }}">{{ $q->status->label() }}</span>
                        @if ($q->urgent)
                            <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 font-semibold text-[#991B1B]">{{ __('qa.urgent') }}</span>
                        @endif
                        @if ($q->replies_count)
                            <span class="text-gray-600">{{ __('qa.answers_count', ['count' => $q->replies_count]) }}</span>
                        @endif
                    </span>
                    <span class="text-sm font-semibold break-words text-gray-900">{{ $q->title }}</span>
                    <span class="text-xs text-gray-600">{{ __('qa.asker_to', ['asker' => $q->askerName(), 'to' => $q->recipient?->full_name ?? '—', 'date' => $q->created_at->timezone($tz)->format('d/m/Y')]) }}</span>
                    @if ($q->task)
                        <span class="truncate text-xs text-gray-600">{{ __('qa.about_task', ['title' => $q->task->title]) }}</span>
                    @endif
                </button>
            @empty
                <p class="px-4 py-10 text-center text-sm text-gray-600">{{ $counts[''] === 0 && $search === '' ? __('qa.empty') : __('qa.no_match') }}</p>
            @endforelse
        </section>

        {{-- Chi tiết --}}
        <section aria-label="{{ __('qa.thread') }}" class="flex min-w-0 flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            @if (! $current)
                <p class="py-10 text-center text-sm text-gray-600">{{ __('qa.pick') }}</p>
            @else
                @php $locked = $current->process->isLocked(); @endphp
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="rounded-full bg-gray-900 px-2 py-0.5 font-semibold text-white">{{ __('qa.process_chip', ['code' => $current->process->code]) }}</span>
                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $statusTone[$current->status->value] }}">{{ $current->status->label() }}</span>
                        @if ($current->urgent)
                            <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 font-semibold text-[#991B1B]">{{ __('qa.urgent') }}</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-bold break-words">{{ $current->title }}</h2>
                    <p class="text-[13px] text-gray-600">{{ __('qa.asked_line', ['asker' => $current->askerName(), 'to' => $current->recipient?->full_name ?? '—', 'date' => $date($current->created_at)]) }}</p>
                    @if ($current->task)
                        <p class="text-[13px] text-gray-600">{{ __('qa.about_task', ['title' => $current->task->title]) }}</p>
                    @endif
                    @if ($current->body)
                        <p class="text-sm whitespace-pre-line break-words text-gray-800">{{ $current->body }}</p>
                    @endif
                </div>

                @if ($this->attachments->isNotEmpty())
                    <div class="flex flex-col gap-1.5">
                        <h3 class="text-[13px] font-bold">{{ __('qa.attachments') }}</h3>
                        <ul class="flex flex-col gap-1">
                            @foreach ($this->attachments as $doc)
                                <li wire:key="qd-{{ $doc->id }}" class="flex items-center gap-2 text-[13px]">
                                    <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-bold text-gray-700 uppercase">{{ $doc->extension ?: '?' }}</span>
                                    <span class="min-w-0 flex-1 truncate">{{ $doc->name }}</span>
                                    <a href="{{ route('documents.download', $doc) }}" class="shrink-0 font-semibold text-[#1D4ED8] hover:underline">{{ __('document.download') }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($locked)
                    <p class="rounded-[10px] border border-gray-200 bg-gray-50 px-3 py-2 text-[13px] text-gray-700">🔒 {{ __('qa.locked', ['code' => $current->process->code]) }}</p>
                @endif

                {{-- Chuỗi trả lời (chỉ thêm, không sửa) --}}
                <div class="flex flex-col gap-2">
                    <h3 class="text-xs font-bold tracking-wide text-gray-600 uppercase">{{ __('qa.thread') }}</h3>
                    @forelse ($current->answers as $a)
                        @php $old = $a->isSuperseded(); @endphp
                        <article wire:key="a-{{ $a->id }}" class="flex flex-col gap-1.5 rounded-[12px] border p-3 {{ $a->kind === AnswerKind::Followup ? 'border-dashed border-gray-300 bg-gray-50' : 'border-gray-200' }} {{ $old ? 'opacity-60' : '' }}">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="rounded-full px-2 py-0.5 font-semibold {{ $kindTone[$a->kind->value] }}">{{ $a->kind->label() }}</span>
                                @if ($old)
                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 font-semibold text-gray-700">{{ __('qa.superseded') }}</span>
                                @endif
                                <span class="text-gray-600">{{ __('qa.answer_meta', ['author' => $a->author?->full_name, 'code' => $a->process->code, 'date' => $date($a->created_at)]) }}</span>
                            </div>
                            <p class="text-sm whitespace-pre-line break-words {{ $old ? 'line-through decoration-gray-400' : 'text-gray-900' }}">{{ $a->body }}</p>
                        </article>
                    @empty
                        <p class="text-[13px] text-gray-600">{{ __('qa.no_answer', ['name' => $current->recipient?->full_name ?? '—']) }}</p>
                    @endforelse
                </div>

                {{-- Khung trả lời --}}
                @if ($modes)
                    <form wire:submit="sendReply" class="flex flex-col gap-3 border-t border-gray-100 pt-4">
                        @if (count($modes) > 1)
                            <fieldset class="flex flex-col gap-1.5">
                                <legend class="{{ $label }} mb-1.5">{{ __('qa.mode') }}</legend>
                                @foreach ($modes as $m)
                                    <label class="flex cursor-pointer items-start gap-2 text-sm">
                                        <input type="radio" wire:model.live="replyMode" value="{{ $m }}" class="mt-0.5 size-4 border-gray-300 text-primary">
                                        <span><b>{{ __('qa.mode_'.$m) }}</b> <span class="text-gray-600">— {{ __('qa.mode_'.$m.'_desc') }}</span></span>
                                    </label>
                                @endforeach
                            </fieldset>
                        @endif
                        <label for="tra-loi" class="{{ $label }}">{{ $replyMode === 'followup' ? __('qa.compose_followup') : __('qa.compose') }}</label>
                        <textarea id="tra-loi" wire:model="reply" rows="3" maxlength="5000"
                                  placeholder="{{ $replyMode === 'followup' ? __('qa.followup_placeholder') : __('qa.reply_placeholder') }}" class="{{ $area }}"
                                  @error('reply') aria-invalid="true" aria-describedby="tra-loi-loi" @enderror></textarea>
                        @error('reply') <span id="tra-loi-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        <div class="flex justify-end">
                            <button type="submit" wire:loading.attr="disabled" wire:target="sendReply" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8] disabled:opacity-60">{{ __('qa.send_reply') }}</button>
                        </div>
                    </form>
                @else
                    <p class="border-t border-gray-100 pt-4 text-[13px] text-gray-600">{{ __('qa.no_permission_reply') }}</p>
                @endif
            @endif
        </section>
    </div>
</div>
