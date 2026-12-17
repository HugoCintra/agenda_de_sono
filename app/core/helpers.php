<?php
declare(strict_types=1);

use App\Core\Config;

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function str_len(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}

function str_lower(string $value): string
{
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }
    return strtolower($value);
}

function app_path(string $path = ''): string
{
    return APP_ROOT . '/app' . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function public_path(string $path = ''): string
{
    return APP_ROOT . '/public' . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function database_path(string $path = ''): string
{
    return APP_ROOT . '/database' . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($ip) ? substr($ip, 0, 45) : '';
}

function user_agent(): string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return is_string($ua) ? substr($ua, 0, 255) : '';
}

function now_utc(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
}

function user_timezone(array $user): DateTimeZone
{
    try {
        return new DateTimeZone((string) ($user['fuso_horario'] ?? 'America/Sao_Paulo'));
    } catch (Throwable) {
        return new DateTimeZone('America/Sao_Paulo');
    }
}

function parse_local_datetime(string $value, DateTimeZone $timezone): ?DateTimeImmutable
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $formats = ['Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i'];
    foreach ($formats as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);
        if ($date instanceof DateTimeImmutable && $date->format($format) === $value) {
            return $date;
        }
    }
    try {
        return new DateTimeImmutable($value, $timezone);
    } catch (Throwable) {
        return null;
    }
}

function to_utc(DateTimeImmutable $date): string
{
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function iso_local(string $utc, DateTimeZone $timezone): string
{
    $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $date->setTimezone($timezone)->format(DateTimeInterface::ATOM);
}

function local_date(string $utc, DateTimeZone $timezone): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($timezone)->format('Y-m-d');
}

function normalize_time(?string $value): ?string
{
    if ($value === null) {
        return null;
    }
    $value = trim($value);
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
        return null;
    }
    return strlen($value) === 5 ? $value . ':00' : $value;
}

function duration_minutes(string $startUtc, string $endUtc): int
{
    $start = new DateTimeImmutable($startUtc, new DateTimeZone('UTC'));
    $end = new DateTimeImmutable($endUtc, new DateTimeZone('UTC'));
    return (int) floor(($end->getTimestamp() - $start->getTimestamp()) / 60);
}

function json_encode_safe(mixed $value): string
{
    $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    return $json === false ? '{"success":false,"message":"Falha ao gerar resposta.","data":null,"errors":{}}' : $json;
}
