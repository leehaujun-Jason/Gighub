<?php
declare(strict_types=1);
namespace GigHub\Services;

use RuntimeException;
use Throwable;
use ZipArchive;

final class SubmissionAttachmentStorage
{
    public const MAX_FILES = 5;
    public const MAX_FILE_BYTES = 50 * 1024 * 1024;
    public const MAX_TOTAL_BYTES = 100 * 1024 * 1024;
    public const MAX_REQUEST_BYTES = 102 * 1024 * 1024;

    private const TYPES = [
        'zip' => 'application/zip', 'pdf' => 'application/pdf',
        'doc' => 'application/msword', 'xls' => 'application/vnd.ms-excel',
        'ppt' => 'application/vnd.ms-powerpoint',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain', 'csv' => 'text/csv', 'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
    ];

    public function __construct(private readonly string $directory) {}

    public static function accept(): string
    {
        return '.' . implode(',.', array_keys(self::TYPES));
    }

    public static function requestTooLarge(int $length): bool
    {
        $configured = ini_parse_quantity((string)ini_get('post_max_size'));
        return $length > self::MAX_REQUEST_BYTES || ($configured > 0 && $length > $configured);
    }

    public function validate(array $uploads): array
    {
        if ($uploads === []) return [];
        if ((int)ini_get('max_file_uploads') <= self::MAX_FILES) {
            throw new SubmissionException(['attachments' => 'Attachments are currently unavailable.'], 503);
        }
        $errors = $uploads['error'] ?? null;
        if (!is_array($errors) || !array_is_list($errors)) {
            throw self::invalid('Invalid attachment selection.');
        }
        if (count($errors) > self::MAX_FILES) {
            throw self::invalid('You can attach a maximum of 5 files per submission.');
        }
        $files = [];
        $total = 0;
        foreach ($errors as $index => $error) {
            if ($error === UPLOAD_ERR_NO_FILE && count($errors) === 1) continue;
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw self::invalid('An attachment exceeds the individual upload limit.');
            }
            if ($error !== UPLOAD_ERR_OK) {
                throw self::invalid('An attachment could not be uploaded completely. Select your files again.');
            }
            $source = $uploads['tmp_name'][$index] ?? null;
            $name = $uploads['name'][$index] ?? null;
            if (!is_string($source) || !is_uploaded_file($source) || !is_string($name)
                || !preg_match('~\A[^/\\\\:\p{C}]{1,255}\z~uD', $name) || trim($name) !== $name) {
                throw self::invalid('Invalid attachment name or upload.');
            }
            $size = filesize($source);
            $total = self::checkSize($name, $size, $total);
            $files[] = ['source' => $source, 'name' => $name, 'size' => $size];
        }
        foreach ($files as &$file) {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!isset(self::TYPES[$extension]) || !self::validContent($file['source'], $extension, $file['size'])) {
                throw self::invalid($file['name'] . ' is unsupported or its contents do not match its file type.');
            }
            $file['type'] = self::TYPES[$extension];
        }
        unset($file);
        return $files;
    }

    private static function checkSize(string $name, int|false $size, int $total): int
    {
        if ($size === false || $size === 0) throw self::invalid("$name is empty or unreadable.");
        if ($size > self::MAX_FILE_BYTES) throw self::invalid("$name exceeds the 50 MB individual file limit.");
        if ($total + $size > self::MAX_TOTAL_BYTES) {
            throw self::invalid('The combined attachment size cannot exceed 100 MB.');
        }
        return $total + $size;
    }

    private static function validContent(string $source, string $extension, int $size): bool
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($source);
        $images = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP];
        if (isset($images[$extension])) {
            return $mime === self::TYPES[$extension] && (@getimagesize($source)[2] ?? null) === $images[$extension];
        }
        if ($extension === 'pdf') {
            $start = file_get_contents($source, false, null, 0, 8);
            $end = file_get_contents($source, false, null, max(0, $size - 1024));
            return $mime === 'application/pdf' && is_string($start) && str_starts_with($start, '%PDF-')
                && is_string($end) && str_ends_with(rtrim($end), '%%EOF');
        }
        if ($extension === 'txt' || $extension === 'csv') {
            // libmagic can report a short but valid text file as octet-stream.
            if (!in_array($mime, ['text/plain', 'text/csv', 'application/octet-stream'], true)) return false;
            // Keep the validator bounded while checking the entire file, including UTF-8 across chunk boundaries.
            $stream = fopen($source, 'rb');
            if ($stream === false) return false;
            $tail = '';
            $previousByte = '';
            try {
                while (!feof($stream)) {
                    $chunk = fread($stream, 65536);
                    if ($chunk === false) return false;
                    $bytes = $tail . $chunk;
                    if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $bytes)
                        || str_contains($previousByte . $chunk, '<?')) return false;
                    if ($chunk !== '') $previousByte = substr($chunk, -1);
                    $tail = '';
                    if (!mb_check_encoding($bytes, 'UTF-8')) {
                        for ($cut = 1; $cut <= min(3, strlen($bytes)); $cut++) {
                            if (mb_check_encoding(substr($bytes, 0, -$cut), 'UTF-8')) {
                                $tail = substr($bytes, -$cut);
                                break;
                            }
                        }
                        if ($tail === '') return false;
                    }
                }
                return $tail === '';
            } finally {
                fclose($stream);
            }
        }
        if (in_array($extension, ['doc', 'xls', 'ppt'], true)) {
            return $mime === self::TYPES[$extension]
                && file_get_contents($source, false, null, 0, 8) === "\xd0\xcf\x11\xe0\xa1\xb1\x1a\xe1";
        }
        $parts = ['docx' => 'word/document.xml', 'xlsx' => 'xl/workbook.xml', 'pptx' => 'ppt/presentation.xml'];
        $signature = file_get_contents($source, false, null, 0, 4);
        if (!in_array($signature, ["PK\x03\x04", "PK\x05\x06"], true) || !class_exists(ZipArchive::class)) return false;
        $zip = new ZipArchive();
        if (@$zip->open($source, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) return false;
        try {
            if ($extension === 'zip') return $zip->numFiles > 0;
            $types = @$zip->getFromName('[Content_Types].xml', 65536);
            return isset($parts[$extension]) && is_string($types)
                && str_contains($types, 'application/vnd.openxmlformats-officedocument.' . match ($extension) {
                    'docx' => 'wordprocessingml.document.main+xml',
                    'xlsx' => 'spreadsheetml.sheet.main+xml',
                    'pptx' => 'presentationml.presentation.main+xml',
                })
                && $zip->locateName($parts[$extension]) !== false
                && $zip->locateName('_rels/.rels') !== false;
        } finally {
            $zip->close();
        }
    }

    public function store(array $file): array
    {
        $key = bin2hex(random_bytes(32));
        $path = $this->path($key);
        $source = fopen($file['source'], 'rb');
        if ($source === false) throw new RuntimeException('Upload unavailable.');
        try {
            $destination = fopen($path, 'xb');
            if ($destination === false) throw new RuntimeException('Attachment storage unavailable.');
            try {
                if (stream_copy_to_stream($source, $destination, $file['size'] + 1) !== $file['size']
                    || !fflush($destination) || !fsync($destination)) {
                    throw new RuntimeException('Attachment write failed.');
                }
                $hash = hash_file('sha256', $path);
                if ($hash === false) throw new RuntimeException('Attachment integrity check failed.');
            } catch (Throwable $error) {
                fclose($destination);
                $this->discard([$key]);
                throw $error;
            }
            fclose($destination);
            return ['key' => $key, 'sha256' => $hash] + $file;
        } finally {
            fclose($source);
        }
    }

    public function open(array $file): mixed
    {
        $path = $this->path($file['storage_key']);
        if (is_link($path) || !is_file($path)) return false;
        $handle = @fopen($path, 'rb');
        if ($handle === false) return false;
        $size = fstat($handle)['size'] ?? null;
        if ($size !== (int)$file['size_bytes'] || $size < 1 || $size > self::MAX_FILE_BYTES) {
            fclose($handle);
            return false;
        }
        return $handle;
    }

    public function discard(array $keys): void
    {
        foreach ($keys as $key) {
            try {
                $path = $this->path($key);
                if (!is_link($path) && is_file($path) && !@unlink($path)) {
                    error_log('[GigHub] Submission attachment cleanup failed for ' . $key);
                }
            } catch (RuntimeException) {
                error_log('[GigHub] Submission attachment storage unavailable during cleanup for ' . $key);
            }
        }
    }

    private function path(string $key): string
    {
        $directory = realpath($this->directory);
        $normalize = static fn(string $path): string => strtolower(rtrim(str_replace(chr(92), '/', $path), '/'));
        if ($directory === false || !is_dir($directory) || $normalize($directory) !== $normalize($this->directory)
            || is_link($this->directory) || !preg_match('/\A[0-9a-f]{64}\z/D', $key)) {
            throw new RuntimeException('Attachment storage unavailable.');
        }
        foreach ([dirname(__DIR__, 2), $_SERVER['DOCUMENT_ROOT'] ?? ''] as $root) {
            if ($root !== '' && ($resolved = realpath($root)) !== false
                && str_starts_with($normalize($directory) . '/', $normalize($resolved) . '/')) {
                throw new RuntimeException('Attachment storage unavailable.');
            }
        }
        return $directory . DIRECTORY_SEPARATOR . $key;
    }

    private static function invalid(string $message): SubmissionException
    {
        return new SubmissionException(['attachments' => $message], 422);
    }
}
