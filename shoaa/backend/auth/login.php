<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!empty($_SESSION['user'])) {
    redirect_dashboard();
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'اكتب بريدًا إلكترونيًا صحيحًا.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password, role
                 FROM users
                 WHERE email = :email'
            );

            $stmt->execute(['email' => $email]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {

                unset($user['password']);

                session_regenerate_id(true);

                $_SESSION['user'] = $user;

                redirect_dashboard();
                exit;

            } else {
                $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
            }

        } catch (PDOException $ex) {

            error_log('SHOAA LOGIN ERROR: ' . $ex->getMessage());

            $error = 'تعذر تسجيل الدخول حاليًا.';
        }
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>تسجيل الدخول | شعاع</title>
    <link rel="stylesheet" href="../../Pagesshooa/style.css">
    
</head>

<body>
    <main class="auth">
        <section class="auth-form"><a class="brand" href="../../index.html">شعاع</a>
            <h1>أهلاً بعودتك</h1>
            <p class="sub">سجّل الدخول لمتابعة دروسك.</p><?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>البريد الإلكتروني</label><input type="email" name="email" required autocomplete="email"><label>كلمة المرور</label><input type="password" name="password" required autocomplete="current-password"><button class="btn btn-blue" type="submit">تسجيل الدخول</button></form>
            <p class="alt">ليس لديك حساب؟ <a href="register.php">أنشئ حساباً</a></p>
        </section>
        <aside class="auth-side" style="--img:url(../../Pagesshooa/imgs/student.jpg)">
            <p>كل درس خطوة نحو حلمك.</p>
        </aside>
    </main>
</body>

</html>