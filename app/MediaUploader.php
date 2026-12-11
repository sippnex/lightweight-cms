<?php

declare(strict_types=1);

final class MediaUploader
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function maxBytes(): int
    {
        return (int) config('uploads.max_bytes', 5 * 1024 * 1024);
    }

    public function uploadDir(): string
    {
        return dirname(__DIR__) . '/public/uploads';
    }

    /**
     * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $file
     * @return array{original_name:string,stored_name:string,path:string,mime:string,size:int,alt:?string}
     */
    public function store(array $file, ?string $alt = null): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage($error));
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $original = (string) ($file['name'] ?? 'upload');

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Ungültiger Upload.');
        }
        if ($size <= 0 || $size > $this->maxBytes()) {
            throw new RuntimeException('Datei ist zu groß (max. ' . $this->formatBytes($this->maxBytes()) . ').');
        }

        $imageInfo = @getimagesize($tmp);
        if ($imageInfo === false) {
            throw new RuntimeException('Datei ist kein gültiges Bild.');
        }
        $mime = (string) ($imageInfo['mime'] ?? '');
        if (!isset(self::ALLOWED[$mime])) {
            throw new RuntimeException('Nur Bilder erlaubt (JPEG, PNG, WebP, GIF).');
        }

        $ext = self::ALLOWED[$mime];
        $subdir = date('Y/m');
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $absoluteDir = $this->uploadDir() . '/' . $subdir;
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new RuntimeException('Upload-Ordner konnte nicht erstellt werden.');
        }

        $absolutePath = $absoluteDir . '/' . $stored;
        if (!move_uploaded_file($tmp, $absolutePath)) {
            throw new RuntimeException('Datei konnte nicht gespeichert werden.');
        }

        $alt = $alt !== null ? trim($alt) : '';
        if ($alt === '') {
            $alt = pathinfo($original, PATHINFO_FILENAME) ?: null;
        }

        return [
            'original_name' => $this->limitLength($original, 255),
            'stored_name' => $stored,
            'path' => '/uploads/' . $subdir . '/' . $stored,
            'mime' => $mime,
            'size' => $size,
            'alt' => $alt !== null && $alt !== '' ? $this->limitLength($alt, 255) : null,
        ];
    }

    private function limitLength(string $value, int $max): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max);
        }
        return substr($value, 0, $max);
    }

    public function deleteFile(string $publicPath): void
    {
        if (!str_starts_with($publicPath, '/uploads/')) {
            return;
        }
        $relative = substr($publicPath, strlen('/uploads/'));
        if ($relative === false || str_contains($relative, '..')) {
            return;
        }
        $absolute = $this->uploadDir() . '/' . $relative;
        if (is_file($absolute)) {
            unlink($absolute);
        }
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Datei ist zu groß.',
            UPLOAD_ERR_PARTIAL => 'Upload unvollständig.',
            UPLOAD_ERR_NO_FILE => 'Keine Datei ausgewählt.',
            UPLOAD_ERR_NO_TMP_DIR => 'Temporärer Ordner fehlt.',
            UPLOAD_ERR_CANT_WRITE => 'Schreiben fehlgeschlagen.',
            default => 'Upload fehlgeschlagen.',
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        return (string) round($bytes / 1024) . ' KB';
    }
}
