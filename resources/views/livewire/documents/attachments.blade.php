{{-- Khối tài liệu gắn với một công việc (App\Livewire\Documents\Attachments). Khách: không hiện gì. --}}
@use('App\Enums\DocumentKind')
@use('App\Models\CompanySetting')
@php
    $canView = $this->canView();
    $canUpload = $this->canUpload();
    $process = $this->process;
    $tz = CompanySetting::timezone();
    $small = 'inline-flex h-9 cursor-pointer items-center justify-center rounded-[8px] px-3 text-[13px] font-semibold';
@endphp
<section class="flex flex-col gap-2">
    @if ($canView)
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-bold">{{ __('document.button', ['count' => $this->documents->count()]) }}</h3>
            <a href="{{ route('processes.documents', ['project' => $process->project, 'process' => $process->code]) }}"
               class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('document.open_page', ['code' => $process->code]) }} →</a>
        </div>

        @if ($notice)
            <p role="status" class="rounded-[8px] border border-[#BBF7D0] bg-[#F0FDF4] px-3 py-2 text-[13px] font-semibold text-[#14532D]">{{ $notice }}</p>
        @endif

        @forelse ($this->documents as $doc)
            <div wire:key="att-{{ $doc->id }}" class="flex items-center gap-3 rounded-[10px] border border-gray-200 px-3 py-2">
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-[6px] bg-gray-100 text-[10px] font-bold text-gray-700 uppercase">{{ $doc->extension ?: '?' }}</span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="truncate text-sm font-semibold">{{ $doc->name }}</span>
                    <span class="truncate text-xs text-gray-600">{{ $doc->kind->label() }} · v{{ $doc->version_no }} · {{ $doc->created_at->timezone($tz)->format('d/m/Y') }} · {{ $doc->uploader?->full_name }}</span>
                </span>
                @if ($doc->isPreviewable())
                    <a href="{{ route('documents.preview', $doc) }}" target="_blank" rel="noopener" class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('document.preview') }}</a>
                @endif
                <a href="{{ route('documents.download', $doc) }}" class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('document.download') }}</a>
            </div>
        @empty
            <p class="text-[13px] text-gray-600">{{ __('document.attachments_empty') }}</p>
        @endforelse

        @if ($canUpload)
            <form wire:submit="saveUpload" class="flex flex-wrap items-start gap-2">
                <div class="flex min-w-0 flex-[1_1_240px] flex-col gap-1">
                    <label for="dinh-kem-{{ $taskId }}" class="sr-only">{{ __('document.file') }}</label>
                    <input id="dinh-kem-{{ $taskId }}" type="file" wire:model="file"
                           class="text-[13px] file:mr-2 file:h-9 file:cursor-pointer file:rounded-[8px] file:border file:border-gray-300 file:bg-white file:px-3 file:text-[13px] file:font-semibold"
                           @error('file') aria-invalid="true" aria-describedby="dinh-kem-{{ $taskId }}-loi" @enderror>
                    <span wire:loading wire:target="file" class="text-xs font-semibold text-primary">{{ __('document.uploading') }}</span>
                    @error('file') <span id="dinh-kem-{{ $taskId }}-loi" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                </div>
                <label for="loai-dinh-kem-{{ $taskId }}" class="sr-only">{{ __('document.kind_label') }}</label>
                <select id="loai-dinh-kem-{{ $taskId }}" wire:model="kind" class="h-9 rounded-[8px] border border-gray-300 bg-white px-2 text-[13px]">
                    @foreach (DocumentKind::cases() as $k)
                        <option value="{{ $k->value }}">{{ $k->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" wire:loading.attr="disabled" wire:target="file,saveUpload" class="{{ $small }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50 disabled:opacity-60">↑ {{ __('document.save_upload') }}</button>
            </form>
            <span class="text-xs text-gray-500">{{ __('document.file_hint') }}</span>
        @endif
    @endif
</section>
