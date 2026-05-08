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

// Securely fetch payment history using prepared statements
$sql = "
    SELECT p.*, a.title, a.serial_number 
    FROM payments p
    JOIN applications a ON p.application_id = a.id
    WHERE a.student_id = ?
    ORDER BY p.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$history = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل المدفوعات | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">
    
    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/payment_history.css">

    <!-- PDF Generation Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    
    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-file-invoice-dollar"></i> سجل المدفوعات</h2>
        <p class="page-subtitle">متابعة كافة الفواتير وعمليات الدفع السابقة لأبحاثك واستخراج الإيصالات</p>

        <!-- Consistent Toolbar -->
        <div class="toolbar-card">
            <div class="toolbar-meta">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث والتصفية</h3>
                <button type="button" id="resetFilters" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> إعادة ضبط</button>
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="searchPayments"><i class="fa-solid fa-magnifying-glass"></i> البحث السريع</label>
                <input type="text" id="searchPayments" class="search-input" placeholder="ابحث برقم الملف أو رقم المعاملة...">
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

        <!-- Consistent Results Bar -->
        <div class="results-bar">
            <div class="results-chip"><i class="fa-solid fa-list"></i> <span>إجمالي العمليات: <strong id="resultsCount"><?= count($history) ?></strong></span></div>
        </div>

        <!-- Consistent Data Card & Table -->
        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="15%">رقم الملف</th>
                            <th width="12%">نوع الرسوم</th>
                            <th width="15%">المبلغ</th>
                            <th width="15%">المرجع (ID)</th>
                            <th width="18%" class="sortable-header">
                                <button type="button" id="dateSortHeader" class="sortable-button" aria-label="ترتيب حسب تاريخ الدفع">
                                    <span>تاريخ العملية</span>
                                    <span class="sort-direction" id="dateSortIcon"><i class="fa-solid fa-arrow-down-wide-short"></i></span>
                                </button>
                            </th>
                            <th width="12%">الحالة</th>
                            <th width="13%" style="text-align: center;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="paymentsTableBody">
                        <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="fa-solid fa-receipt"></i>
                                            <p class="empty-title">لا توجد أي مدفوعات</p>
                                            <p class="empty-desc">لم تقم بأي عمليات دفع حتى الآن.</p>
                                        </div>
                                    </td>
                                </tr>
                        <?php else: ?>
                                <?php foreach ($history as $row):
                                    $phaseName = ($row['phase'] === 'initial') ? 'رسوم التقديم' : 'مراجعة العينة';
                                    $dateVal = $row['paid_at'] ? $row['paid_at'] : $row['created_at'];

                                    if ($row['status'] === 'completed') {
                                        $uiStatus = 'approved';
                                        $icon = 'fa-circle-check';
                                        $label = 'مكتمل';
                                    } elseif ($row['status'] === 'pending') {
                                        $uiStatus = 'pending';
                                        $icon = 'fa-hourglass-half';
                                        $label = 'انتظار';
                                    } else {
                                        $uiStatus = 'rejected';
                                        $icon = 'fa-circle-xmark';
                                        $label = 'فشل';
                                    }

                                    $searchBlob = strtolower($row['serial_number'] . ' ' . $row['title'] . ' ' . $row['gateway_transaction_id']);
                                    $receiptUrl = "../payment/receipt.php?payment_id={$row['id']}";

                                    // Data for JS PDF
                                    $amtFormatted = number_format($row['amount'], 2) . ' ج.م';
                                    $serialSafe = htmlspecialchars($row['serial_number'], ENT_QUOTES);
                                    $refSafe = htmlspecialchars($row['transaction_reference'], ENT_QUOTES);
                                    $paymobSafe = htmlspecialchars($row['gateway_transaction_id'] ?? '—', ENT_QUOTES);
                                    $dateSafe = htmlspecialchars(date('Y-m-d h:i A', strtotime($dateVal)), ENT_QUOTES);
                                    ?>
                                        <tr data-search="<?= htmlspecialchars($searchBlob) ?>" data-status="<?= $uiStatus ?>" data-date="<?= htmlspecialchars($dateVal) ?>">
                                            <td data-label="رقم الملف">
                                                <span class="badge-serial" style="margin-bottom: 6px;"><?= htmlspecialchars($row['serial_number']) ?></span><br>
                                                <div class="app-title-cell">
                                                    <?= mb_strimwidth(htmlspecialchars($row['title']), 0, 30, "...") ?>
                                                </div>
                                            </td>
                                            <td data-label="نوع الرسوم">
                                                <span class="phase-badge"><?= $phaseName ?></span>
                                            </td>
                                            <td data-label="المبلغ" class="amount-text">
                                                <?= number_format($row['amount'], 2) ?> ج.م
                                            </td>
                                            <td data-label="المرجع (ID)" dir="ltr">
                                                <?php if ($row['gateway_transaction_id']): ?>
                                                        <span class="transaction-id"><?= htmlspecialchars($row['gateway_transaction_id']) ?></span>
                                                <?php else: ?>
                                                        <span style="color: var(--border-dark);">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="تاريخ العملية">
                                                <div class="date-cell">
                                                    <span><?= htmlspecialchars(irb_format_arabic_date($dateVal)) ?></span>
                                                    <small><i class="fa-regular fa-clock"></i> <?= htmlspecialchars(irb_format_arabic_time($dateVal)) ?></small>
                                                </div>
                                            </td>
                                            <td data-label="الحالة">
                                                <span class="status-badge <?= $uiStatus ?>"><i class="fa-solid <?= $icon ?>"></i> <?= $label ?></span>
                                            </td>
                                            <td data-label="الإجراءات" style="text-align: center;">
                                                <?php if ($row['status'] === 'completed'): ?>
                                                        <div class="action-buttons-flex">
                                                            <a href="<?= $receiptUrl ?>" class="btn-icon-sm btn-view" target="_blank" title="عرض الإيصال">
                                                                <i class="fa-solid fa-eye"></i>
                                                            </a>
                                                            <button type="button" class="btn-icon-sm btn-pdf" title="تحميل كملف PDF"
                                                                onclick="downloadSilentPDF('<?= $amtFormatted ?>', '<?= $serialSafe ?>', '<?= $refSafe ?>', '<?= $paymobSafe ?>', '<?= $dateSafe ?>', this)">
                                                                <i class="fa-solid fa-file-pdf"></i>
                                                            </button>
                                                        </div>
                                                <?php else: ?>
                                                        <span class="btn-receipt disabled">
                                                            <i class="fa-solid fa-ban"></i> غير متاح
                                                        </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                <?php endforeach; ?>
                                <tr id="noResultsRow" class="no-results">
                                    <td colspan="7">
                                        <i class="fa-solid fa-filter-circle-xmark"></i>
                                        <p class="no-results-title">لا توجد مدفوعات مطابقة</p>
                                    </td>
                                </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php irb_render_table_pagination('paymentsPagination'); ?>
        </div>
    </div>

    <!-- Hidden Template (Optional since JS uses string template, but kept for fallback) -->
    <div id="hidden-pdf-template">
        <div id="pdf-receipt-content" class="pdf-receipt-box">
            <div class="pdf-success-badge"><i class="fa-solid fa-circle-check"></i> عملية دفع ناجحة</div>
            <h2>إيصال إلكتروني</h2>
            <div class="pdf-amount" id="pdf-amount">0.00 ج.م</div>
            <div class="pdf-details">
                <div class="pdf-row"><span class="lbl">رقم التسلسل (Serial):</span><span class="val" id="pdf-serial">IRB-000</span></div>
                <div class="pdf-row"><span class="lbl">المرجع المالي:</span><span class="val" id="pdf-ref">REF-000</span></div>
                <div class="pdf-row"><span class="lbl">رقم أمر الدفع (Paymob):</span><span class="val" id="pdf-paymob">000000</span></div>
                <div class="pdf-row"><span class="lbl">التاريخ والوقت:</span><span class="val" id="pdf-date" dir="ltr">2026-01-01</span></div>
            </div>
        </div>
    </div>

    <!-- Interactive Scripts -->
    <script src="/irb-digital-system/assets/js/irb-table-tools.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if(window.IRBTableTools){
                window.IRBTableTools.init({
                    searchInputId: 'searchPayments', statusFilterId: 'statusFilter', resetButtonId: 'resetFilters',
                    sortHeaderId: 'dateSortHeader', sortIconId: 'dateSortIcon',
                    resultsCountId: 'resultsCount', tableBodyId: 'paymentsTableBody', noResultsRowId: 'noResultsRow',
                    paginationContainerId: 'paymentsPagination', pageSize: 10, defaultSort: 'desc',
                });
            }
        });

        function downloadSilentPDF(amount, serial, ref, paymobId, date, btnElement) {
            const originalIcon = btnElement.innerHTML;
            btnElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            btnElement.style.pointerEvents = 'none';

            // Uses inline styles for accurate PDF rendering
            const receiptHTML = `
                <div style="width: 800px; direction: ltr; background: white; padding: 20px;">
                    <div style="direction: rtl; font-family: 'Cairo', sans-serif; background: #ffffff; padding: 40px; text-align: center; color: #2c3e50; border: 2px solid #ecf0f1; border-radius: 16px; width: 650px; margin: 0 auto;">
                        <div style="display: inline-block; background: #d5f4e6; color: #27ae60; padding: 12px 24px; border-radius: 30px; font-size: 1.2rem; font-weight: 700; margin-bottom: 25px;">
                            عملية دفع ناجحة ✓
                        </div>
                        <h2 style="margin: 0; font-size: 2rem; color: #1a252f; font-weight: 800;">إيصال إلكتروني</h2>
                        <div style="font-size: 3rem; font-weight: 800; color: #1abc9c; margin: 15px 0 30px;">${amount}</div>
                        
                        <div style="text-align: right; border-top: 3px dashed #bdc3c7; padding-top: 30px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 1.2rem;">
                                <span style="color: #7f8c8d; font-weight: 700;">رقم التسلسل (Serial):</span>
                                <span style="color: #2c3e50; font-weight: 800; font-family: monospace;">${serial}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 1.2rem;">
                                <span style="color: #7f8c8d; font-weight: 700;">المرجع المالي:</span>
                                <span style="color: #2c3e50; font-weight: 800; font-family: monospace;">${ref}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 1.2rem;">
                                <span style="color: #7f8c8d; font-weight: 700;">رقم أمر الدفع (Paymob):</span>
                                <span style="color: #2c3e50; font-weight: 800; font-family: monospace;">${paymobId}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 1.2rem;">
                                <span style="color: #7f8c8d; font-weight: 700;">التاريخ والوقت:</span>
                                <span style="color: #2c3e50; font-weight: 800; font-family: monospace; direction: ltr;">${date}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            const opt = {
                margin: 10,
                filename: 'IRB_Receipt_' + ref + '.pdf',
                image: { type: 'jpeg', quality: 1 },
                html2canvas: { scale: 2, useCORS: true, windowWidth: 800, x: 0, y: 0 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            document.fonts.ready.then(() => {
                html2pdf().set(opt).from(receiptHTML).save().then(() => {
                    btnElement.innerHTML = originalIcon;
                    btnElement.style.pointerEvents = 'auto';
                }).catch(err => {
                    console.error("PDF Error:", err);
                    btnElement.innerHTML = originalIcon;
                    btnElement.style.pointerEvents = 'auto';
                });
            });
        }
    </script>
</body>
</html>