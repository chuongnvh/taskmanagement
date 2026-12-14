<?php

namespace App\Livewire\Projects;

use App\Actions\Questions\AnswerQuestion;
use App\Actions\Questions\AskQuestion;
use App\Enums\QuestionStatus;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * F-QA-01 Hỏi & đáp của một dự án (theo bản thiết kế "Hỏi & đáp dự án"): đặt câu hỏi gắn với một quá trình
 * (có thể gắn một việc), lọc theo quá trình và trạng thái, xem chuỗi trả lời, trả lời / bổ sung / thay thế /
 * hỏi tiếp. Quyền: QuestionPolicy. Không làm khung "Claude trích câu hỏi" (không có trong đặc tả).
 */
class Questions extends Component
{
    use AuthorizesRequests, WithFileUploads;

    #[Locked]
    public int $projectId;

    /** Lọc theo mã quá trình; trống = mọi quá trình. */
    #[Url(as: 'v')]
    public string $processCode = '';

    /** Lọc trạng thái: '' | open | answered | mine (hỏi tôi). */
    #[Url(as: 'trang-thai')]
    public string $status = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'cau-hoi')]
    public ?int $selected = null;

    // ---- Biểu mẫu đặt câu hỏi ----
    #[Url(as: 'moi')]
    public bool $showAsk = false;

    /** Việc gắn sẵn khi mở từ một công việc (?viec=). */
    #[Url(as: 'viec')]
    public ?int $prefillTask = null;

    public string $aProcessId = '';

    public string $aTitle = '';

    public string $aBody = '';

    public string $aAskedTo = '';

    public string $aTaskId = '';

    public bool $aUrgent = false;

    public array $aFiles = [];

    // ---- Trả lời ----
    /** answer | replace | followup */
    public string $replyMode = 'answer';

    public string $reply = '';

    public string $notice = '';

    public function boot(): void
    {
        if (isset($this->projectId)) {
            $this->authorize('viewAny', [Question::class, Project::findOrFail($this->projectId)]);
        }
    }

    public function mount(Project $project): void
    {
        $this->authorize('viewAny', [Question::class, $project]);
        $this->projectId = $project->id;

        if ($this->processCode !== '' && ! $this->processes->contains('code', $this->processCode)) {
            $this->processCode = '';
        }
        if (! in_array($this->status, ['', 'open', 'answered', 'mine'], true)) {
            $this->status = '';
        }
        if ($this->selected !== null && $this->current === null) {
            $this->selected = null;
        }
        $this->resetReplyMode();

        if ($this->showAsk) {
            $this->openAsk();
        }
    }

    // ---- Lọc, chọn ----

    public function filterProcess(string $code): void
    {
        $this->processCode = $this->processes->contains('code', $code) ? $code : '';
    }

    public function filterStatus(string $status): void
    {
        $this->status = in_array($status, ['open', 'answered', 'mine'], true) ? $status : '';
    }

    public function select(int $questionId): void
    {
        $this->selected = $questionId;
        unset($this->current);
        if ($this->current === null) {
            $this->selected = null;
        }
        $this->reply = '';
        $this->notice = '';
        $this->resetErrorBag();
        $this->resetReplyMode();
    }

    // ---- Đặt câu hỏi ----

    public function openAsk(): void
    {
        $processes = $this->askableProcesses;
        if ($processes->isEmpty()) {
            $this->showAsk = false;

            return;
        }

        $task = $this->prefillTask ? Task::with('process')->find($this->prefillTask) : null;
        $process = $task && $processes->contains('id', $task->process_id) ? $task->process
            : ($processes->firstWhere('code', $this->processCode) ?? $processes->first());

        $this->reset('aTitle', 'aBody', 'aUrgent', 'aFiles');
        $this->aProcessId = (string) $process->id;
        $this->aTaskId = $task && $task->process_id === $process->id ? (string) $task->id : '';
        $this->aAskedTo = $this->defaultRecipient($process);
        $this->resetErrorBag();
        $this->showAsk = true;
    }

    public function closeAsk(): void
    {
        $this->reset('showAsk', 'prefillTask', 'aTitle', 'aBody', 'aUrgent', 'aFiles', 'aTaskId');
        $this->resetErrorBag();
    }

    public function updatedAProcessId(): void
    {
        $process = $this->askableProcesses->firstWhere('id', (int) $this->aProcessId);
        $this->aTaskId = '';
        if ($process) {
            $this->aAskedTo = $this->defaultRecipient($process);
        }
    }

    public function removeAskFile(int $index): void
    {
        unset($this->aFiles[$index]);
        $this->aFiles = array_values($this->aFiles);
    }

    public function ask(AskQuestion $action): void
    {
        $process = $this->askableProcesses->firstWhere('id', (int) $this->aProcessId);
        if (! $process) {
            $this->addError('aProcessId', __('qa.errors.process'));

            return;
        }

        $this->validate([
            'aTitle' => ['required', 'string', 'max:255'],
            'aBody' => ['nullable', 'string', 'max:5000'],
            'aAskedTo' => ['required'],
            'aFiles' => ['array', 'max:10'],
            'aFiles.*' => ['file', 'max:'.config('gonviec.upload_max_kb')],
        ], [], [
            'aTitle' => __('qa.f_title'), 'aBody' => __('qa.f_body'), 'aAskedTo' => __('qa.f_to'), 'aFiles.*' => __('document.file'),
        ]);

        try {
            $question = $action->handle(auth()->user(), $process, [
                'title' => $this->aTitle,
                'body' => $this->aBody,
                'asked_to' => (int) $this->aAskedTo,
                'urgent' => $this->aUrgent,
                'task_id' => $this->aTaskId !== '' ? (int) $this->aTaskId : null,
            ], $this->aFiles);
        } catch (ValidationException $e) {
            // Đưa lỗi về đúng ô của biểu mẫu này.
            foreach ($e->errors() as $key => $messages) {
                $field = match (true) {
                    $key === 'title' => 'aTitle',
                    $key === 'askedTo' => 'aAskedTo',
                    $key === 'taskId' => 'aTaskId',
                    str_starts_with($key, 'files') => 'aFiles'.substr($key, 5),
                    default => $key,
                };
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $this->closeAsk();
        $this->processCode = '';
        $this->status = '';
        $this->search = '';
        $this->select($question->id);
        $this->notice = __('qa.asked', ['title' => $question->title, 'name' => $question->recipient->full_name]);
    }

    private function defaultRecipient(Process $process): string
    {
        return $this->recipients->contains('id', $process->lead_id) ? (string) $process->lead_id : '';
    }

    // ---- Trả lời, thay thế, hỏi tiếp ----

    /** Các kiểu trả lời người đang đăng nhập dùng được cho câu hỏi đang chọn. */
    public function replyModes(): array
    {
        $question = $this->current;
        if (! $question) {
            return [];
        }
        $user = auth()->user();
        $modes = [];
        if ($user->can('answer', $question)) {
            $modes[] = 'answer';
        }
        if ($user->can('replace', $question) && $question->currentAnswers->isNotEmpty()) {
            $modes[] = 'replace';
        }
        if ($user->can('followup', $question) && ! $question->process->isLocked()) {
            $modes[] = 'followup';
        }

        return $modes;
    }

    private function resetReplyMode(): void
    {
        $modes = $this->replyModes();
        $question = $this->current;
        // Người hỏi xem câu hỏi đã có trả lời: mặc định là hỏi tiếp.
        $this->replyMode = in_array('followup', $modes, true) && ($question?->status === QuestionStatus::Answered || ! in_array('answer', $modes, true))
            ? 'followup'
            : ($modes[0] ?? 'answer');
    }

    public function sendReply(AnswerQuestion $action): void
    {
        $question = $this->current;
        abort_if($question === null, 404);
        abort_unless(in_array($this->replyMode, $this->replyModes(), true), 403);

        $this->validate(['reply' => ['required', 'string', 'max:5000']], [], ['reply' => __('qa.compose')]);

        match ($this->replyMode) {
            'replace' => $action->replace(auth()->user(), $question, $this->reply),
            'followup' => $action->followup(auth()->user(), $question, $this->reply),
            default => $action->answer(auth()->user(), $question, $this->reply),
        };

        $this->notice = $this->replyMode === 'followup' ? __('qa.followed_up') : __('qa.replied');
        $this->reply = '';
        unset($this->current, $this->questions, $this->counts);
        $this->resetReplyMode();
    }

    // ---- Dữ liệu ----

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    /** Các quá trình của dự án, mới nhất trước. */
    #[Computed]
    public function processes(): Collection
    {
        return $this->project->processes()->with('lead')->get();
    }

    /** Quá trình đặt câu hỏi được: chưa đóng và người dùng có quyền hỏi. */
    #[Computed]
    public function askableProcesses(): Collection
    {
        return $this->processes->filter(fn (Process $p) => ! $p->isLocked() && Gate::allows('ask', [Question::class, $p]))->values();
    }

    #[Computed]
    public function recipients(): Collection
    {
        return AskQuestion::recipients($this->project);
    }

    /** Việc của quá trình đang chọn trong biểu mẫu đặt câu hỏi. */
    #[Computed]
    public function askTasks(): Collection
    {
        return $this->aProcessId === '' ? collect()
            : Task::where('process_id', (int) $this->aProcessId)->orderBy('due_date')->get(['id', 'title']);
    }

    public function canAttach(): bool
    {
        $process = $this->askableProcesses->firstWhere('id', (int) $this->aProcessId);

        return $process !== null && Gate::allows('upload', [Document::class, $process]);
    }

    private function baseQuery()
    {
        return Question::query()->whereIn('process_id', $this->processes->pluck('id'));
    }

    #[Computed]
    public function questions(): Collection
    {
        $q = trim($this->search);
        $process = $this->processes->firstWhere('code', $this->processCode);

        return $this->baseQuery()
            ->when($process, fn ($query) => $query->where('process_id', $process->id))
            ->when($this->status === 'open', fn ($query) => $query->where('status', QuestionStatus::Open->value))
            ->when($this->status === 'answered', fn ($query) => $query->where('status', QuestionStatus::Answered->value))
            ->when($this->status === 'mine', fn ($query) => $query->where('asked_to', auth()->id())->where('status', QuestionStatus::Open->value))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('title', 'like', '%'.$q.'%')->orWhere('body', 'like', '%'.$q.'%')))
            ->with(['asker', 'recipient', 'process', 'task'])
            ->withCount(['answers as replies_count' => fn ($a) => $a->where('kind', '!=', 'followup')])
            // Chờ trả lời và gấp lên trước, rồi mới nhất trước.
            ->orderByRaw("status = 'open' desc")
            ->orderByDesc('urgent')
            ->orderByDesc('id')
            ->get();
    }

    /** Số câu hỏi cho các nút lọc trạng thái (trong phạm vi quá trình đang lọc). */
    #[Computed]
    public function counts(): array
    {
        $process = $this->processes->firstWhere('code', $this->processCode);
        $rows = $this->baseQuery()->when($process, fn ($query) => $query->where('process_id', $process->id))
            ->get(['status', 'asked_to']);

        return [
            '' => $rows->count(),
            'open' => $rows->where('status', QuestionStatus::Open)->count(),
            'answered' => $rows->where('status', QuestionStatus::Answered)->count(),
            'mine' => $rows->where('status', QuestionStatus::Open)->where('asked_to', auth()->id())->count(),
        ];
    }

    #[Computed]
    public function current(): ?Question
    {
        if ($this->selected === null) {
            return null;
        }

        return $this->baseQuery()->whereKey($this->selected)
            ->with(['asker', 'recipient', 'process', 'task', 'answers.author', 'answers.process', 'currentAnswers'])
            ->first();
    }

    /** Tệp đính kèm câu hỏi đang chọn (bản mới nhất); người không xem được tài liệu (Khách) thì rỗng. */
    #[Computed]
    public function attachments(): Collection
    {
        $question = $this->current;
        if (! $question || ! Gate::allows('viewAny', [Document::class, $question->process])) {
            return collect();
        }

        return Document::where('question_id', $question->id)->latestVersions()->orderBy('id')->get();
    }

    public function render()
    {
        return view('livewire.projects.questions')
            ->title(__('qa.page_title', ['project' => $this->project->name]));
    }
}
