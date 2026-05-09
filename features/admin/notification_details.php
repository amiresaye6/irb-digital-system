<?php
require_once '../../init.php';
require_once __DIR__ . "/../../classes/Auth.php";
Auth::checkRole(['admin', 'super_admin']);

require_once __DIR__ . '/../../classes/Applications.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';

$appObj   = new Applications();
$admin_id = $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: notifications.php");
    exit;
}

$notif_id = intval($_GET['id']);
$notif    = $appObj->getNotificationById($notif_id, $admin_id);

if (!$notif) {
    header("Location: notifications.php");
    exit;
}

if (!$notif['is_read']) {
    $appObj->markNotificationRead($notif_id, $admin_id);
    $notif['is_read'] = 1;
}

$application_id = $notif['app_id'] ?? null;
$appDetails     = null;
if ($application_id) {
    // Pull minimal details for admin (not blinded — admin sees everything)
    $db   = new Database();
    $stmt = $db->conn->prepare(
        "SELECT a.serial_number, a.title, a.principal_investigator, a.created_at, a.current_stage
         FROM applications a WHERE a.id = ?"
    );
    $stmt->bind_param("i", $application_id);
    $stmt->execute();
    $appDetails = $stmt->get_result()->fetch_assoc();
}

$stageLabels = [
    'pending_admin'           => 'بانتظار مراجعة الإدارة',
    'awaiting_initial_payment'=> 'بانتظار الدفع المبدئي',
    'awaiting_sample_calc'    => 'بانتظار حساب العينة',
    'awaiting_sample_payment' => 'بانتظار دفع العينة',
    'under_review'            => 'قيد المراجعة العلمية',
    'approved_by_reviewer'    => 'مُوصى بالموافقة',
    'approved'                => 'معتمد نهائياً',
    'rejected'                => 'مرفوض',
    'needs_modification'      => 'يحتاج تعديلات',
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الإشعار | نظام إدارة الموافقات البحثية</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <style>
        body { background: var(--bg-page); }
        .content { margin-right: 260px; min-height: 100vh; padding: 40px 24px; display: flex; flex-direction: column; align-items: center; }
        .content > * { width: 100%; max-width: 800px; }

        .page-title { color: var(--primary-base); font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 12px; margin-bottom: 25px; }
        .page-title i { color: var(--accent-base); }

        .notif-card { background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: var(--radius-lg); padding: 30px; box-shadow: var(--shadow-sm); margin-bottom: 25px; }
        .notif-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid var(--primary-light); flex-wrap: wrap; gap: 15px; }

        .sender-info { display: flex; align-items: center; gap: 12px; }
        .sender-icon { width: 45px; height: 45px; border-radius: 12px; background: rgba(26,188,156,0.1); color: var(--primary-base); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .sender-name { font-weight: 800; color: var(--primary-dark); font-size: 1.05rem; }
        .sender-system { font-size: 0.85rem; color: var(--text-muted); font-weight: 600; }

        .notif-time { background: var(--bg-page); padding: 6px 12px; border-radius: 999px; font-size: 0.85rem; color: var(--text-muted); font-weight: 600; display: flex; align-items: center; gap: 6px; }

        .notif-body { color: var(--text-main); font-size: 1.05rem; line-height: 1.7; font-weight: 600; margin-bottom: 30px; }

        .app-context { background: rgba(26,188,156,0.03); border: 1px solid rgba(26,188,156,0.15); border-radius: var(--radius-md); padding: 20px; margin-top: 20px; }
        .app-context-title { font-weight: 800; color: var(--primary-base); margin-bottom: 15px; font-size: 0.95rem; display: flex; align-items: center; gap: 8px; }

        .app-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .app-detail-item { display: flex; flex-direction: column; gap: 4px; }
        .app-detail-label { font-size: 0.8rem; color: var(--text-muted); font-weight: 700; }
        .app-detail-val { font-size: 0.95rem; color: var(--text-main); font-weight: 700; }

        .actions { display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border-light); flex-wrap: wrap; }
        .btn-primary { background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); color: white; padding: 10px 20px; border-radius: var(--radius-md); font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(26,188,156,0.35); }
        .btn-secondary { background: var(--bg-page); color: var(--text-main); border: 1px solid var(--border-dark); padding: 10px 20px; border-radius: var(--radius-md); font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; }
        .btn-secondary:hover { background: #e2e8f0; }

        @media(max-width: 992px) { .content { margin-right: 0; } .app-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-regular fa-bell"></i> تفاصيل الإشعار</h2>

        <div class="notif-card">
            <div class="notif-header">
                <div class="sender-info">
                    <div class="sender-icon"><i class="fa-solid fa-desktop"></i></div>
                    <div>
                        <div class="sender-name">نظام إدارة الموافقات البحثية</div>
                        <div class="sender-system">إشعار تلقائي</div>
                    </div>
                </div>
                <div class="notif-time">
                    <i class="fa-regular fa-clock"></i>
                    <?= htmlspecialchars(irb_format_arabic_date($notif['created_at'])) ?>
                </div>
            </div>

            <div class="notif-body">
                <?= nl2br(htmlspecialchars($notif['message'])) ?>
            </div>

            <?php if ($appDetails): ?>
                <div class="app-context">
                    <div class="app-context-title"><i class="fa-solid fa-file-lines"></i> معلومات البحث المرتبط</div>
                    <div class="app-grid">
                        <div class="app-detail-item">
                            <span class="app-detail-label">رقم الملف</span>
                            <span class="app-detail-val"><?= htmlspecialchars($appDetails['serial_number']) ?></span>
                        </div>
                        <div class="app-detail-item">
                            <span class="app-detail-label">عنوان البحث</span>
                            <span class="app-detail-val"><?= htmlspecialchars($appDetails['title']) ?></span>
                        </div>
                        <div class="app-detail-item">
                            <span class="app-detail-label">الباحث الرئيسي</span>
                            <span class="app-detail-val"><?= htmlspecialchars($appDetails['principal_investigator']) ?></span>
                        </div>
                        <div class="app-detail-item">
                            <span class="app-detail-label">الحالة الحالية</span>
                            <span class="app-detail-val"><?= $stageLabels[$appDetails['current_stage']] ?? $appDetails['current_stage'] ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="actions">
                <a href="notifications.php" class="btn-secondary"><i class="fa-solid fa-arrow-right"></i> العودة للإشعارات</a>
                <?php if ($application_id): ?>
                    <a href="application_details.php?id=<?= $application_id ?>" class="btn-primary">
                        عرض تفاصيل البحث <i class="fa-solid fa-eye"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
