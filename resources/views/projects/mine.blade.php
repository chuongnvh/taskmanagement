{{--
    Dự án của tôi: trang đầu của Khách được mời vào nhiều dự án, hoặc chưa được mời vào dự án nào (F-AUTH-01).
--}}
<x-layouts::app :title="__('project.mine.title')">
    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('project.mine.title') }}</h1>
        @if ($projects->isNotEmpty())
            <p class="text-sm text-gray-600">{{ __('project.mine.subtitle') }}</p>
        @endif
    </header>

    @if ($projects->isEmpty())
        <section class="rounded-[14px] border border-gray-200 bg-white p-6">
            <p class="font-semibold">{{ __('project.mine.empty') }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ __('project.mine.empty_hint') }}</p>
        </section>
    @else
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,280px),1fr))] gap-4">
            @foreach ($projects as $project)
                <li>
                    <a href="{{ route('projects.show', $project) }}"
                       class="flex h-full flex-col gap-2 rounded-[14px] border border-gray-200 bg-white p-5 hover:border-primary">
                        <span class="flex items-center gap-2.5">
                            <span aria-hidden="true" class="size-2.5 shrink-0 rounded-[3px]" style="background: {{ $project->color }}"></span>
                            <span class="font-semibold">{{ $project->name }}</span>
                        </span>
                        @if ($project->client_name)
                            <span class="text-sm text-gray-600">{{ $project->client_name }}</span>
                        @endif
                        <span class="mt-auto text-xs font-semibold text-gray-500">{{ $project->status->label() }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts::app>
