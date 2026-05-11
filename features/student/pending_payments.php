<?php
// Require the main initialization file (handles sessions, env, DB, Auth)
require_once __DIR__ . '/../../init.php';

// Secure the page
Auth::checkRole(['student']);

// Initialize Database
$db = new Database();
$conn = $db->getconn();

$userData = Auth::user();
$student_id = $userData['id'];

// Securely fetch pending payments using prepared statements
$sql = "
    SELECT 
        a.id, 
        a.serial_number, 
        a.title, 
        a.current_stage, 
        s.calculated_size,
        s.sample_amount
    FROM applications a
    LEFT JOIN sample_sizes s ON a.id = s.application_id
    WHERE a.student_id = ? 
    AND a.current_stage IN ('awaiting_initial_payment', 'awaiting_sample_payment')
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$pendingApplications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المدفوعات المستحقة | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/student_payments.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <div class="page-header">
            <div class="header-titles">
                <h2 class="page-title"><i class="fa-solid fa-file-invoice-dollar"></i> المدفوعات المستحقة</h2>
                <p class="page-subtitle">إدارة الفواتير ورسوم تقديم الأبحاث المطلوبة لاستكمال المراجعة</p>
            </div>
            <a href="payment_history.php" class="btn-history">
                <i class="fa-solid fa-clock-rotate-left"></i> سجل المدفوعات السابقة
            </a>
        </div>

        <?php if (empty($pendingApplications)): ?>
            <div class="empty-state-modern">
                <div class="empty-icon success-icon"><i class="fa-solid fa-circle-check"></i></div>
                <h3>لا توجد فواتير مستحقة الدفع</h3>
                <p>جميع أبحاثك في المراحل التالية للمراجعة أو لم تتطلب دفعاً بعد.</p>
            </div>
        <?php else: ?>
            <div class="invoice-grid">
                <?php foreach ($pendingApplications as $app):
                    $isInitial = $app['current_stage'] === 'awaiting_initial_payment';

                    // Setup specific UI text based on the phase
                    if ($isInitial) {
                        $paymentType = 'رسوم التقديم المبدئية';
                        $icon = 'fa-file-signature';
                        $amount = 500.00;
                    } else {
                        $paymentType = 'رسوم مراجعة حجم العينة';
                        $icon = 'fa-users-viewfinder';
                        $amount = $app['sample_amount'] ?? 0;
                    }
                    ?>
                    <div class="invoice-card">
                        <div class="card-header-flex">
                            <h3 class="card-title-text"><?= htmlspecialchars($app['title']) ?></h3>
                            <span class="badge-serial"><?= htmlspecialchars($app['serial_number']) ?></span>
                        </div>

                        <div class="card-body-flex">
                            <div class="data-row">
                                <span class="label"><i class="fa-solid <?= $icon ?>"></i> نوع الرسوم</span>
                                <span class="value"><?= $paymentType ?></span>
                            </div>

                            <?php if (!$isInitial && !empty($app['calculated_size'])): ?>
                                <div class="data-row">
                                    <span class="label"><i class="fa-solid fa-chart-pie"></i> حجم العينة المُسجل</span>
                                    <span class="value"><?= htmlspecialchars($app['calculated_size']) ?> مشارك</span>
                                </div>
                            <?php endif; ?>

                            <div class="amount-box">
                                <span class="amount-label">المبلغ المطلوب:</span>
                                <span class="amount-display"><?= number_format($amount, 2) ?> <small>ج.م</small></span>
                            </div>
                        </div>

                        <a href="../payment/checkout.php?app_id=<?= $app['id'] ?>" class="btn-pay" style="text-decoration: none; text-align: center; justify-content: center;">
                            <i class="fa-regular fa-credit-card"></i> إتمام الدفع عبر Paymob
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>