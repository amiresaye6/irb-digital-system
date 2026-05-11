<?php
// Require the main initialization file (which handles sessions, env, DB, and Auth)
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . '/../../includes/pagination.php';

// Secure the page
Auth::checkRole(['student']);

// Initialize Database
$db = new Database();
$conn = $db->getconn();

$userData = Auth::user();
$student_id = $userData['id'];

// Securely fetch applications using prepared statements
$stmt = $conn->prepare("SELECT id, serial_number, title, principal_investigator, current_stage, created_at, updated_at FROM applications WHERE student_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stageLabels = [
    'pending_admin' => ['مراجعة أولية', 'fa-hourglass-half', 'pending'],
    'awaiting_initial_payment' => ['بانتظار الدفع', 'fa-credit-card', 'pending'],
    'awaiting_sample_calc' => ['حساب العينة', 'fa-calculator', 'pending'],
    'awaiting_sample_payment' => ['دفع العينة', 'fa-credit-card', 'pending'],
    'under_review' => ['قيد المراجعة', 'fa-microscope', 'pending'],
    'approved_by_reviewer' => ['مقبول من المراجع', 'fa-user-check', 'approved'],
    'approved' => ['معتمد نهائياً', 'fa-circle-check', 'approved'],
    'rejected' => ['مرفوض', 'fa-circle-xmark', 'rejected'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | النظام الرقمي</title>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/student_dashboard.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">

        <div class="welcome-banner">
            <div class="welcome-content">
                <div class="user-avatar-wrapper">
                    <div class="user-avatar">
                        <i class="fa-solid fa-user-graduate"></i>
                    </div>
                </div>
                <div class="user-greeting">
                    <span class="greeting-subtitle">مرحباً بك مجدداً</span>
                    <h1 class="greeting-title"><?= htmlspecialchars($userData['full_name'] ?? 'مستخدم') ?></h1>
                    <div class="user-meta">
                        <span class="meta-item"><i class="fa-solid fa-envelope"></i>
                            <?= htmlspecialchars($userData['email'] ?? '') ?></span>
                        <span class="meta-divider">•</span>
                        <span class="meta-item"><i class="fa-solid fa-id-badge"></i> بوابة الطلاب</span>
                    </div>
                </div>
            </div>
            <div class="welcome-action">
                <a href="apply.php" class="btn-action"  style="padding: 12px 24px; font-size: 1rem; text-decoration: none;">
                    <i class="fa-solid fa-plus-circle"></i> تقديم بحث جديد
                </a>
            </div>
        </div>

        <h2 class="page-title"><i class="fa-solid fa-layer-group"></i> طلباتي البحثية الأخيرة</h2>
        <p class="page-subtitle">نظرة عامة على نشاطك ومتابعة سريعة لأحدث طلبات البحث</p>

        <div class="toolbar-card">
            <div class="toolbar-meta">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث والتصفية</h3>
                <button type="button" id="resetFilters" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> إعادة
                    ضبط</button>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="searchApplications"><i class="fa-solid fa-magnifying-glass"></i> البحث
                    السريع</label>
                <input type="text" id="searchApplications" class="search-input"
                    placeholder="ابحث برقم الطلب أو العنوان...">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="statusFilter"><i class="fa-solid fa-filter"></i> الحالة</label>
                <select id="statusFilter" class="filter-select irb-select irb-select--compact">
                    <option value="all">الكل</option>
                    <option value="pending">قيد المعالجة</option>
                    <option value="approved">معتمد</option>
                    <option value="rejected">مرفوض</option>
                </select>
            </div>
        </div>

        <div class="results-bar">
            <div class="results-chip"><i class="fa-solid fa-list"></i> <span>إجمالي الطلبات: <strong
                        id="resultsCount"><?= count($applications) ?></strong></span></div>
        </div>

        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="15%">رقم الطلب</th>
                            <th width="35%">عنوان البحث</th>
                            <th width="20%">الباحث الرئيسي</th>
                            <th width="15%">المرحلة الحالية</th>
                            <th width="15%" class="sortable-header">
                                <button type="button" id="dateSortHeader" class="sortable-button"
                                    aria-label="ترتيب حسب تاريخ التقديم">
                                    <span>تاريخ التقديم</span>
                                    <span class="sort-direction" id="dateSortIcon"><i
                                            class="fa-solid fa-arrow-down-wide-short"></i></span>
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="applicationsTableBody">
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <i class="fa-solid fa-inbox"></i>
                                        <p class="empty-title">لا توجد طلبات مقدمة</p>
                                        <p class="empty-desc">ابدأ بتقديم بحث جديد من القائمة العلوية.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app):
                                $stageKey = $app['current_stage'];
                                $labelInfo = $stageLabels[$stageKey] ?? ['غير معروف', 'fa-question', 'pending'];
                                $searchBlob = strtolower($app['serial_number'] . ' ' . $app['title'] . ' ' . $app['principal_investigator']);
                                ?>
                                <tr data-search="<?= htmlspecialchars($searchBlob) ?>" data-status="<?= $labelInfo[2] ?>"
                                    data-date="<?= htmlspecialchars($app['created_at']) ?>">
                                    <td data-label="رقم الطلب">
                                        <span class="badge-serial"><?= htmlspecialchars($app['serial_number']) ?></span>
                                    </td>
                                    <td data-label="عنوان البحث">
                                        <div class="app-title-cell"><?= htmlspecialchars($app['title']) ?></div>
                                    </td>
                                    <td data-label="الباحث الرئيسي">
                                        <span
                                            style="font-weight: 600; color: var(--text-muted);"><?= htmlspecialchars($app['principal_investigator']) ?></span>
                                    </td>
                                    <td data-label="المرحلة الحالية">
                                        <span class="status-badge <?= $labelInfo[2] ?>">
                                            <i class="fa-solid <?= $labelInfo[1] ?>"></i> <?= $labelInfo[0] ?>
                                        </span>
                                    </td>
                                    <td data-label="تاريخ التقديم">
                                        <div class="date-cell">
                                            <span><?= htmlspecialchars(irb_format_arabic_date($app['created_at'])) ?></span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="noResultsRow" class="no-results">
                                <td colspan="5">
                                    <i class="fa-solid fa-filter-circle-xmark"></i>
                                    <p class="no-results-title">لا توجد نتائج مطابقة</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php irb_render_table_pagination('dashboardPagination'); ?>
        </div>
    </div>

    <script src="/irb-digital-system/assets/js/irb-table-tools.js"></script>
    <script>
        (function () {
            window.IRBTableTools.init({
                searchInputId: 'searchApplications', statusFilterId: 'statusFilter', resetButtonId: 'resetFilters',
                sortHeaderId: 'dateSortHeader', sortIconId: 'dateSortIcon',
                resultsCountId: 'resultsCount', tableBodyId: 'applicationsTableBody', noResultsRowId: 'noResultsRow',
                paginationContainerId: 'dashboardPagination', pageSize: 10, defaultSort: 'desc',
            });
        })();
    </script>
</body>

</html>