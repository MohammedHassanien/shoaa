<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$roleLabels = ['student' => 'طالب', 'teacher' => 'مدرس', 'admin' => 'مسؤول'];

// الحسابات المؤرشفة (deleted_at) لا تدخل في أي إحصائية.
$users = $pdo->query("
    SELECT id, name, email, role, is_active, created_at
    FROM users
    WHERE deleted_at IS NULL
    ORDER BY created_at DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

$counts = $pdo->query("
    SELECT role, COUNT(*) AS n
    FROM users
    WHERE deleted_at IS NULL
    GROUP BY role
")->fetchAll(PDO::FETCH_KEY_PAIR);

$status = $pdo->query("
    SELECT CASE WHEN is_active THEN 1 ELSE 0 END AS a, COUNT(*) AS n
    FROM users
    WHERE deleted_at IS NULL
    GROUP BY 1
")->fetchAll(PDO::FETCH_KEY_PAIR);

$reg = $pdo->query("
    SELECT created_at::date::text AS d, COUNT(*) AS n
    FROM users
    WHERE deleted_at IS NULL
      AND created_at >= CURRENT_DATE - INTERVAL '13 days'
    GROUP BY created_at::date
")->fetchAll(PDO::FETCH_KEY_PAIR);

$days = [];
$daily = [];

for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $days[] = date('m/d', strtotime($date));
    $daily[] = (int) ($reg[$date] ?? 0);
}

$total = array_sum(array_map('intval', $counts));

$charts = [
    'roles' => [
        (int) ($counts['student'] ?? 0),
        (int) ($counts['teacher'] ?? 0),
        (int) ($counts['admin'] ?? 0),
    ],
    'status' => [
        (int) ($status[1] ?? 0),
        (int) ($status[0] ?? 0),
    ],
    'days' => $days,
    'daily' => $daily,
];
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../assets/dashboard.css">
    <title>لوحة الإدارة | شعاع</title>
</head>
<body>
<div class="app">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="main">
        <header class="top">
            <button class="menu-btn" type="button" onclick="toggleSidebar()">☰</button>
            <b>لوحة الإدارة</b>
            <a class="btn secondary small" href="../notifications/index.php">🔔 الإشعارات</a><span><?= e($_SESSION['user']['name'] ?? '') ?></span>
        </header>

        <main class="container">
            <h1>لوحة تحكم الإدارة</h1>
            <p class="muted">نظرة عامة على الحسابات في المنصة.</p>
            <div class="top-actions" style="flex-wrap:wrap;margin:16px 0">
                <a class="btn" href="users.php">إدارة الحسابات</a>
                <a class="btn secondary" href="notifications.php">إرسال الإشعارات</a>
                <a class="btn secondary" href="activity.php">سجل العمليات</a>
            </div>

            <div class="grid">
                <div class="panel stat">
                    <div class="ico">👥</div>
                    <div><b><?= e($total) ?></b><span>إجمالي الحسابات</span></div>
                </div>
                <div class="panel stat">
                    <div class="ico">🎓</div>
                    <div><b><?= e((int) ($counts['student'] ?? 0)) ?></b><span>الطلاب</span></div>
                </div>
                <div class="panel stat">
                    <div class="ico">🧑‍🏫</div>
                    <div><b><?= e((int) ($counts['teacher'] ?? 0)) ?></b><span>المدرسون</span></div>
                </div>
                <div class="panel stat">
                    <div class="ico">🛡️</div>
                    <div><b><?= e((int) ($counts['admin'] ?? 0)) ?></b><span>المشرفون</span></div>
                </div>
            </div>

            <div class="grid two">
                <section class="panel">
                    <h2>التسجيلات آخر 14 يوم</h2>
                    <div class="chart-box"><canvas id="cReg"></canvas></div>
                </section>
                <section class="panel">
                    <h2>توزيع الأدوار</h2>
                    <div class="chart-box"><canvas id="cRoles"></canvas></div>
                </section>
                <section class="panel">
                    <h2>نشط / موقوف</h2>
                    <div class="chart-box"><canvas id="cStatus"></canvas></div>
                </section>
            </div>

            <section class="panel" id="users">
                <h2>أحدث الحسابات</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>البريد</th>
                                <th>الدور</th>
                                <th>الحالة</th>
                                <th>التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$users): ?>
                            <tr><td colspan="5">لا توجد حسابات حتى الآن.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <?php $isActive = filter_var($u['is_active'], FILTER_VALIDATE_BOOLEAN); ?>
                                <tr>
                                    <td><?= e($u['name'] ?? '') ?></td>
                                    <td><?= e($u['email'] ?? '') ?></td>
                                    <td><?= e($roleLabels[$u['role'] ?? ''] ?? ($u['role'] ?? '')) ?></td>
                                    <td>
                                        <span class="badge <?= $isActive ? '' : 'off' ?>">
                                            <?= $isActive ? 'نشط' : 'موقوف' ?>
                                        </span>
                                    </td>
                                    <td class="muted">
                                        <?= e(isset($u['created_at']) ? substr((string) $u['created_at'], 0, 10) : '') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const D = <?= json_encode(
    $charts,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

const gold = '#f5b81c';
const navy = '#3b4a7a';
const teal = '#2bb0a0';
const opts = { responsive: true, maintainAspectRatio: false };

const cReg = document.getElementById('cReg');
const cRoles = document.getElementById('cRoles');
const cStatus = document.getElementById('cStatus');

if (cReg) {
    new Chart(cReg, {
        type: 'line',
        data: {
            labels: D.days,
            datasets: [{
                label: 'حسابات جديدة',
                data: D.daily,
                borderColor: gold,
                backgroundColor: 'rgba(245,184,28,.2)',
                fill: true,
                tension: .35
            }]
        },
        options: {
            ...opts,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}

if (cRoles) {
    new Chart(cRoles, {
        type: 'doughnut',
        data: {
            labels: ['طلاب', 'مدرسون', 'مشرفون'],
            datasets: [{
                data: D.roles,
                backgroundColor: [gold, teal, navy],
                borderWidth: 0
            }]
        },
        options: opts
    });
}

if (cStatus) {
    new Chart(cStatus, {
        type: 'pie',
        data: {
            labels: ['نشط', 'موقوف'],
            datasets: [{
                data: D.status,
                backgroundColor: [teal, '#e5534b'],
                borderWidth: 0
            }]
        },
        options: opts
    });
}
</script>
</body>
</html>
