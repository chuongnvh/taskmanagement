<?php

namespace App\Actions\Documents;

use App\Enums\DocumentKind;
use App\Exceptions\ProcessLockedException;
use App\Models\Document;
use App\Models\Process;
use App\Models\Task;
use App\Models\User;
use App\Support\UploadGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Tải lên tài liệu (F-DOC-01, database.md mục 6):
 * - upload(): tài liệu MỚI (version_no = 1). Tệp trùng tên vẫn là tài liệu riêng, không tự thành phiên bản mới.
 * - uploadVersion(): "Tải phiên bản mới" của một tài liệu: version_no tăng 1, chép quá trình, loại, chỗ gắn
 *   (công việc, câu hỏi) từ bản đầu; tệp mới có thể khác tên.
 * Tệp kiểm tra bằng UploadGuard, lưu tên ngẫu nhiên (không đuôi) trên ổ config('gonviec.documents_disk').
 */
class UploadDocument
{
    /**
     * @param  array{kind?: string|null, name?: string|null, task_id?: int|null, question_id?: int|null}  $data
     */
    public function upload(User $actor, Process $process, UploadedFile $file, array $data = [], string $field = 'file'): Document
    {
        $this->authorize($actor, $process);

        $kind = DocumentKind::tryFrom((string) ($data['kind'] ?? DocumentKind::Other->value));
        if ($kind === null) {
            throw ValidationException::withMessages(['kind' => __('document.errors.kind')]);
        }

        $taskId = $data['task_id'] ?? null;
        if ($taskId !== null && ! Task::whereKey($taskId)->where('process_id', $process->id)->exists()) {
            throw ValidationException::withMessages([$field => __('document.errors.task')]);
        }

        return $this->store($actor, $process, $file, $field, [
            'name' => $data['name'] ?? null,
            'kind' => $kind,
            'task_id' => $taskId,
            'question_id' => $data['question_id'] ?? null,
            'root_document_id' => null,
            'version_no' => 1,
        ]);
    }

    public function uploadVersion(User $actor, Document $document, UploadedFile $file, string $field = 'file'): Document
    {
        $process = $document->process;
        $this->authorize($actor, $process);

        $root = Document::findOrFail($document->rootId());

        return DB::transaction(function () use ($actor, $process, $file, $field, $root) {
            // Khóa các dòng trong nhóm để hai người tải cùng lúc không trùng số phiên bản.
            $last = Document::query()->group($root->id)->lockForUpdate()->max('version_no');

            return $this->store($actor, $process, $file, $field, [
                // Tên hiển thị giữ như bản đầu; tên tệp mới (có thể khác) lưu ở original_name.
                'name' => $root->name,
                'kind' => $root->kind,
                'task_id' => $root->task_id,
                'question_id' => $root->question_id,
                'root_document_id' => $root->id,
                'version_no' => ((int) $last) + 1,
            ]);
        });
    }

    private function authorize(User $actor, Process $process): void
    {
        Gate::forUser($actor)->authorize('upload', [Document::class, $process]);

        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }
    }

    private function store(User $actor, Process $process, UploadedFile $file, string $field, array $attributes): Document
    {
        $checked = UploadGuard::check($file, $field);

        $disk = config('gonviec.documents_disk');
        $directory = 'project-'.$process->project_id.'/process-'.$process->id;
        $path = Storage::disk($disk)->putFileAs($directory, $file, (string) Str::uuid());

        $original = Str::limit($file->getClientOriginalName(), 250, '');
        $name = trim((string) ($attributes['name'] ?? '')) ?: $original;

        try {
            return Document::create([
                ...$attributes,
                'name' => Str::limit($name, 250, ''),
                'project_id' => $process->project_id,
                'process_id' => $process->id,
                'disk' => $disk,
                'storage_path' => $path,
                'original_name' => $original,
                'extension' => Str::limit($checked['extension'], 20, ''),
                'mime_type' => Str::limit($checked['mime'], 100, ''),
                'size_bytes' => $checked['size'],
                'uploaded_by' => $actor->id,
            ]);
        } catch (Throwable $e) {
            // Không ghi được vào cơ sở dữ liệu thì xóa tệp vừa lưu, tránh tệp mồ côi.
            Storage::disk($disk)->delete($path);
            throw $e;
        }
    }
}
