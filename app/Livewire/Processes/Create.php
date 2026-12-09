<?php

namespace App\Livewire\Processes;

use App\Actions\Documents\UploadDocument;
use App\Actions\Processes\OpenProcess;
use App\Enums\ChangeLevel;
use App\Enums\DocumentKind;
use App\Enums\ProcessSource;
use App\Enums\ProcessType;
use App\Enums\RequirementKind;
use App\Enums\TaskPriority;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\User;
use App\Support\ProcessCode;
use App\Support\UploadGuard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * F-PRJ-03 Mở quá trình mới (chỉ Quản lý). Biểu mẫu nhiều phần theo bản thiết kế:
 * 1. Thông tin chung · 2. Lý do và nguồn · 3. Thời gian và trưởng nhóm · 4. Yêu cầu và giao việc
 * · 5. Chuyển việc chưa xong từ quá trình trước · 6. Tài liệu đầu vào (không bắt buộc, F-DOC-01). Không có lưu nháp: bấm "Mở quá trình" là bắt đầu ngay.
 * Quy tắc lưu: App\Actions\Processes\OpenProcess.
 */
class Create extends Component
{
    use AuthorizesRequests, WithFileUploads;

    #[Locked]
    public int $projectId;

    public string $code = '';

    /** Quản lý đã tự sửa mã thì không ghi đè bằng mã gợi ý nữa. */
    public bool $codeTouched = false;

    public string $name = '';

    public string $type = 'build';

    public string $typeOther = '';

    public string $changeLevel = 'minor';

    public string $changeLevelOther = '';

    public string $source = 'customer';

    public string $sourceOther = '';

    public string $reason = '';

    public string $startDate = '';

    public string $endDate = '';

    public string $leadId = '';

    /** Lý do mở khi quá trình trước chưa đóng (ghi vào nhật ký process.open). */
    public string $parallelReason = '';

    /** [['kind' => 'add', 'title' => '', 'note' => '', 'tasks' => [['title', 'assignee', 'due', 'priority']]]] */
    public array $requirements = [];

    /** id việc chưa xong ở quá trình trước → ['on' => bool, 'due' => 'Y-m-d']. */
    public array $carry = [];

    /** Tài liệu đầu vào: các tệp đã chọn (tải tạm qua Livewire) và loại chung của chúng. */
    public array $inputFiles = [];

    public string $inputKind = 'requirement';

    public function boot(): void
    {
        if (isset($this->projectId)) {
            $this->authorize('create', [Process::class, Project::findOrFail($this->projectId)]);
        }
    }

    public function mount(Project $project): void
    {
        $this->authorize('create', [Process::class, $project]);
        $this->projectId = $project->id;

        $previous = $this->previous;
        $this->type = $previous ? ProcessType::Edit->value : ProcessType::Build->value;
        $this->code = $this->suggestedCode();
        $this->startDate = CarbonImmutable::now(CompanySetting::timezone())->toDateString();

        // Mặc định trưởng nhóm của quá trình liền trước, nếu người đó còn hợp lệ.
        if ($previous && $this->leadCandidates->contains('id', $previous->lead_id)) {
            $this->leadId = (string) $previous->lead_id;
        }

        if ($previous) {
            foreach (OpenProcess::unfinishedTasks($previous) as $task) {
                $this->carry[$task->id] = ['on' => false, 'due' => $task->due_date->toDateString()];
            }
        }
    }

    public function updatedChangeLevel(): void
    {
        if (! $this->codeTouched) {
            $this->code = $this->suggestedCode();
        }
    }

    public function updatedCode(string $value): void
    {
        $this->code = trim($value);
        $this->codeTouched = true;
    }

    public function addRequirement(): void
    {
        $this->requirements[] = ['kind' => RequirementKind::Add->value, 'title' => '', 'note' => '', 'tasks' => []];
    }

    public function removeRequirement(int $i): void
    {
        unset($this->requirements[$i]);
        $this->requirements = array_values($this->requirements);
        $this->resetValidation();
    }

    public function addTask(int $i): void
    {
        if (! isset($this->requirements[$i])) {
            return;
        }

        $this->requirements[$i]['tasks'][] = [
            'title' => '', 'assignee' => '', 'due' => $this->endDate, 'priority' => TaskPriority::Normal->value,
        ];
    }

    public function removeTask(int $i, int $j): void
    {
        unset($this->requirements[$i]['tasks'][$j]);
        $this->requirements[$i]['tasks'] = array_values($this->requirements[$i]['tasks'] ?? []);
        $this->resetValidation();
    }

    public function toggleCarryAll(bool $on): void
    {
        foreach (array_keys($this->carry) as $id) {
            $this->carry[$id]['on'] = $on;
        }
    }

    public function save(OpenProcess $openProcess): void
    {
        $project = $this->project;
        $this->code = trim($this->code);
        $previous = $this->previous;
        $assignable = $this->assignees->pluck('id')->map(fn ($id) => (string) $id)->all();

        $rules = [
            'code' => ['required', 'regex:'.ProcessCode::PATTERN, Rule::notIn(ProcessCode::RESERVED),
                Rule::unique('processes', 'code')->where('project_id', $project->id)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(ProcessType::class)],
            'typeOther' => ['nullable', 'required_if:type,other', 'string', 'max:100'],
            'changeLevel' => ['required', Rule::enum(ChangeLevel::class)],
            'changeLevelOther' => ['nullable', 'required_if:changeLevel,other', 'string', 'max:100'],
            'source' => ['required', Rule::enum(ProcessSource::class)],
            'sourceOther' => ['nullable', 'required_if:source,other', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after_or_equal:startDate'],
            'leadId' => ['required', Rule::in($this->leadCandidates->pluck('id')->map(fn ($id) => (string) $id)->all())],
            'parallelReason' => [$previous && ! $previous->isLocked() ? 'required' : 'nullable', 'string', 'max:1000'],
            'requirements' => ['array', 'max:50'],
            'requirements.*.kind' => ['required', Rule::enum(RequirementKind::class)],
            'requirements.*.title' => ['required', 'string', 'max:255'],
            'requirements.*.note' => ['nullable', 'string', 'max:2000'],
            'requirements.*.tasks' => ['array', 'max:100'],
            'requirements.*.tasks.*.title' => ['required', 'string', 'max:255'],
            'requirements.*.tasks.*.assignee' => ['required', Rule::in($assignable)],
            'requirements.*.tasks.*.due' => ['required', 'date', 'after_or_equal:startDate'],
            'requirements.*.tasks.*.priority' => ['required', Rule::enum(TaskPriority::class)],
            'carry' => ['array'],
            'carry.*.due' => ['exclude_unless:carry.*.on,true', 'required', 'date', 'after_or_equal:startDate'],
        ];

        $this->validate($rules, [
            'code.regex' => __('process.open.errors.code_format'),
            'code.not_in' => __('process.open.errors.code_format'),
            'code.unique' => __('process.open.errors.code_taken'),
            'leadId.required' => __('process.open.errors.lead_required'),
            'leadId.in' => __('process.open.errors.lead_invalid'),
            'parallelReason.required' => __('process.open.errors.parallel_reason'),
            'requirements.*.tasks.*.assignee.in' => __('process.open.errors.assignee_invalid'),
        ], [
            'code' => __('process.open.code'),
            'name' => __('process.open.name'),
            'typeOther' => __('process.open.type'),
            'changeLevelOther' => __('process.open.change_level'),
            'sourceOther' => __('process.open.source'),
            'startDate' => __('process.open.start_date'),
            'endDate' => __('process.open.end_date'),
            'requirements.*.title' => __('process.open.requirement_title'),
            'requirements.*.tasks.*.title' => __('process.open.task_title'),
            'requirements.*.tasks.*.assignee' => __('process.open.task_assignee'),
            'requirements.*.tasks.*.due' => __('process.open.task_due'),
            'carry.*.due' => __('process.open.task_due'),
        ]);

        // 6. Tài liệu đầu vào: kiểm tra mọi tệp TRƯỚC khi mở quá trình, để tệp bị chặn không làm mở dở.
        $this->validate([
            'inputFiles' => ['array', 'max:20'],
            'inputFiles.*' => ['file', 'max:'.config('gonviec.upload_max_kb')],
            'inputKind' => ['required', Rule::enum(DocumentKind::class)],
        ], [], ['inputFiles.*' => __('document.file')]);
        foreach ($this->inputFiles as $i => $file) {
            try {
                UploadGuard::check($file, 'inputFiles.'.$i);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages([
                    'inputFiles.'.$i => $file->getClientOriginalName().': '.collect($e->errors())->flatten()->first(),
                ]);
            }
        }

        $process = DB::transaction(fn () => $this->openWithDocuments($openProcess, $project));

        session()->flash('status', __('process.open.done', ['code' => $process->code]));
        $this->redirect(route('projects.show', ['project' => $project, 'v' => $process->code]), navigate: false);
    }

    public function removeInputFile(int $index): void
    {
        unset($this->inputFiles[$index]);
        $this->inputFiles = array_values($this->inputFiles);
        $this->resetErrorBag('inputFiles*');
    }

    /** Mở quá trình rồi lưu tài liệu đầu vào, trong cùng một giao dịch. */
    private function openWithDocuments(OpenProcess $openProcess, Project $project): Process
    {
        $process = $openProcess->handle(auth()->user(), $project, [
            'code' => $this->code,
            'name' => trim($this->name),
            'type' => $this->type,
            'type_other' => $this->type === 'other' ? trim($this->typeOther) : null,
            'change_level' => $this->changeLevel,
            'change_level_other' => $this->changeLevel === 'other' ? trim($this->changeLevelOther) : null,
            'source' => $this->source,
            'source_other' => $this->source === 'other' ? trim($this->sourceOther) : null,
            'reason' => trim($this->reason),
            'lead_id' => (int) $this->leadId,
            'start_date' => $this->startDate,
            'planned_end_date' => $this->endDate,
            'parallel_reason' => $this->parallelReason,
            'requirements' => array_map(fn ($r) => [
                'kind' => $r['kind'],
                'title' => trim($r['title']),
                'note' => trim($r['note'] ?? ''),
                'tasks' => array_map(fn ($t) => [
                    'title' => trim($t['title']),
                    'assignee_id' => (int) $t['assignee'],
                    'due_date' => $t['due'],
                    'priority' => $t['priority'],
                ], $r['tasks'] ?? []),
            ], $this->requirements),
            'carry' => collect($this->carry)->filter(fn ($row) => ! empty($row['on']))->map(fn ($row) => $row['due'])->all(),
        ]);

        foreach ($this->inputFiles as $i => $file) {
            app(UploadDocument::class)->upload(auth()->user(), $process, $file, ['kind' => $this->inputKind], 'inputFiles.'.$i);
        }

        return $process;
    }

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    /** Quá trình liền trước = quá trình mới nhất của dự án. */
    #[Computed]
    public function previous(): ?Process
    {
        return $this->project->processes()->with('lead')->withCount('tasks')->first();
    }

    #[Computed]
    public function leadCandidates(): Collection
    {
        return OpenProcess::leadCandidates();
    }

    /** Người giao việc được: thành viên "Nhân viên" của dự án, cộng trưởng nhóm đang chọn (sẽ được thêm vào dự án). */
    #[Computed]
    public function assignees(): Collection
    {
        $ids = OpenProcess::assignableIds($this->project);

        if ($this->leadId !== '' && $this->leadCandidates->contains('id', (int) $this->leadId)) {
            $ids->push((int) $this->leadId);
        }

        return User::whereIn('id', $ids->unique())->orderBy('full_name')->get();
    }

    #[Computed]
    public function unfinished(): Collection
    {
        return $this->previous ? OpenProcess::unfinishedTasks($this->previous) : collect();
    }

    private function suggestedCode(): string
    {
        return ProcessCode::suggest(
            $this->previous?->code,
            ChangeLevel::tryFrom($this->changeLevel) ?? ChangeLevel::Minor,
            $this->project->processes()->pluck('code')->all(),
        );
    }

    public function render()
    {
        $title = __('process.open.title');

        return view('livewire.processes.create', ['title' => $title])->title($title);
    }
}
