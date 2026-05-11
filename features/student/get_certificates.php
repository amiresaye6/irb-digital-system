<?php
// Require the main initialization file (handles sessions, env, DB, Auth)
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

// Securely fetch certificates using prepared statements to prevent SQL Injection
$stmt = $conn->prepare("SELECT * FROM certificates WHERE student_id = ? ORDER BY issued_at DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$certificates = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>شهاداتي | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/student_certificates.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-certificate"></i> شهاداتي</h2>
        <p class="page-subtitle">عرض وتحميل جميع شهادات اعتماد IRB الخاصة بك</p>

        <!-- Consistent Toolbar -->
        <div class="toolbar-card">
            <div class="toolbar-meta">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث والتصفية</h3>
                <button type="button" id="resetFilters" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> إعادة
                    ضبط</button>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="searchCertificates"><i class="fa-solid fa-magnifying-glass"></i> البحث
                    السريع</label>
                <input type="text" id="searchCertificates" class="search-input"
                    placeholder="ابحث برقم الشهادة أو اسم الباحث...">
            </div>

            <!-- Hidden filter required by JS logic (Since all are "approved") -->
            <select id="statusFilter" class="filter-select irb-select irb-select--compact" style="display: none;">
                <option value="all">الكل</option>
                <option value="approved">معتمدة</option>
            </select>
        </div>

        <!-- Consistent Results Bar -->
        <div class="results-bar">
            <div class="results-chip"><i class="fa-solid fa-list"></i> <span>عدد الشهادات: <strong
                        id="resultsCount"><?= count($certificates) ?></strong></span></div>
        </div>

        <!-- Consistent Data Card & Table -->
        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="20%">رقم الشهادة</th>
                            <th width="30%">اسم الباحث</th>
                            <th width="20%" class="sortable-header">
                                <button type="button" id="dateSortHeader" class="sortable-button"
                                    aria-label="ترتيب حسب تاريخ الإصدار">
                                    <span>تاريخ الإصدار</span>
                                    <span class="sort-direction" id="dateSortIcon"><i
                                            class="fa-solid fa-arrow-down-wide-short"></i></span>
                                </button>
                            </th>
                            <th width="10%">الحالة</th>
                            <th width="20%">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="certificatesTableBody">
                        <?php if (empty($certificates)): ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <i class="fa-solid fa-folder-open"></i>
                                        <p class="empty-title">لا توجد شهادات حتى الآن</p>
                                        <p class="empty-desc">سيتم إصدار الشهادات هنا بعد اعتماد الأبحاث الخاصة بك نهائياً.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($certificates as $cert):
                                $searchBlob = strtolower($cert['certificate_number'] . ' ' . $cert['issued_to_name']);
                                ?>
                                <tr data-search="<?= htmlspecialchars($searchBlob) ?>" data-status="approved"
                                    data-date="<?= htmlspecialchars($cert['issued_at']) ?>">
                                    <td data-label="رقم الشهادة">
                                        <span class="badge-serial"><?= htmlspecialchars($cert['certificate_number']) ?></span>
                                    </td>
                                    <td data-label="اسم الباحث">
                                        <div class="app-title-cell">
                                            <?= htmlspecialchars($cert['issued_to_name'] ?? 'غير متوفر') ?></div>
                                    </td>
                                    <td data-label="تاريخ الإصدار">
                                        <div class="date-cell">
                                            <span><?= htmlspecialchars(irb_format_arabic_date($cert['issued_at'])) ?></span>
                                            <small><i class="fa-regular fa-clock"></i>
                                                <?= htmlspecialchars(irb_format_arabic_time($cert['issued_at'])) ?></small>
                                        </div>
                                    </td>
                                    <td data-label="الحالة">
                                        <span class="status-badge approved"><i class="fa-solid fa-check"></i> معتمدة</span>
                                    </td>
                                    <td data-label="الإجراءات">
                                        <a href="/irb-digital-system/features/manager/view_certificate.php?app_id=<?= $cert['application_id'] ?>"
                                            class="btn-action" style="text-decoration: none;">
                                            <i class="fa-solid fa-eye"></i> عرض
                                        </a>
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
            <?php irb_render_table_pagination('certificatesPagination'); ?>
        </div>
    </div>

    <!-- Interactive Scripts -->
    <script src="/irb-digital-system/assets/js/irb-table-tools.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.IRBTableTools) {
                window.IRBTableTools.init({
                    searchInputId: 'searchCertificates',
                    statusFilterId: 'statusFilter',
                    resetButtonId: 'resetFilters',
                    sortHeaderId: 'dateSortHeader',
                    sortIconId: 'dateSortIcon',
                    resultsCountId: 'resultsCount',
                    tableBodyId: 'certificatesTableBody',
                    noResultsRowId: 'noResultsRow',
                    paginationContainerId: 'certificatesPagination',
                    pageSize: 10,
                    defaultSort: 'desc',
                });
            }
        });
    </script>
</body>

</html>