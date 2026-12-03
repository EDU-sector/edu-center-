<?php
declare(strict_types=1);

/** Escape for HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Positive integer from user input, or null. */
function positiveInt(mixed $value): ?int
{
    if (is_int($value)) {
        return $value > 0 ? $value : null;
    }
    if (is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', $value)) {
        return (int) $value;
    }
    return null;
}

/** Cut to N characters (UTF-8 safe). */
function clip(string $value, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}

function strLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/* ---------- Sessions, flash messages, CSRF ---------- */

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name('edutricity_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function flashSet(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function flashGet(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function renderFlash(): void
{
    foreach (flashGet() as $flash) {
        $type = $flash['type'] === 'success' ? 'success' : 'error';
        echo '<div class="flash ' . $type . '" role="' . ($type === 'error' ? 'alert' : 'status') . '">' . e($flash['message']) . '</div>';
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function csrfValid(mixed $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && is_string($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

/** Abort a POST handler when the CSRF token is missing or wrong. */
function requireCsrf(): void
{
    if (!csrfValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid or expired form token. Go back, reload the page and try again.');
    }
}

function requirePost(string $fallback = '/index.php'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        redirect($fallback);
    }
}

/* ---------- Data presentation ---------- */

/**
 * A website is only shown as a link when it is a real http(s) URL and not a
 * placeholder (example.edu / example.com ...). Unverified URLs are never
 * presented as an "official website".
 */
function displayableWebsite(?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return null;
    }
    if (preg_match('/(^|\.)example\.(edu|com|org|net)$/', $host) || $host === 'localhost') {
        return null;
    }
    return $url;
}

function isMissing(mixed $value): bool
{
    if ($value === null) {
        return true;
    }
    $s = strtolower(trim((string) $value));
    return $s === '' || $s === '-' || $s === 'null'
        || str_starts_with($s, 'not published')
        || str_starts_with($s, 'not retrieved')
        || str_starts_with($s, 'not found')
        || $s === 'not available'
        || str_contains($s, 'transcribed from the supplied');
}

/**
 * Columns that are internal data-entry bookkeeping (source notes, confidence
 * flags, import info). They are never shown to visitors.
 */
function isInternalColumn(string $column): bool
{
    return (bool) preg_match('/note|remark|confidence|import|source_file|source_sheet|verified/i', $column);
}

/** True if a column is hidden from visitors (bookkeeping or internal). */
function isHiddenForPublic(string $column): bool
{
    return in_array($column, hiddenColumns(), true) || isInternalColumn($column);
}

/** HTML for a value, or a muted "Not available" marker. */
function showValue(mixed $value): string
{
    if (isMissing($value)) {
        return '<span class="na">Not available</span>';
    }
    return e($value);
}

function humanLabel(string $column): string
{
    $label = str_replace('_', ' ', $column);
    $label = ucfirst(trim($label));
    $acronyms = ['nirf' => 'NIRF', 'lpa' => 'LPA', 'url' => 'URL', 'ug' => 'UG', 'pg' => 'PG', 'inr' => 'INR'];
    return preg_replace_callback('/\b(nirf|lpa|url|ug|pg|inr)\b/i', static function (array $m) use ($acronyms): string {
        return $acronyms[strtolower($m[1])];
    }, $label) ?? $label;
}

const TRICITY_CITIES = ['Chandigarh', 'Mohali', 'Panchkula'];

function inTricity(?string $city): bool
{
    return $city !== null && in_array($city, TRICITY_CITIES, true);
}
