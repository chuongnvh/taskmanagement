{{--
    F-DOC-01 Tài liệu theo quá trình (component App\Livewire\Processes\Documents).
    Theo bản thiết kế "2b. Tài liệu theo giai đoạn": đầu trang + nút tải lên, chọn quá trình, lọc loại + tìm,
    danh sách bên trái, khung xem trước bên phải. Không làm nút "Sao chép liên kết" (không có trong đặc tả).
--}}
@use('App\Enums\DocumentKind')
@use('App\Models\CompanySetting')
@use('App\Models\Document')
@php
    $project = $this->project;
    $process = $this->process;
    $locked = $process->isLocked();
    $user = auth()->user();
    $canUpload = ! $locked && $user->can('upload', [Document::class, $process]);
    $documents = $this->documents;
    $counts = $this->kindCounts;
    $current = $this->current;
    $shown = $this->shown();
    $tz = CompanySetting::timezone();
    $fmt = fn ($d) => $d?->format('d/m/Y') ?? '—';
    $label = 'text-[13px] font-semibold text-gray-700';
    $input = 'h-10 w-full rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $button = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-[10px] px-4 text-sm font-bold';
    $chip = 'inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-semibold';
    $kindTone = [
        'requirement' => 'bg-[#DBEAFE] text-[#1E3A8A]',
        'design' => 'bg-[#EDE9FE] text-[#4C1D95]',
        'change' => 'bg-[#FFEDD5] text-[#9A3412]',
        'minutes' => 'bg-[#DCFCE7] text-[#14532D]',
        'other' => 'bg-gray-100 text-gray-700',
    ];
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
                <a href="{{ route('projects.show', ['project' => $project, 'v' => $process->code]) }}" class="hover:underline">{{ $project->name }}</a>
                <span aria-hidden="true">/</span>
                <span>{{ __('document.breadcrumb', ['code' => $process->code]) }}</span>
            </nav>
            <h1 class="text-[30px] font-bold tracking-[-0.02em] break-words">{{ __('document.heading', ['code' => $process->code, 'name' => $process->name]) }}</h1>
            <p class="text-sm text-gray-600">{{ __('document.subtitle', ['project' => $project->name, 'from' => $fmt($process->start_date), 'to' => $fmt($process->actual_end_date ?? $process->planned_end_date)]) }}</p>
        </div>
        @if ($canUpload)
            <button type="button" wire:click="openUpload" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]">↑ {{ __('document.upload') }}</button>
        @endif
    </header>

    {{-- Chuyển quá trình --}}
    @if ($this->processes->count() > 1)
        <nav aria-label="{{ __('document.process_switch') }}" class="flex flex-wrap items-center gap-2">
            <span class="text-[13px] text-gray-600">{{ __('document.process_switch') }}</span>
            @foreach ($this->processes as $p)
                <a href="{{ route('processes.documents', ['project' => $project, 'process' => $p->code]) }}" wire:navigate
                   @if ($p->id === $process->id) aria-current="page" @endif
                   class="{{ $chip }} {{ $p->id === $process->id ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50' }}">{{ $p->code }}</a>
            @endforeach
        </nav>
    @endif

    @if ($locked)
        <p class="rounded-[10px] border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">🔒 {{ __('document.locked', ['code' => $process->code]) }}</p>
    @endif
    @if ($notice)
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-semibold text-[#14532D]">{{ $notice }}</p>
    @endif

    {{-- Biểu mẫu tải lên --}}
    @if ($showUpload && $canUpload)
        <form wire:submit="saveUpload" class="flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            <h2 class="text-base font-bold">{{ __('document.upload') }}</h2>
            <div class="grid grid-cols-[minmax(0,3fr)_minmax(0,3fr)_minmax(0,2fr)] gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="tep" class="{{ $label }}">{{ __('document.file') }} <span class="text-[#B91C1C]">*</span></label>
                    <input id="tep" type="file" wire:model="file" class="text-sm file:mr-3 file:h-9 file:cursor-pointer file:rounded-[8px] file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-semibold"
                           @error('file') aria-invalid="true" aria-describedby="tep-loi" @enderror>
                    <span class="text-xs text-gray-600">{{ __('document.file_hint') }}</span>
                    <span wire:loading wire:target="file" class="text-xs font-semibold text-primary">{{ __('document.uploading') }}</span>
                    @error('file') <span id="tep-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="ten-tai-lieu" class="{{ $label }}">{{ __('document.name') }}</label>
                    <input id="ten-tai-lieu" type="text" wire:model="uName" maxlength="250" class="{{ $input }}">
                    <span class="text-xs text-gray-600">{{ __('document.name_hint') }}</span>
                    @error('uName') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="loai-tai-lieu" class="{{ $label }}">{{ __('document.kind_label') }}</label>
                    <select id="loai-tai-lieu" wire:model="uKind" class="{{ $input }}">
                        @foreach (DocumentKind::cases() as $k)
                            <option value="{{ $k->value }}">{{ $k->label() }}</option>
                        @endforeach
                    </select>
                    @error('uKind') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="closeUpload" class="{{ $button }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('document.cancel') }}</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="file,saveUpload" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8] disabled:opacity-60">{{ __('document.save_upload') }}</button>
            </div>
        </form>
    @endif

    {{-- Lọc theo loại + tìm --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div role="group" aria-label="{{ __('document.filter_kind') }}" class="flex flex-wrap gap-2">
            <button type="button" wire:click="filterKind('')" aria-pressed="{{ $kind === '' ? 'true' : 'false' }}"
                    class="{{ $chip }} {{ $kind === '' ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50' }}">{{ __('document.all') }} <span>{{ array_sum($counts) }}</span></button>
            @foreach (DocumentKind::cases() as $k)
                <button type="button" wire:click="filterKind('{{ $k->value }}')" aria-pressed="{{ $kind === $k->value ? 'true' : 'false' }}"
                        class="{{ $chip }} {{ $kind === $k->value ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50' }}">{{ $k->label() }} <span>{{ $counts[$k->value] ?? 0 }}</span></button>
            @endforeach
        </div>
        <div class="w-[320px] max-w-full">
            <label for="tim-tai-lieu" class="sr-only">{{ __('document.search') }}</label>
            <input id="tim-tai-lieu" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('document.search_placeholder') }}" class="{{ $input }}">
        </div>
    </div>

    <div class="grid grid-cols-[minmax(0,6fr)_minmax(0,5fr)] items-start gap-5">
        {{-- Danh sách (bản mới nhất của mỗi tài liệu) --}}
        <section aria-label="{{ __('document.list') }}" class="flex min-w-0 flex-col gap-2 rounded-[14px] border border-gray-200 bg-white p-3">
            @forelse ($documents as $doc)
                @php $active = $current && $current->rootId() === $doc->rootId(); @endphp
                <div wire:key="doc-{{ $doc->id }}" class="flex items-center gap-3 rounded-[12px] border p-3 {{ $active ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-200 hover:border-gray-400' }}">
                    <button type="button" wire:click="select({{ $doc->rootId() }})" aria-label="{{ __('document.select_aria', ['name' => $doc->name]) }}"
                            @if ($active) aria-current="true" @endif
                            class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 text-left">
                        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[8px] bg-gray-100 text-[11px] font-bold text-gray-700 uppercase">{{ $doc->extension ?: '?' }}</span>
                        <span class="flex min-w-0 flex-col gap-1">
                            <span class="truncate text-sm font-semibold text-gray-900">{{ $doc->name }}</span>
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-600">
                                <span class="rounded-full px-2 py-0.5 font-semibold {{ $kindTone[$doc->kind->value] }}">{{ $doc->kind->label() }}</span>
                                <span class="rounded-full bg-gray-900 px-2 py-0.5 font-semibold text-white">{{ __('document.version_badge', ['version' => $doc->version_no]) }}</span>
                                <span>{{ $doc->created_at->timezone($tz)->format('d/m/Y') }} · {{ $doc->uploader?->full_name }}</span>
                                @if ($doc->task)
                                    <span class="truncate">· {{ __('document.attached_task', ['title' => $doc->task->title]) }}</span>
                                @endif
                            </span>
                        </span>
                    </button>
                    <a href="{{ route('documents.download', $doc) }}" aria-label="{{ __('document.download') }}: {{ $doc->name }}"
                       class="flex size-10 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">↓</a>
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-gray-600">{{ array_sum($counts) === 0 ? __('document.empty') : __('document.no_match') }}</p>
            @endforelse
        </section>

        {{-- Khung xem trước + thông tin + phiên bản --}}
        <section aria-label="{{ __('document.preview') }}" class="flex min-w-0 flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            @if (! $current || ! $shown)
                <p class="py-10 text-center text-sm text-gray-600">{{ __('document.pick') }}</p>
            @else
                <div class="flex h-[420px] items-center justify-center overflow-hidden rounded-[10px] border border-gray-200 bg-gray-50">
                    @if ($shown->isPreviewable() && $shown->mime_type === 'application/pdf')
                        <iframe wire:key="pv-{{ $shown->id }}" src="{{ route('documents.preview', $shown) }}" title="{{ __('document.preview') }}: {{ $shown->name }}" class="h-full w-full"></iframe>
                    @elseif ($shown->isPreviewable())
                        <img wire:key="pv-{{ $shown->id }}" src="{{ route('documents.preview', $shown) }}" alt="{{ $shown->name }}" class="max-h-full max-w-full object-contain">
                    @else
                        <p class="px-6 text-center text-sm text-gray-600"><b class="block text-lg text-gray-800 uppercase">{{ $shown->extension ?: '?' }}</b>{{ __('document.preview_none') }}</p>
                    @endif
                </div>

                <div class="flex flex-col gap-1">
                    <h2 class="text-lg font-bold break-words">{{ $shown->name }}</h2>
                    @if ($shown->id !== $current->id)
                        <p class="text-[13px] font-semibold text-[#92400E]">{{ __('document.viewing_old', ['version' => $shown->version_no]) }}
                            <button type="button" wire:click="showVersion({{ $current->id }})" class="cursor-pointer text-[#1D4ED8] underline">{{ __('document.view_latest') }}</button></p>
                    @endif
                </div>

                <dl class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-x-4 gap-y-1.5 text-[13px]">
                    <dt class="text-gray-600">{{ __('document.meta_process') }}</dt><dd>{{ $process->code }} · {{ $process->name }}</dd>
                    <dt class="text-gray-600">{{ __('document.meta_kind') }}</dt><dd>{{ $shown->kind->label() }}</dd>
                    <dt class="text-gray-600">{{ __('document.meta_format') }}</dt><dd class="uppercase">{{ $shown->extension ?: '—' }}</dd>
                    <dt class="text-gray-600">{{ __('document.meta_size') }}</dt><dd>{{ $shown->humanSize() }}</dd>
                    <dt class="text-gray-600">{{ __('document.meta_date') }}</dt><dd>{{ $shown->created_at->timezone($tz)->format('d/m/Y H:i') }}</dd>
                    <dt class="text-gray-600">{{ __('document.meta_by') }}</dt><dd>{{ $shown->uploader?->full_name }}</dd>
                    @if ($shown->task)
                        <dt class="text-gray-600">{{ __('document.meta_task') }}</dt><dd class="break-words">{{ $shown->task->title }}</dd>
                    @endif
                </dl>

                <div class="flex flex-wrap gap-2">
                    @if ($shown->isPreviewable())
                        <a href="{{ route('documents.preview', $shown) }}" target="_blank" rel="noopener" class="{{ $button }} bg-gray-900 text-white hover:bg-gray-800">{{ __('document.open_full') }}</a>
                    @endif
                    <a href="{{ route('documents.download', $shown) }}" class="{{ $button }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('document.download') }}</a>
                    @if ($canUpload)
                        <button type="button" wire:click="openVersionUpload" class="{{ $button }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('document.new_version') }}</button>
                    @endif
                </div>

                @if ($showVersionUpload && $canUpload)
                    <form wire:submit="uploadVersion" class="flex flex-col gap-2 rounded-[10px] border border-gray-300 p-3">
                        <label for="tep-phien-ban" class="{{ $label }}">{{ __('document.new_version') }} <span class="text-[#B91C1C]">*</span></label>
                        <input id="tep-phien-ban" type="file" wire:model="versionFile" class="text-sm file:mr-3 file:h-9 file:cursor-pointer file:rounded-[8px] file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-semibold"
                               @error('versionFile') aria-invalid="true" aria-describedby="tep-phien-ban-loi" @enderror>
                        <span class="text-xs text-gray-600">{{ __('document.new_version_hint') }} {{ __('document.file_hint') }}</span>
                        <span wire:loading wire:target="versionFile" class="text-xs font-semibold text-primary">{{ __('document.uploading') }}</span>
                        @error('versionFile') <span id="tep-phien-ban-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="$set('showVersionUpload', false)" class="{{ $button }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('document.cancel') }}</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="versionFile,uploadVersion" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8] disabled:opacity-60">{{ __('document.save_upload') }}</button>
                        </div>
                    </form>
                @endif

                {{-- Các phiên bản --}}
                <div class="flex flex-col gap-2">
                    <h3 class="text-sm font-bold">{{ __('document.versions', ['count' => $this->versions->count()]) }}</h3>
                    <ul class="flex flex-col gap-1">
                        @foreach ($this->versions as $v)
                            <li wire:key="ver-{{ $v->id }}" class="flex items-center gap-2 text-[13px] {{ $v->id === $shown->id ? 'font-semibold' : '' }}">
                                <button type="button" wire:click="showVersion({{ $v->id }})" class="min-w-0 flex-1 cursor-pointer truncate text-left hover:underline">
                                    {{ __('document.version_row', ['version' => $v->version_no, 'date' => $v->created_at->timezone($tz)->format('d/m/Y H:i'), 'by' => $v->uploader?->full_name]) }}
                                    · {{ $v->original_name }}
                                    @if ($v->id === $current->id) <span class="text-[#15803D]">({{ __('document.latest') }})</span> @endif
                                </button>
                                <a href="{{ route('documents.download', $v) }}" class="shrink-0 font-semibold text-[#1D4ED8] hover:underline">{{ __('document.download') }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if (! $locked && $user->can('delete', $current))
                    <div class="flex justify-end border-t border-gray-100 pt-3">
                        <button type="button" wire:click="deleteDocument"
                                class="{{ $button }} border {{ $confirmDelete ? 'border-[#DC2626] bg-[#DC2626] text-white' : 'border-[#FCA5A5] bg-white text-[#B91C1C] hover:bg-[#FEF2F2]' }}">
                            {{ $confirmDelete ? __('document.delete_confirm') : __('document.delete') }}</button>
                    </div>
                @endif
            @endif
        </section>
    </div>
</div>
