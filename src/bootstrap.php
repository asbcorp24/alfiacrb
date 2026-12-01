<?php
declare(strict_types=1);

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(503);
    exit('Не создан config.php — скопируйте config.example.php.');
}
$config = require $configPath;
if (!is_array($config)) {
    http_response_code(503);
    exit('Некорректная конфигурация.');
}
if (strlen((string)($config['app_key'] ?? '')) < 32 || str_starts_with((string)$config['app_key'], 'REPLACE_')) {
    http_response_code(503);
    exit('Задайте безопасный app_key в config.php.');
}
if (strlen((string)($config['setup_token'] ?? '')) < 32 || str_starts_with((string)$config['setup_token'], 'REPLACE_')) {
    http_response_code(503);
    exit('Задайте безопасный setup_token в config.php.');
}
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('ALFIACRMSESSID');
session_set_cookie_params(['httponly' => true, 'secure' => $secure, 'samesite' => 'Lax', 'path' => '/']);
session_start();

function cfg(string $name, mixed $default = null): mixed {
    global $config;
    return $config[$name] ?? $default;
}
function db(): PDO {
    static $db;
    if (isset($db)) return $db;
    $c = cfg('database');
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset'] ?? 'utf8mb4');
    $db = new PDO($dsn, $c['user'], $c['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $db;
}
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return rtrim((string)cfg('base_path', ''), '/') . '/' . ltrim($path, '/'); }
function redirect(string $path = ''): never { header('Location: ' . url($path)); exit; }
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_auth(): void { if (!user()) redirect('login.php'); }
function require_admin(): void { require_auth(); if (user()['role'] !== 'admin') { http_response_code(403); exit('Доступ запрещён'); } }
function csrf(): string { if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_input(): void { echo '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">'; }
function check_csrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['_csrf'] ?? ''))) { http_response_code(419); exit('Некорректный CSRF-токен'); }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function flash(string $message): void { $_SESSION['flash'] = $message; }
function draw_flash(): void {
    if (isset($_SESSION['flash'])) { echo '<div class="notice">' . e($_SESSION['flash']) . '</div>'; unset($_SESSION['flash']); }
}
function layout_start(string $title): void {
    $u = user();
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . ' — AlfiaCRM</title><link rel="stylesheet" href="' . e(url('assets/style.css')) . '"></head><body>';
    echo '<header class="top"><a class="brand" href="' . e(url()) . '">AlfiaCRM</a>';
    if ($u) {
        echo '<nav><a href="' . e(url()) . '">Воронка</a><a href="' . e(url('contacts.php')) . '">Клиенты</a><a href="' . e(url('tasks.php')) . '">Задачи</a>';
        if ($u['role'] === 'admin') echo '<a href="' . e(url('users.php')) . '">Пользователи</a>';
        echo '<a href="' . e(url('logout.php')) . '">Выход</a></nav>';
        echo '<span class="signed">' . e($u['name']) . '</span>';
    }
    echo '</header><main class="container"><h1>' . e($title) . '</h1>';
    draw_flash();
}
function layout_end(): void { echo '</main></body></html>'; }
