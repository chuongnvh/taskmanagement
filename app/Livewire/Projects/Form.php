<?php

namespace App\Livewire\Projects;

use App\Actions\Projects\SaveProject;
use App\Enums\PermissionCode;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * F-PRJ-00 Tạo dự án và Thiết lập dự án (một màn hình cho cả hai, theo bản thiết kế). Chỉ Quản lý.
 * Thiết lập dự án là nơi DUY NHẤT sửa thành viên dự án. Quy tắc lưu: App\Actions\Projects\SaveProject.
 */
class Form extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public ?int $projectId = null;

    public string $name = '';

    public string $code = '';

    public string $color = '#3B82F6';

    public string $description = '';

    public string $clientName = '';

    public string $startDate = '';

    public string $targetDate = '';

    /** Ngân sách nhân sự (số nguyên, theo loại tiền của công ty); để trống = 0. */
    public string $budget = '';

    // Chỉ khi sửa
    public string $forecastDate = '';

    public string $statusNote = '';

    public string $status = 'active';

    /** id người trong công ty → 'member' | 'view' (chỉ người được tích). */
    public array $members = [];

    /** id các Khách đang trong dự án được giữ lại. */
    public array $keepGuests = [];

    /** Khách mời thêm: [['email' => …, 'name' => …]]. */
    public array $newGuests = [];

    public string $guestEmail = '';

    public string $guestName = '';

    /** Khi tạo: lưu xong thì chuyển thẳng sang Mở quá trình đầu tiên (F-PRJ-03). */
    public bool $openFirst = false;

    /** Vừa tạo xong: hiện khung "Đã tạo dự án". */
    public ?string $createdCode = null;

    public function boot(): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
    }

    public function mount(?Project $project = null): void
    {
        if ($project?->exists) {
            $this->projectId = $project->id;
            $this->fill([
                'name' => $project->name,
                'code' => $project->code,
                'color' => $project->color,
                'description' => (string) $project->description,
                'clientName' => (string) $project->client_name,
                'startDate' => $project->start_date->toDateString(),
                'targetDate' => $project->target_date->toDateString(),
                'budget' => $project->budget_amount > 0 ? (string) $project->budget_amount : '',
                'forecastDate' => (string) $project->forecast_date?->toDateString(),
                'statusNote' => (string) $project->status_note,
                'status' => $project->status->value,
            ]);

            foreach ($project->members()->with('role')->get() as $user) {
                if ($user->hasRole(RoleCode::Guest)) {
                    $this->keepGuests[] = $user->id;
                } else {
                    $this->members[$user->id] = $user->pivot->project_role->value;
                }
            }
        }
    }

    public function updatedCode(string $value): void
    {
        $this->code = mb_strtoupper(trim($value));
    }

    /** Tích hoặc bỏ tích một người; tích mặc định là "Nhân viên". */
    public function toggleMember(int $userId): void
    {
        if (isset($this->members[$userId])) {
            unset($this->members[$userId]);
        } else {
            $this->members[$userId] = ProjectRole::Member->value;
        }
    }

    public function setMemberRole(int $userId, string $role): void
    {
        if (isset($this->members[$userId]) && ProjectRole::tryFrom($role)) {
            $this->members[$userId] = $role;
        }
    }

    public function addGuest(): void
    {
        $this->guestEmail = mb_strtolower(trim($this->guestEmail));

        $this->validate([
            'guestEmail' => ['required', 'email', 'max:191'],
            'guestName' => ['required', 'string', 'max:100'],
        ], [], [
            'guestEmail' => __('project.form.guest_email'),
            'guestName' => __('project.form.guest_name'),
        ]);

        if (! collect($this->newGuests)->contains('email', $this->guestEmail)) {
            $this->newGuests[] = ['email' => $this->guestEmail, 'name' => trim($this->guestName)];
        }

        $this->reset('guestEmail', 'guestName');
    }

    public function removeNewGuest(int $index): void
    {
        unset($this->newGuests[$index]);
        $this->newGuests = array_values($this->newGuests);
    }

    public function removeGuest(int $userId): void
    {
        $this->keepGuests = array_values(array_diff($this->keepGuests, [$userId]));
    }

    public function save(SaveProject $saveProject): void
    {
        $project = $this->project;
        $this->code = mb_strtoupper(trim($this->code));
        $this->budget = preg_replace('/\D/', '', $this->budget) ?? '';

        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'regex:/^[A-Z0-9]{2,10}$/', Rule::unique('projects', 'code')->ignore($project?->id)],
            'color' => ['required', Rule::in(array_keys(config('gonviec.project_colors')))],
            'description' => ['nullable', 'string', 'max:2000'],
            'clientName' => ['nullable', 'string', 'max:150'],
            'startDate' => ['required', 'date'],
            'targetDate' => ['required', 'date', 'after_or_equal:startDate'],
            'budget' => ['nullable', 'integer', 'min:0', 'max:999999999999999'],
            'forecastDate' => ['nullable', 'date'],
            'statusNote' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
        ], [
            'code.regex' => __('project.form.errors.code_format'),
        ], [
            'name' => __('project.form.name'),
            'code' => __('project.form.code'),
            'startDate' => __('project.form.start_date'),
            'targetDate' => __('project.form.target_date'),
            'budget' => __('project.form.budget'),
            'forecastDate' => __('project.form.forecast_date'),
        ]);

        $attributes = [
            'name' => trim($data['name']),
            'code' => $data['code'],
            'color' => $data['color'],
            'description' => $data['description'] ?: null,
            'client_name' => $data['clientName'] ?: null,
            'start_date' => $data['startDate'],
            'target_date' => $data['targetDate'],
            'budget_amount' => (int) ($data['budget'] ?: 0),
        ];

        if ($project) {
            $attributes += [
                'forecast_date' => $data['forecastDate'] ?: null,
                'status_note' => $data['statusNote'] ?: null,
                'status' => $data['status'],
            ];
        }

        $saved = $saveProject->handle(auth()->user(), $project, $attributes, $this->members, $this->keepGuests, $this->newGuests);

        if ($project) {
            session()->flash('status', __('project.form.saved'));
            $this->redirectRoute('projects.settings', $saved, navigate: false);

            return;
        }

        if ($this->openFirst) {
            $this->redirectRoute('processes.create', $saved, navigate: false);

            return;
        }

        $this->createdCode = $saved->code;
    }

    #[Computed]
    public function project(): ?Project
    {
        return $this->projectId ? Project::find($this->projectId) : null;
    }

    /** Người chọn được làm thành viên: đang hoạt động, không phải Khách. */
    #[Computed]
    public function candidates(): Collection
    {
        return User::with('role')
            ->where('status', UserStatus::Active)
            ->whereRelation('role', 'code', '!=', RoleCode::Guest->value)
            ->orderBy('full_name')->get();
    }

    /** Khách đang có trong dự án (khi sửa). */
    #[Computed]
    public function guests(): Collection
    {
        return $this->project
            ? $this->project->members()->whereRelation('role', 'code', RoleCode::Guest->value)->orderBy('full_name')->get()
            : collect();
    }

    public function render()
    {
        $title = $this->projectId ? __('project.form.edit_title') : __('project.form.create_title');

        return view('livewire.projects.form', ['title' => $title])->title($title);
    }
}
