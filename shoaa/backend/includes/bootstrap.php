<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS'])]);
    session_start();
}
require_once __DIR__ . '/../config/database.php';
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function require_login(): void { if (empty($_SESSION['user'])) { header('Location: ../auth/login.php'); exit; } }
function require_role(string $role): void { require_login(); if (($_SESSION['user']['role'] ?? '') !== $role) { http_response_code(403); exit('ليس لديك صلاحية للوصول إلى هذه الصفحة.'); } }
function redirect_dashboard(): void {
    $role = $_SESSION['user']['role'] ?? '';
    $paths = ['admin'=>'../admin/dashboard.php','teacher'=>'../teacher/dashboard.php','student'=>'../student/dashboard.php'];
    header('Location: '.($paths[$role] ?? '../auth/login.php')); exit;
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.'); } }
