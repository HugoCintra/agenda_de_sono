<?php
declare(strict_types=1);

namespace App\Core;

final class Upload
{
    public static function store(array $file, int $userId): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new AppException('O arquivo excede o tamanho máximo permitido.', 413);
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new AppException('Não foi possível receber o arquivo.', 422);
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $maxBytes = (int) config('security.upload_max_bytes', 5242880);

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new AppException('Upload inválido.', 422);
        }
        if ($size <= 0 || $size > $maxBytes) {
            throw new AppException('O arquivo deve ter no máximo ' . round($maxBytes / 1048576, 1) . ' MB.', 413);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string) finfo_file($finfo, $tmp) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        $allowed = (array) config('security.upload_allowed', []);
        if (!isset($allowed[$mime])) {
            throw new AppException('Tipo de arquivo não permitido.', 415, ['file' => 'Envie JPG, PNG, WEBP ou PDF.']);
        }

        $extension = (string) $allowed[$mime];
        $original = basename((string) ($file['name'] ?? 'arquivo'));
        $original = str_replace(["\0", "\r", "\n"], '', $original);
        if (str_len($original) > 255) {
            $original = substr($original, -255);
        }

        $directory = app_path('uploads/' . $userId);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new AppException('Não foi possível preparar o diretório de upload.', 500);
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $directory . '/' . $stored;
        if (!move_uploaded_file($tmp, $destination)) {
            throw new AppException('Não foi possível salvar o arquivo.', 500);
        }
        @chmod($destination, 0640);

        return [
            'nome_original' => $original,
            'nome_arquivo' => $stored,
            'mime' => $mime,
            'tamanho' => $size,
        ];
    }

    public static function path(string $storedName, int $userId): string
    {
        return app_path('uploads/' . $userId . '/' . basename($storedName));
    }

    public static function send(array $upload): never
    {
        $path = self::path((string) $upload['nome_arquivo'], (int) $upload['usuario_id']);
        if (!is_file($path)) {
            throw new AppException('Arquivo não encontrado.', 404);
        }

        $filename = str_replace(['"', "\r", "\n"], '', (string) $upload['nome_original']);
        header('Content-Type: ' . $upload['mime']);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public static function delete(string $storedName, int $userId): void
    {
        $path = self::path($storedName, $userId);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
