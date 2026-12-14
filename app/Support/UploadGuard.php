<?php

namespace App\Support;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Kiểm tra tệp tải lên (CLAUDE.md quy tắc 9, database.md "Quy tắc tải file"):
 * - tối đa 50 MB;
 * - chặn tệp có đuôi trong danh sách config('gonviec.blocked_extensions');
 * - kiểm tra NỘI DUNG THẬT, không tin tên tệp hay loại tệp trình duyệt gửi:
 *   loại tệp do máy chủ nhận diện (finfo) không được là mã/tệp chạy, đầu tệp không được là tệp chạy
 *   (MZ, ELF, Mach-O, #!) hay trang web/ảnh SVG, và cả tệp không được chứa "<?php".
 * Tệp nén được phép nhưng không giải nén để kiểm tra bên trong.
 */
class UploadGuard
{
    /** Loại tệp (do máy chủ nhận diện) bị chặn: chứa một trong các đoạn này. */
    private const BLOCKED_MIME_PARTS = [
        'php', 'javascript', 'ecmascript', 'html', 'svg', 'xml', 'x-sh', 'shellscript', 'python', 'perl',
        'ruby', 'x-bat', 'msdos', 'msdownload', 'dosexec', 'executable', 'sharedlib', 'mach-binary',
        'x-msi', 'java-archive', 'android.package',
    ];

    /** Dấu hiệu ở đầu tệp (so khớp từ byte đầu tiên). */
    private const BLOCKED_MAGIC = ['MZ', "\x7FELF", "\xCF\xFA\xED\xFE", "\xCE\xFA\xED\xFE", "\xFE\xED\xFA\xCE", '#!'];

    /** Thẻ trang web / SVG trong 4 KB đầu (không phân biệt hoa thường). */
    private const BLOCKED_HEAD = ['<script', '<html', '<!doctype html', '<svg'];

    /**
     * @return array{extension: string, mime: string, size: int}
     *
     * @throws ValidationException
     */
    public static function check(UploadedFile $file, string $field = 'file'): array
    {
        $fail = fn (string $key, array $replace = []) => throw ValidationException::withMessages([
            $field => __('document.errors.'.$key, $replace),
        ]);

        if (! $file->isValid()) {
            $fail('upload_failed');
        }

        $size = (int) $file->getSize();
        if ($size > config('gonviec.upload_max_kb') * 1024) {
            $fail('too_large', ['max' => (int) (config('gonviec.upload_max_kb') / 1024)]);
        }
        if ($size === 0) {
            $fail('empty');
        }

        $extension = strtolower((string) pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        if (in_array($extension, config('gonviec.blocked_extensions'), true)) {
            $fail('blocked_extension', ['ext' => $extension]);
        }

        // Loại tệp nhận diện từ nội dung thật (finfo), không dùng loại trình duyệt gửi lên.
        $mime = strtolower((string) (new finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()));
        foreach (self::BLOCKED_MIME_PARTS as $part) {
            if (str_contains($mime, $part)) {
                $fail('blocked_content');
            }
        }

        if (self::hasExecutableContent($file->getRealPath())) {
            $fail('blocked_content');
        }

        return ['extension' => $extension, 'mime' => $mime ?: 'application/octet-stream', 'size' => $size];
    }

    /** Đọc nội dung thật của tệp để tìm dấu hiệu tệp chạy hoặc mã nguồn. */
    public static function hasExecutableContent(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return true;
        }

        try {
            $head = (string) fread($handle, 4096);

            foreach (self::BLOCKED_MAGIC as $magic) {
                if (str_starts_with($head, $magic)) {
                    return true;
                }
            }

            // Tệp văn bản bắt đầu bằng khai báo XML (có thể là SVG hoặc tệp XML đổi đuôi).
            $trimmed = strtolower(ltrim(preg_replace('/^\xEF\xBB\xBF/', '', $head)));
            if (str_starts_with($trimmed, '<?xml')) {
                return true;
            }

            // Trang web, SVG đổi đuôi: thẻ mở nằm trong 4 KB đầu.
            $lowerHead = strtolower($head);
            foreach (self::BLOCKED_HEAD as $marker) {
                if (str_contains($lowerHead, $marker)) {
                    return true;
                }
            }

            // Mã PHP có thể giấu ở bất cứ đâu trong tệp (ví dụ chèn vào cuối ảnh): quét cả tệp theo từng khúc,
            // giữ lại vài byte cuối của khúc trước để không lọt dấu hiệu nằm vắt qua hai khúc.
            $carry = '';
            $chunk = $head;
            do {
                if (stripos($carry.$chunk, '<?php') !== false) {
                    return true;
                }
                $carry = substr($carry.$chunk, -4);
                $chunk = (string) fread($handle, 1 << 20);
            } while ($chunk !== '');

            return false;
        } finally {
            fclose($handle);
        }
    }
}
