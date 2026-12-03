<?php
/*
 * يعيد فحص الحساب من قاعدة البيانات في كل طلب.
 * بدونه: الحساب الذي يُوقف أو يُؤرشف وهو مسجّل دخول تبقى جلسته شغالة.
 *
 * الاستخدام: في includes/bootstrap.php، داخل require_role() (أو بعد التأكد
 * من وجود $_SESSION['user'])، أضف:
 *
 *     require_once __DIR__ . '/account_guard.php';
 *     shoaa_enforce_active_account($pdo);
 *
 * عدّل مسار صفحة الدخول في $loginUrl حسب مشروعك.
 */
function shoaa_enforce_active_account(PDO $pdo, string $loginUrl = '/login.php?blocked=1'): void
{
    $id = (int) ($_SESSION['user']['id'] ?? 0);
    if ($id < 1) {
        return; // لا توجد جلسة؛ require_role يتولى التحويل
    }

    $st = $pdo->prepare('SELECT role, is_active FROM users WHERE id = :id AND deleted_at IS NULL');
    $st->execute([':id' => $id]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if (!$u || !filter_var($u['is_active'], FILTER_VALIDATE_BOOLEAN)) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('Location: ' . $loginUrl);
        exit;
    }

    // لو غيّر الأدمن دور المستخدم، يسري التغيير فورًا بدل انتظار تسجيل خروج.
    if (isset($_SESSION['user']['role'])) {
        $_SESSION['user']['role'] = $u['role'];
    }
}

/*
 * في استعلام تسجيل الدخول نفسه (login.php) استخدم:
 *
 *   SELECT ... FROM users
 *   WHERE email = :email AND is_active = TRUE AND deleted_at IS NULL
 *
 * وأرجع رسالة موحدة لكل الحالات: "بيانات غير صحيحة أو الحساب غير متاح"
 * حتى لا تكشف وجود الحساب أو حالته.
 */
