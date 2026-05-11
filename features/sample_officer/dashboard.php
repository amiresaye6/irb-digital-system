<?php
require_once __DIR__ . '/../../init.php';
Auth::checkRole(['sample_officer']);

require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . '/../../includes/pagination.php';

$db = new Database();
$conn = $db->getconn();
$user = Auth::user();
$officer_id = $user['id'];

// 1. Get Statistics
$statPending = 0;
$statCompleted = 0;

// Count Pending Applications (Safe: no user input)
$resPending = $conn->query("SELECT COUNT(*) as cnt FROM applications WHERE current_stage = 'awaiting_sample_calc'");
if ($resPending) {
    $statPending = $resPending->fetch_assoc()['cnt'];
}

// Count Applications completed by THIS specific officer (Safe: ID cast to integer or escaped)
$officer_id_esc = (int) $officer_id;
$resComp = $conn->query("SELECT COUNT(*) as cnt FROM sample_sizes WHERE sampler_id = $officer_id_esc");
if ($resComp) {
    $statCompleted = $resComp->fetch_assoc()['cnt'];
}

// 2. Fetch Active Queue (Safe: no user input)
$query = "SELECT id, serial_number, title, created_at, current_stage 
          FROM applications 
          WHERE current_stage = 'awaiting_sample_calc' 
          ORDER BY created_at ASC";
$result = $conn->query($query);
$applications = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إحصائيات وطابور العينات</title>

    <!-- External Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- External Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/sampler/queue_dashboard.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-chart-bar"></i> إحصائيات وطابور العينات</h2>
        <p class="page-subtitle">نظرة عامة على أدائك والملفات بانتظار التقييم الفني</p>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <i class="fa-solid fa-check-circle"></i> <?= $_SESSION['success']; ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon pending"><i class="fa-solid fa-hourglass-half"></i></div>
                <div class="stat-info">
                    <h4>ملفات بانتظار الحساب</h4>
                    <span><?= number_format($statPending) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon completed"><i class="fa-solid fa-check-double"></i></div>
                <div class="stat-info">
                    <h4>عينات قمت بحسابها بنجاح</h4>
                    <span><?= number_format($statCompleted) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon total"><i class="fa-solid fa-file-invoice"></i></div>
                <div class="stat-info">
                    <h4>إجمالي العينات المنجزة للجنة</h4>
                    <span><?= number_format($statPending + $statCompleted) ?></span>
                </div>
            </div>
        </div>

        <!-- Toolbar Section -->
        <div class="toolbar-card">
            <div class="toolbar-meta" style="grid-column:1/-1;">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث في الطابور الحالي</h3>
                <button type="button" id="resetFilters" class="btn-reset">
                    <i class="fa-solid fa-rotate-left"></i> إعادة ضبط
                </button>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="searchApplications">
                    <i class="fa-solid fa-magnifying-glass"></i> ابحث برقم الملف أو العنوان
                </label>
                <input type="text" id="searchApplications" class="search-input" placeholder="اكتب للبحث...">
            </div>

            <select id="statusFilter" style="display:none;">
                <option value="all">الكل</option>
            </select>
        </div>

        <div class="results-bar">
            <div class="results-chip">
                <i class="fa-solid fa-list"></i>
                <span>عدد الملفات المعلقة: <strong id="resultsCount"><?= count($applications) ?></strong></span>
            </div>
        </div>

        <!-- Data Table (Cards on Mobile) -->
        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="15%">رقم الملف</th>
                            <th width="40%">عنوان البحث</th>
                            <th width="20%">تاريخ وتوقيت التقديم</th>
                            <th width="10%" style="display:none;" id="dateSortHeader"><span id="dateSortIcon"></span>
                            </th>
                            <th width="15%">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="applicationsTableBody">
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="4">
                                    <div style="text-align:center; padding:40px; color:var(--text-muted);">
                                        <i class="fa-solid fa-check-double"
                                            style="font-size:3rem; opacity:0.5; margin-bottom:10px;"></i>
                                        <p style="font-weight:700;font-size:1.1rem;">أنت بطل! جميع العينات تم حسابها بنجاح.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app):
                                $searchBlob = strtolower($app['serial_number'] . ' ' . $app['title']);
                                ?>
                                <tr data-search="<?= htmlspecialchars($searchBlob) ?>" data-status="all"
                                    data-date="<?= htmlspecialchars($app['created_at']) ?>">
                                    <td data-label="رقم الملف">
                                        <span class="badge-serial"><?= htmlspecialchars($app['serial_number']) ?></span>
                                    </td>
                                    <td data-label="عنوان البحث" style="font-weight:700;">
                                        <?= htmlspecialchars($app['title']) ?>
                                    </td>
                                    <td data-label="تاريخ وتوقيت التقديم">
                                        <div class="date-cell">
                                            <span><?= htmlspecialchars(irb_format_arabic_date($app['created_at'])) ?></span>
                                            <small><i class="fa-regular fa-clock"></i>
                                                <?= htmlspecialchars(irb_format_arabic_time($app['created_at'])) ?></small>
                                        </div>
                                    </td>
                                    <td data-label="الإجراءات">
                                        <a href="process_application.php?id=<?= $app['id'] ?>" class="btn-action" style="text-decoration: none;">
                                            <i class="fa-solid fa-calculator"></i> معالجة 
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Hidden Row for No Results -->
                            <tr id="noResultsRow" class="no-results">
                                <td colspan="4">
                                    <i class="fa-solid fa-filter-circle-xmark" style="font-size:2rem;"></i>
                                    <p style="font-weight:800;">لا توجد نتائج مطابقة</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php irb_render_table_pagination('applicationsPagination'); ?>
        </div>
    </div>

    <script src="/irb-digital-system/assets/js/irb-table-tools.js"></script>
    <script>
        (function () {
            window.IRBTableTools.init({
                searchInputId: 'searchApplications',
                statusFilterId: 'statusFilter',
                resetButtonId: 'resetFilters',
                sortHeaderId: 'dateSortHeader',
                sortIconId: 'dateSortIcon',
                resultsCountId: 'resultsCount',
                tableBodyId: 'applicationsTableBody',
                noResultsRowId: 'noResultsRow',
                paginationContainerId: 'applicationsPagination',
                pageSize: 10,
                defaultSort: 'asc',
            });
        })();
    </script>
</body>

</html>