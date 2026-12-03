<?php
declare(strict_types=1);

/* Load after includes/bootstrap.php. */
function shoaa_admin_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function shoaa_admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' .
        shoaa_admin_h(csrf_token()) . '">';
}

function shoaa_admin_log(PDO $pdo, string $action, ?int $targetUserId = null, array $details = []): void
{
    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $stmt = $pdo->prepare(
        'INSERT INTO admin_logs (admin_id, action, target_user_id, details)
         VALUES (:admin_id, :action, :target_user_id, CAST(:details AS JSONB))'
    );
    $stmt->execute([
        ':admin_id' => $adminId > 0 ? $adminId : null,
        ':action' => $action,
        ':target_user_id' => $targetUserId,
        ':details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
    ]);
}

function shoaa_user_password_column(PDO $pdo): string
{
    $stmt = $pdo->query("
        SELECT column_name
        FROM information_schema.columns
        WHERE table_schema = current_schema()
          AND table_name = 'users'
          AND column_name IN ('password', 'password_hash')
        ORDER BY CASE column_name WHEN 'password_hash' THEN 1 ELSE 2 END
        LIMIT 1
    ");
    $column = $stmt->fetchColumn();

    if (!in_array($column, ['password', 'password_hash'], true)) {
        throw new RuntimeException(
            'لم يتم العثور على عمود password أو password_hash في جدول users. راجع مخطط قاعدة البيانات قبل إدارة كلمات المرور.'
        );
    }
    return $column;
}

function shoaa_admin_flash_redirect(string $url, string $type, string $message): never
{
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $url);
    exit;
}
