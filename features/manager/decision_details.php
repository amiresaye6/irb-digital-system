<?php
require_once __DIR__ . "/../../init.php";
require_once __DIR__ . "/../../includes/irb_helpers.php";
require_once __DIR__ . "/../../classes/Database.php";
require_once __DIR__ . "/../../classes/Auth.php";

Auth::checkRole(['manager', 'super_admin']);

$statusMap = [
    'approved' => [
        'text' => 'موصى بالموافقة',
        'class' => 'decision-approved',
        'icon' => 'fa-check-circle',
        'color' => '#1abc9c'
    ],
    'needs_modification' => [
        'text' => 'تعديلات طفيفة',
        'class' => 'decision-needs-modification',
        'icon' => 'fa-exclamation-circle',
        'color' => '#f1c40f'
    ],
    'rejected' => [
        'text' => 'رفض مقترح',
        'class' => 'decision-rejected',
        'icon' => 'fa-times-circle',
        'color' => '#e74c3c'
    ],
    'pending' => [
        'text' => 'قيد الانتظار',
        'class' => 'decision-pending',
        'icon' => 'fa-hourglass-half',
        'color' => '#95a5a6'
    ]
];

$review = null;
$comments_result = null;

if (isset($_GET['id'])) {
    $review_id = (int)$_GET['id'];
    $db = new Database();
    $conn = $db->getconn();
    $sql = "SELECT r.*, a.title, a.serial_number, a.current_stage, a.created_at as app_created_at, u.full_name as student_name 
            FROM reviews r
            JOIN applications a ON r.application_id = a.id
            JOIN users u ON a.student_id = u.id
            WHERE r.id = $review_id";

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $review = $result->fetch_assoc();
        $comments_sql = "SELECT comment, created_at FROM review_comments WHERE review_id = $review_id ORDER BY created_at DESC";
        $comments_result = $conn->query($comments_sql);
    }
}

// Fallback translation if helper is missing
if (!function_exists('irb_get_stage_translation')) {
    function irb_get_stage_translation($stage) {
        $stages = [
            'submitted'             => 'تم التقديم',
            'under_initial_review'  => 'قيد المراجعة المبدئية',
            'under_review'          => 'قيد المراجعة العلمية',
            'approved_by_reviewer'  => 'تم التوصية بالموافقة',
            'needs_modification'    => 'بانتظار تعديلات الباحث',
            'approved'              => 'تم الاعتماد النهائي',
            'rejected'              => 'مرفوض نهائياً'
        ];
        return $stages[$stage] ?? $stage;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل القرار | IRB Digital System</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/decision-details.css?v=<?= time() ?>">
    <style>
        body { background: #fdfdfe; margin: 0; padding: 0; }
        .decision-details-page { margin-right: 260px; min-height: 100vh; padding: 40px; position: relative; z-index: 1; }
        @media (max-width: 1000px) { .decision-details-page { margin-right: 0; padding: 20px; } }

        /* Specific fix for Certificate Button */
        .btn-certificate-view {
            background: var(--btn-primary-gradient);
            color: white !important;
            padding: 8px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            box-shadow: 0 4px 12px rgba(26, 188, 156, 0.2);
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-certificate-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 188, 156, 0.3);
            filter: brightness(1.1);
        }
        .approved-badge-wrap p { margin-bottom: 5px; font-weight: 800; color: var(--primary-dark); }
    </style>
</head>
<body>
<?php include __DIR__ . "/../../includes/sidebar.php"; ?>

<div class="decision-details-page">
    <div class="background-decor">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
    </div>

    <div class="content-wrapper">
        <header class="creative-header">
            <div class="header-main">
                <div class="title-group">
                    <span class="eyebrow">مراجعة اللجنة العلمية</span>
                    <h1>تفاصيل قرار المراجعة</h1>
                </div>
                <a href="dashboard2.php" class="btn-back-creative">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>العودة للوحة التحكم</span>
                </a>
            </div>
        </header>

        <main class="report-container">
            <?php if ($review): ?>
                <div class="report-card main-info-card glass">
                    <div class="card-status-strip <?= $statusMap[$review['decision'] ?? 'pending']['class'] ?>"></div>
                    
                    <div class="card-body">
                        <div class="report-meta">
                            <div class="serial-tag">
                                <i class="fa-solid fa-barcode"></i>
                                <span><?= htmlspecialchars($review['serial_number'] ?? 'N/A') ?></span>
                            </div>
                            <div class="date-tag">
                                <i class="fa-solid fa-calendar-day"></i>
                                <span>
                                    <?php 
                                    $dateStr = $review['app_created_at'] ?? $review['created_at'] ?? null;
                                    echo ($dateStr && strtotime($dateStr) > 0) ? date('Y/m/d', strtotime($dateStr)) : '---';
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="study-title-section">
                            <label>موضوع الدراسة</label>
                            <h2><?= htmlspecialchars($review['title'] ?? 'N/A') ?></h2>
                        </div>

                        <div class="info-grid-creative">
                            <div class="info-box glass">
                                <div class="icon-wrap"><i class="fa-solid fa-user-graduate"></i></div>
                                <div class="text-wrap">
                                    <label>الباحث الرئيسي</label>
                                    <span><?= htmlspecialchars($review['student_name'] ?? 'N/A') ?></span>
                                </div>
                            </div>
                            <div class="info-box glass">
                                <div class="icon-wrap"><i class="fa-solid fa-layer-group"></i></div>
                                <div class="text-wrap">
                                    <label>المرحلة الحالية</label>
                                    <span><?= irb_get_stage_translation($review['current_stage']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="report-grid-layout">
                    <div class="side-column">
                        <div class="report-card decision-summary-card glass">
                            <h3><i class="fa-solid fa-gavel"></i> القرار المتخذ</h3>
                            <?php
                            $decision = $review['decision'] ?? 'pending';
                            $status = $statusMap[$decision] ?? $statusMap['approved'];
                            ?>
                            <div class="decision-indicator <?= $status['class'] ?>">
                                <div class="status-icon"><i class="fa-solid <?= $status['icon'] ?>"></i></div>
                                <div class="status-text">
                                    <strong><?= $status['text'] ?></strong>
                                    <span>بناءً على مراجعة اللجنة</span>
                                </div>
                            </div>

                            <div class="decision-footer">
                                <?php if ($review['current_stage'] === 'approved_by_reviewer'): ?>
                                    <div class="action-buttons-stack">
                                        <a href="process_decision.php?id=<?= $review_id ?>&action=approve" class="btn-creative btn-approve">
                                            <i class="fa-solid fa-circle-check"></i>
                                            <span>اعتماد القرار نهائياً</span>
                                        </a>
                                        <a href="process_decision.php?id=<?= $review_id ?>&action=return" class="btn-creative btn-return">
                                            <i class="fa-solid fa-rotate-left"></i>
                                            <span>إعادة للمراجع</span>
                                        </a>
                                    </div>
                                <?php elseif ($review['current_stage'] === 'approved'): ?>
                                    <div class="approved-badge-wrap">
                                        <div class="success-blob"></div>
                                        <i class="fa-solid fa-certificate"></i>
                                        <p>تم الاعتماد النهائي</p>
                                        <a href="view_certificate.php?app_id=<?= $review['application_id'] ?>" target="_blank" class="btn-certificate-view" style="background: linear-gradient(135deg, #2c3e50, #1abc9c) !important; color: white !important; padding: 8px 18px !important; border-radius: 10px !important; text-decoration: none !important; font-weight: 800 !important; display: inline-flex !important; align-items: center !important; gap: 8px !important; font-size: 0.85rem !important; box-shadow: 0 4px 12px rgba(26, 188, 156, 0.2) !important; border: none !important; margin-top: 10px !important;">
                                            <i class="fa-solid fa-file-pdf"></i> عرض الشهادة
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="main-column">
                        <div class="report-card comments-card glass">
                            <h3><i class="fa-solid fa-message-dots"></i> ملاحظات وتوصيات المراجعين</h3>
                            <div class="comments-timeline">
                                <?php if ($comments_result && $comments_result->num_rows > 0): ?>
                                    <?php while ($comment_row = $comments_result->fetch_assoc()): ?>
                                        <div class="timeline-item">
                                            <div class="item-header">
                                                <span class="time-stamp"><i class="fa-regular fa-clock"></i> <?= irb_format_arabic_date($comment_row['created_at']) ?></span>
                                            </div>
                                            <div class="item-content">
                                                <p><?= nl2br(htmlspecialchars($comment_row['comment'])) ?></p>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fa-solid fa-comment-slash"></i>
                                        <p>لا توجد ملاحظات مسجلة لهذه الدراسة.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <div class="error-creative glass" style="text-align:center; padding: 80px 20px;">
                    <i class="fa-solid fa-compass-drafting" style="font-size:4rem; color:var(--accent-base); margin-bottom:20px;"></i>
                    <h2>لم يتم العثور على البيانات</h2>
                    <p>عذراً، لا توجد مراجعة مسجلة بهذا الرقم في النظام.</p>
                    <a href="dashboard2.php" class="btn-creative btn-approve" style="max-width:200px; margin:20px auto;">العودة للوحة التحكم</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Creative confirmation logic
    document.querySelectorAll('.btn-approve, .btn-return').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const actionUrl = this.getAttribute('href');
            const actionText = this.querySelector('span').innerText.trim();

            Swal.fire({
                title: actionText,
                text: `هل تود المضي قدماً في ${actionText}؟`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، قم بذلك',
                cancelButtonText: 'تراجع',
                background: '#fff',
                color: '#2c3e50',
                confirmButtonColor: '#1abc9c',
                cancelButtonColor: '#95a5a6',
                customClass: {
                    popup: 'glass-swal'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(actionUrl)
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire({
                                    title: 'تم بنجاح',
                                    text: data.message || 'تم تحديث حالة القرار بنجاح',
                                    icon: 'success',
                                    confirmButtonColor: '#1abc9c'
                                }).then(() => location.reload());
                            } else {
                                Swal.fire('تنبيه', data.message, 'warning');
                            }
                        })
                        .catch(() => Swal.fire('خطأ', 'حدث خطأ في الاتصال بالخادم', 'error'));
                }
            });
        });
    });
</script>
</body>
</html>