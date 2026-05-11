<?php
// Utilize init.php to handle sessions, env, and DB autoloading
require_once __DIR__ . '/../../init.php';
Auth::checkRole(['student']);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: student_researches.php");
    exit;
}

require_once __DIR__ . '/../../classes/Applications.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';

$appObj = new Applications();
$student_id = $_SESSION['user_id'];
$app_id = intval($_GET['id']);
$app = $appObj->getApplicationFullDetails($app_id, $student_id);

if (!$app) {
    // Redirecting to the standard 404 page for a unified experience
    http_response_code(404);
    header("Location: /irb-digital-system/404.php");
    exit;
}

$documents = $appObj->getApplicationDocuments($app_id);
$feedback = $appObj->getReviewerFeedback($app_id);
$sample = $appObj->getSampleSize($app_id);
$needsMod = $appObj->hasNeedsModification($app_id);
$keywords = $appObj->getApplicationKeywords($app_id);

$coInvestigators = [];
if (!empty($app['co_investigators'])) {
    $decoded = json_decode($app['co_investigators'], true);
    if (is_array($decoded))
        $coInvestigators = $decoded;
}

$stageOrder = ['pending_admin', 'awaiting_initial_payment', 'awaiting_sample_calc', 'awaiting_sample_payment', 'under_review', 'approved_by_reviewer', 'approved'];
$stageNames = ['تقديم الطلب', 'المراجعة الأولية', 'حساب العينة', 'دفع العينة', 'المراجعة السرية', 'موافقة المراجع', 'الاعتماد النهائي'];
$stageIcons = ['fa-file-circle-plus', 'fa-magnifying-glass', 'fa-calculator', 'fa-credit-card', 'fa-microscope', 'fa-user-check', 'fa-certificate'];

$currentIdx = array_search($app['current_stage'], $stageOrder);
if ($currentIdx === false)
    $currentIdx = ($app['current_stage'] === 'rejected') ? -1 : 0;
$isRejected = ($app['current_stage'] === 'rejected');

$docLabels = [
    'research' => ['ملف البحث', 'fa-file-lines', '#2c3e50'],
    'protocol' => ['بروتوكول البحث', 'fa-file-medical', '#2c3e50'],
    'conflict_of_interest' => ['إقرار تعارض المصالح', 'fa-handshake-angle', '#e67e22'],
    'irb_checklist' => ['قائمة فحص IRB', 'fa-list-check', '#1abc9c'],
    'pi_consent' => ['موافقة الباحث الرئيسي', 'fa-user-pen', '#3498db'],
    'patient_consent' => ['نموذج موافقة المرضى', 'fa-clipboard-user', '#9b59b6'],
    'photos_biopsies_consent' => ['موافقة الصور والعينات', 'fa-camera', '#e74c3c'],
    'protocol_review_app' => ['نموذج مراجعة البروتوكول', 'fa-file-shield', '#16a085'],
];

$success_msg = $_GET['success'] ?? null;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل البحث - <?= htmlspecialchars($app['serial_number']) ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/student_view_application.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-file-circle-check"></i> تفاصيل البحث</h2>
        <p class="page-subtitle">عرض بيانات البحث ومتابعة مسار التقدم</p>

        <?php if ($success_msg === '1'): ?>
            <div class="alert-success"><i class="fa-solid fa-circle-check"></i> تم تحديث المستندات بنجاح!</div>
        <?php endif; ?>

        <?php if ($app['current_stage'] === 'approved'): ?>
            <div class="approved-banner">
                <i class="fa-solid fa-certificate"></i>
                <div>
                    <div style="font-size:1.05rem">تم الاعتماد النهائي</div>
                    <div style="font-size:0.85rem;opacity:0.9;font-weight:500">هذا البحث حاصل على موافقة IRB النهائية.</div>
                </div>
            </div>
        <?php elseif ($isRejected): ?>
            <div class="rejected-banner">
                <i class="fa-solid fa-ban"></i>
                <div>
                    <div style="font-size:1.05rem">تم رفض البحث</div>
                    <div style="font-size:0.85rem;opacity:0.9;font-weight:500">يرجى مراجعة أسباب الرفض في قسم ملاحظات
                        المراجعين.</div>
                </div>
            </div>
        <?php elseif ($needsMod): ?>
            <div class="mod-banner">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <div style="font-size:1.05rem">بحثك يحتاج إلى تعديلات</div>
                    <div style="font-size:0.85rem;opacity:0.9;font-weight:500">تم إرسال ملاحظات من المراجعين. يرجى تحديث
                        المستندات.</div>
                </div>
                <a href="update_application.php?id=<?= $app_id ?>"><i class="fa-solid fa-pen-to-square"></i> تحديث
                    المستندات</a>
            </div>
        <?php endif; ?>

        <div class="card progress-card">
            <div class="card-header"><i class="fa-solid fa-route"></i>
                <h3>مسار العمل والتقدم</h3>
            </div>
            <?php
            $totalSteps = count($stageOrder);
            if ($isRejected) {
                $filledPercent = 0;
            } elseif ($currentIdx >= 0) {
                $filledPercent = ($currentIdx / max($totalSteps - 1, 1)) * 100;
            } else {
                $filledPercent = 0;
            }
            ?>
            <div class="progress-track" style="--progress-percent: <?= $filledPercent ?>%;">
                <div class="progress-line-filled"></div>
                <?php
                for ($i = 0; $i < $totalSteps; $i++):
                    $stepClass = '';
                    if ($isRejected) {
                        if ($i < $currentIdx && $currentIdx >= 0)
                            $stepClass = 'completed';
                        elseif ($i === $currentIdx)
                            $stepClass = 'rejected';
                    } else {
                        if ($i < $currentIdx)
                            $stepClass = 'completed';
                        elseif ($i === $currentIdx)
                            $stepClass = 'active';
                    }
                    ?>
                    <div class="progress-step <?= $stepClass ?>">
                        <div class="step-circle"><i class="fa-solid <?= $stageIcons[$i] ?>"></i></div>
                        <div class="step-label"><?= $stageNames[$i] ?></div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-clipboard-list"></i>
                <h3>بيانات البحث</h3>
            </div>
            <div class="summary-grid">
                <div class="info-group">
                    <span class="info-label">رقم الملف</span>
                    <span class="badge-serial"><?= htmlspecialchars($app['serial_number']) ?></span>
                </div>
                <div class="info-group">
                    <span class="info-label">تاريخ التقديم</span>
                    <div class="info-value"><i class="fa-regular fa-calendar" style="color:var(--accent-base)"></i>
                        <?= htmlspecialchars(irb_format_arabic_date($app['created_at'])) ?></div>
                </div>
                <div class="info-group wide-group">
                    <span class="info-label">عنوان البحث</span>
                    <div class="info-value"><i class="fa-solid fa-book" style="color:var(--accent-base)"></i>
                        <?= htmlspecialchars($app['title']) ?></div>
                </div>
                <div class="info-group">
                    <span class="info-label">الكلمات المفتاحية</span>
                    <div class="info-value">
                        <ul class="details-list">
                            <?php foreach ($keywords as $keyword): ?>
                                <li><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($keyword) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <div class="info-group">
                    <span class="info-label">الباحث الرئيسي</span>
                    <div class="info-value"><i class="fa-solid fa-user-doctor" style="color:var(--primary-base)"></i>
                        <?= htmlspecialchars($app['principal_investigator']) ?></div>
                </div>
                <div class="info-group">
                    <span class="info-label">الكلية / القسم</span>
                    <div class="info-value"><i class="fa-solid fa-building-columns"
                            style="color:var(--primary-base)"></i>
                        <?= !empty($app['faculty']) ? htmlspecialchars($app['faculty']) : 'غير متوفر' ?> —
                        <?= !empty($app['department']) ? htmlspecialchars($app['department']) : '' ?></div>
                </div>

                <?php if ($sample): ?>
                    <div class="info-group">
                        <span class="info-label">حجم العينة</span>
                        <div class="info-value"><i class="fa-solid fa-chart-pie" style="color:var(--accent-base)"></i>
                            <?= htmlspecialchars($sample['calculated_size']) ?></div>
                    </div>
                <?php endif; ?>

                <div class="info-group wide-group">
                    <span class="info-label">الباحثون المشاركون</span>
                    <?php if (!empty($coInvestigators)): ?>
                        <ul class="details-list">
                            <?php foreach ($coInvestigators as $ci): ?>
                                <li><i class="fa-solid fa-user"></i> <?= htmlspecialchars($ci) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="details-empty">لا يوجد باحثون مشاركون</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-folder-open"></i>
                <h3>المستندات المرفقة (<?= count($documents) ?>)</h3>
            </div>
            <?php if (empty($documents)): ?>
                <div class="no-docs"><i class="fa-solid fa-file-circle-xmark"></i>
                    <p>لا توجد مستندات مرفقة</p>
                </div>
            <?php else: ?>
                <div class="docs-grid">
                    <?php foreach ($documents as $doc):
                        $type = $doc['document_type'];
                        $label = $docLabels[$type] ?? [$type, 'fa-file', '#7f8c8d'];
                        ?>
                        <div class="doc-card">
                            <div class="doc-icon" style="background:<?= $label[2] ?>"><i class="fa-solid <?= $label[1] ?>"></i>
                            </div>
                            <div class="doc-info">
                                <div class="doc-name"><?= htmlspecialchars($label[0]) ?></div>
                                <div class="doc-actions">
                                    <a href="/irb-digital-system/<?= htmlspecialchars($doc['file_path']) ?>" target="_blank"
                                        class="doc-btn"><i class="fa-solid fa-eye"></i> عرض</a>
                                    <a href="/irb-digital-system/<?= htmlspecialchars($doc['file_path']) ?>" download
                                        class="doc-btn"><i class="fa-solid fa-download"></i> تحميل</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($feedback)): ?>
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-comments"></i>
                    <h3>ملاحظات المراجعين</h3>
                </div>
                <?php foreach ($feedback as $fb):
                    if (empty($fb['comment']))
                        continue;
                    $decBadge = match ($fb['decision']) {
                        'approved' => ['مقبول', 'fa-check-double', 'approved'],
                        'rejected' => ['مرفوض', 'fa-xmark', 'rejected'],
                        'needs_modification' => ['يحتاج تعديل', 'fa-pen', 'needs_modification'],
                        default => ['قيد المراجعة', 'fa-hourglass-half', 'pending'],
                    };
                    ?>
                    <div class="feedback-item dec-<?= $fb['decision'] ?>">
                        <div class="feedback-meta">
                            <span class="feedback-reviewer"><i class="fa-solid fa-user-secret"></i>
                                <?= htmlspecialchars($fb['reviewer_label']) ?></span>
                            <span class="feedback-badge <?= $decBadge[2] ?>"><i class="fa-solid <?= $decBadge[1] ?>"></i>
                                <?= $decBadge[0] ?></span>
                        </div>
                        <div class="feedback-text"><?= nl2br(htmlspecialchars($fb['comment'])) ?></div>
                        <?php if (!empty($fb['comment_date'])): ?>
                            <div class="feedback-date"><i class="fa-regular fa-clock"></i>
                                <?= htmlspecialchars(irb_format_arabic_date($fb['comment_date'])) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="action-area">
                <a href="student_researches.php" class="btn-secondary"><i class="fa-solid fa-arrow-right"></i> العودة
                    للقائمة</a>
                <?php if ($needsMod && !in_array($app['current_stage'], ['approved', 'rejected', 'approved_by_reviewer'])): ?>
                    <a href="update_application.php?id=<?= $app_id ?>" class="btn-primary"><i
                            class="fa-solid fa-pen-to-square" style="text-decoration: none;"></i> تحديث البحث</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>