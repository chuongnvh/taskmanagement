<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tải xuống và xem trước tài liệu (F-DOC-01). Tệp không có đường dẫn web trực tiếp; mọi lần tải đều
 * kiểm tra quyền (DocumentPolicy::view). Tài liệu đã xóa không tải được (route binding bỏ dòng xóa mềm).
 */
class DocumentController extends Controller
{
    /** Tải xuống: luôn là tệp đính kèm, kiểu application/octet-stream để trình duyệt không tự mở. */
    public function download(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return Storage::disk($document->disk)->download($document->storage_path, $this->fileName($document), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Xem trước trong trình duyệt: chỉ PDF và ảnh (theo loại do máy chủ nhận diện lúc tải lên). */
    public function preview(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);
        abort_unless($document->isPreviewable(), 404);

        return Storage::disk($document->disk)->response($document->storage_path, $this->fileName($document), [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /** Tên tệp khi tải về: tên lúc tải lên (đã có đuôi). */
    private function fileName(Document $document): string
    {
        return $document->original_name;
    }
}
