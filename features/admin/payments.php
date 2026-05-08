<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_once __DIR__ . "/../../classes/Auth.php";

Auth::checkRole(['manager', 'super_admin']);
$is_super_admin = ($_SESSION['role'] === 'super_admin');
$db = new Database();

// Join payments with applications and users to get the full picture
$sql = "
    SELECT 
        p.*, 
        a.serial_number, 
        a.title,
        u.full_name AS student_name
    FROM payments p
    JOIN applications a ON p.application_id = a.id
    JOIN users u ON a.student_id = u.id
    ORDER BY p.created_at DESC
";

$allPayments = $db->getconn()->query($sql)->fetch_all(MYSQLI_ASSOC);

// Calculate Quick Stats for the Dashboard
$totalRevenue = 0;
$completedCount = 0;
$pendingCount = 0;
$failedCount = 0;

foreach ($allPayments as $pay) {
    if ($pay['status'] === 'completed') {
        $totalRevenue += $pay['amount'];
        $completedCount++;
    } elseif ($pay['status'] === 'pending') {
        $pendingCount++;
    } elseif ($pay['status'] === 'failed' || $pay['status'] === 'rejected') {
        $failedCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المدفوعات | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/SuperAdmin/admin-payments.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <div class="page-header">
            <h2 class="page-title"><i class="fa-solid fa-file-invoice-dollar"></i> إدارة المدفوعات</h2>
            <p class="page-subtitle">الإشراف المالي ومتابعة مدفوعات الباحثين (Admin View)</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon icon-revenue"><i class="fa-solid fa-vault"></i></div>
                <div class="stat-info">
                    <h4>إجمالي الإيرادات المكتملة</h4>
                    <div class="value"><?= number_format($totalRevenue, 2) ?> <small style="font-size:1rem;">ج.م</small>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-pending"><i class="fa-solid fa-hourglass-half"></i></div>
                <div class="stat-info">
                    <h4>عمليات قيد الانتظار</h4>
                    <div class="value"><?= $pendingCount ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-failed"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div class="stat-info">
                    <h4>عمليات فاشلة / ملغاة</h4>
                    <div class="value"><?= $failedCount ?></div>
                </div>
            </div>
        </div>

        <div class="toolbar-card">
            <div class="toolbar-meta">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث والتصفية السريعة</h3>
                <button type="button" id="resetFilters" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> إعادة
                    ضبط</button>
            </div>
            <div class="filter-group">
                <label class="filter-label" for="searchPayments"><i class="fa-solid fa-magnifying-glass"></i> البحث
                    العام</label>
                <input type="text" id="searchPayments" class="search-input"
                    placeholder="اسم الباحث، رقم البحث، أو المرجع...">
            </div>
            <div class="filter-group">
                <label class="filter-label" for="statusFilter"><i class="fa-solid fa-filter"></i> حالة الدفع</label>
                <select id="statusFilter" class="filter-select irb-select irb-select--compact">
                    <option value="all">الكل</option>
                    <option value="approved">مكتمل</option>
                    <option value="pending">قيد الانتظار</option>
                    <option value="rejected">فشل</option>
                </select>
            </div>
        </div>

        <div class="results-bar">
            <div class="results-chip"><i class="fa-solid fa-list"></i> <span>إجمالي السجلات: <strong
                        id="resultsCount"><?= count($allPayments) ?></strong></span></div>
        </div>

        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="20%">الباحث (Student)</th>
                            <th width="15%">رقم البحث</th>
                            <th width="12%">نوع الرسوم</th>
                            <th width="12%">المبلغ</th>
                            <th width="15%">المرجع (Paymob)</th>
                            <th width="12%">الحالة</th>
                            <th width="14%" class="sortable-header">
                                <button type="button" id="dateSortHeader" class="sortable-button"
                                    aria-label="ترتيب حسب تاريخ العملية">
                                    <span>تاريخ العملية</span>
                                    <span class="sort-direction" id="dateSortIcon"><i
                                            class="fa-solid fa-arrow-down-wide-short"></i></span>
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="paymentsTableBody">
                        <?php if (empty($allPayments)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="no-results-state">
                                        <i class="fa-solid fa-folder-open"></i>
                                        <p class="empty-title">لا توجد أي سجلات دفع</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($allPayments as $row):
                                $phaseName = ($row['phase'] === 'initial') ? 'رسوم التقديم' : 'مراجعة العينة';
                                $dateVal = $row['paid_at'] ? $row['paid_at'] : $row['created_at'];

                                // Map DB status to UI Filter Classes
                                if ($row['status'] === 'completed') {
                                    $uiStatus = 'approved';
                                    $icon = 'fa-check';
                                    $label = 'مكتمل';
                                } elseif ($row['status'] === 'pending') {
                                    $uiStatus = 'pending';
                                    $icon = 'fa-clock';
                                    $label = 'انتظار';
                                } else {
                                    $uiStatus = 'rejected';
                                    $icon = 'fa-xmark';
                                    $label = 'فشل';
                                }

                                $searchBlob = strtolower($row['student_name'] . ' ' . $row['serial_number'] . ' ' . $row['gateway_transaction_id']);
                                ?>
                                <tr data-search="<?= htmlspecialchars($searchBlob) ?>" data-status="<?= $uiStatus ?>"
                                    data-date="<?= htmlspecialchars($dateVal) ?>">
                                    <td data-label="الباحث (Student)">
                                        <div class="student-name"><i class="fa-solid fa-user-graduate"></i>
                                            <?= htmlspecialchars($row['student_name']) ?></div>
                                    </td>
                                    <td data-label="رقم البحث">
                                        <span class="badge-serial"><?= htmlspecialchars($row['serial_number']) ?></span>
                                    </td>
                                    <td data-label="نوع الرسوم">
                                        <span class="phase-badge"><?= $phaseName ?></span>
                                    </td>
                                    <td data-label="المبلغ" class="amount-text">
                                        <?= number_format($row['amount'], 2) ?> ج.م
                                    </td>
                                    <td data-label="المرجع (Paymob)" dir="ltr" style="text-align: left;">
                                        <?php if ($row['gateway_transaction_id']): ?>
                                            <span
                                                class="transaction-id"><?= htmlspecialchars($row['gateway_transaction_id']) ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--border-dark);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="الحالة">
                                        <span class="status-badge <?= $uiStatus ?>"><i class="fa-solid <?= $icon ?>"></i>
                                            <?= $label ?></span>
                                    </td>
                                    <td data-label="تاريخ العملية">
                                        <div class="date-cell">
                                            <span><?= htmlspecialchars(irb_format_arabic_date($dateVal)) ?></span>
                                            <small><i class="fa-regular fa-clock"></i>
                                                <?= htmlspecialchars(irb_format_arabic_time($dateVal)) ?></small>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="noResultsRow" class="no-results">
                                <td colspan="7">
                                    <i class="fa-solid fa-filter-circle-xmark"></i>
                                    <p class="no-results-title">لا توجد مدفوعات مطابقة للبحث</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php irb_render_table_pagination('paymentsPagination'); ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/irb-digital-system/assets/js/irb-table-tools.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.IRBTableTools) {
                window.IRBTableTools.init({
                    searchInputId: 'searchPayments',
                    statusFilterId: 'statusFilter',
                    resetButtonId: 'resetFilters',
                    sortHeaderId: 'dateSortHeader',
                    sortIconId: 'dateSortIcon',
                    resultsCountId: 'resultsCount',
                    tableBodyId: 'paymentsTableBody',
                    noResultsRowId: 'noResultsRow',
                    paginationContainerId: 'paymentsPagination',
                    pageSize: 15,
                    defaultSort: 'desc'
                });
            }
        });
    </script>
</body>

</html>