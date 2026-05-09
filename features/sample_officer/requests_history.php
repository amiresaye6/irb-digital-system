<?php
require_once __DIR__ . '/../../init.php';
Auth::checkRole(['sample_officer']);

require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . '/../../includes/pagination.php';

$db = new Database();
$conn = $db->getconn();
$user = Auth::user();
$officer_id = $user['id'];

// Fetch the history of applications calculated by this specific officer
// Using prepared statement here is the safest practice for JOIN queries with variables
$query = "SELECT a.id, a.serial_number, a.title, a.principal_investigator, a.current_stage, 
                 s.calculated_size, s.sample_amount, s.notes, s.created_at as calculation_date
          FROM applications a 
          JOIN sample_sizes s ON a.id = s.application_id 
          WHERE s.sampler_id = ? 
          ORDER BY s.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $officer_id);
$stmt->execute();
$result = $stmt->get_result();
$history = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

$stageLabels = [
    'awaiting_sample_payment' => ['بانتظار دفع العينة', 'fa-credit-card', 'pending'],
    'under_review' => ['قيد المراجعة العلمية', 'fa-microscope', 'pending'],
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
    <title>سجل العينات المنجزة</title>

    <!-- External Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- External Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/sampler/requests_history.css"> <!-- New External CSS -->
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-clock-rotate-left"></i> سجل العينات المنجزة</h2>
        <p class="page-subtitle">قائمة بالأبحاث التي قمت بحساب حجم عيناتها. يمكنك مراجعة الإدخالات أو تعديلها (قبل
            الدفع).</p>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <i class="fa-solid fa-check-circle"></i> <?= $_SESSION['success']; ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <!-- Filter Toolbar -->
        <div class="toolbar-card">
            <div class="toolbar-meta" style="grid-column:1/-1;">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث في السجل</h3>
                <button type="button" id="resetFilters" class="btn-reset">
                    <i class="fa-solid fa-rotate-left"></i> إعادة ضبط
                </button>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="searchApplications">
                    <i class="fa-solid fa-magnifying-glass"></i> ابحث برقم الملف أو الباحث
                </label>
                <input type="text" id="searchApplications" class="search-input" placeholder="اكتب للبحث...">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="statusFilter">
                    <i class="fa-solid fa-filter"></i> حالة الملف الحالية
                </label>
                <select id="statusFilter" class="filter-select irb-select irb-select--compact">
                    <option value="all">الكل</option>
                    <option value="pending">قيد استكمال الإجراءات</option>
                    <option value="approved">مقبول / معتمد</option>
                    <option value="rejected">مرفوض</option>
                </select>
            </div>
        </div>

        <div class="results-bar">
            <div class="results-chip">
                <i class="fa-solid fa-check-double"></i>
                <span>إجمالي ما أنجزته: <strong id="resultsCount"><?= count($history) ?></strong></span>
            </div>
        </div>

        <!-- Data Table -->
        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="12%">رقم الملف</th>
                            <th width="28%">عنوان البحث والباحث</th>
                            <th width="15%">بيانات العينة</th>
                            <th width="15%">تاريخ الإنجاز</th>
                            <th width="10%" style="display:none;" id="dateSortHeader"><span id="dateSortIcon"></span>
                            </th>
                            <th width="15%">الحالة الحالية</th>
                            <th width="15%">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="applicationsTableBody">
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="6">
                                    <div style="text-align:center; padding:40px; color:var(--text-muted);">
                                        <i class="fa-solid fa-folder-open"
                                            style="font-size:3rem; opacity:0.5; margin-bottom:10px;"></i>
                                        <p style="font-weight:700;font-size:1.1rem;">لم تقم بحساب أي عينات حتى الآن.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $app):
                                $stage = $stageLabels[$app['current_stage']] ?? ['غير معروف', 'fa-question', 'pending'];
                                $searchBlob = strtolower($app['serial_number'] . ' ' . $app['title'] . ' ' . $app['principal_investigator']);
                                $canEdit = ($app['current_stage'] === 'awaiting_sample_payment');
                                ?>
                                <tr data-search="<?= htmlspecialchars($searchBlob) ?>" data-status="<?= $stage[2] ?>"
                                    data-date="<?= htmlspecialchars($app['calculation_date']) ?>">
                                    <td data-label="رقم الملف">
                                        <span class="badge-serial"><?= htmlspecialchars($app['serial_number']) ?></span>
                                    </td>

                                    <td data-label="عنوان البحث والباحث">
                                        <div style="font-weight:800; color:var(--text-main); margin-bottom:4px;">
                                            <?= htmlspecialchars($app['title']) ?>
                                        </div>
                                        <div style="font-size:0.85rem; color:var(--text-muted); font-weight:700;">
                                            <i class="fa-solid fa-user-tie"></i>
                                            <?= htmlspecialchars($app['principal_investigator']) ?>
                                        </div>
                                    </td>

                                    <td data-label="بيانات العينة">
                                        <div style="font-weight:800; color:var(--accent-dark);">
                                            <i class="fa-solid fa-users"></i> <?= htmlspecialchars($app['calculated_size']) ?>
                                        </div>
                                        <div style="font-size:0.85rem; color:var(--text-muted); font-weight:700;">
                                            <i class="fa-solid fa-money-bill-wave"></i>
                                            <?= htmlspecialchars($app['sample_amount']) ?> ج.م
                                        </div>
                                    </td>

                                    <td data-label="تاريخ الإنجاز">
                                        <div class="date-cell">
                                            <span><?= htmlspecialchars(irb_format_arabic_date($app['calculation_date'])) ?></span>
                                            <small><i class="fa-regular fa-clock"></i>
                                                <?= htmlspecialchars(irb_format_arabic_time($app['calculation_date'])) ?></small>
                                        </div>
                                    </td>

                                    <td data-label="الحالة الحالية">
                                        <span class="status-badge <?= $stage[2] ?>">
                                            <i class="fa-solid <?= $stage[1] ?>"></i> <?= $stage[0] ?>
                                        </span>
                                    </td>

                                    <td data-label="الإجراءات">
                                        <div class="actions-cell">
                                            <button type="button" class="btn-view"
                                                data-serial="<?= htmlspecialchars($app['serial_number']) ?>"
                                                data-title="<?= htmlspecialchars($app['title']) ?>"
                                                data-pi="<?= htmlspecialchars($app['principal_investigator']) ?>"
                                                data-size="<?= htmlspecialchars($app['calculated_size']) ?>"
                                                data-amount="<?= htmlspecialchars($app['sample_amount']) ?>"
                                                data-notes="<?= htmlspecialchars($app['notes']) ?>"
                                                data-date="<?= htmlspecialchars(irb_format_arabic_date($app['calculation_date']) . ' - ' . irb_format_arabic_time($app['calculation_date'])) ?>">
                                                <i class="fa-solid fa-eye"></i> استعراض
                                            </button>

                                            <?php if ($canEdit): ?>
                                                <a href="process_application.php?id=<?= $app['id'] ?>" class="btn-edit">
                                                    <i class="fa-solid fa-pen-to-square"></i> تعديل
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <tr id="noResultsRow" class="no-results">
                                <td colspan="6">
                                    <i class="fa-solid fa-filter-circle-xmark" style="font-size:2rem;"></i>
                                    <p style="font-weight:800;">لا توجد نتائج مطابقة لبحثك</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php irb_render_table_pagination('applicationsPagination'); ?>
        </div>
    </div>

    <!-- Details Modal -->
    <div id="viewModal" class="irb-modal-overlay">
        <div class="irb-modal">
            <div class="irb-modal-header">
                <h3 class="irb-modal-title"><i class="fa-solid fa-microscope"></i> تفاصيل العينة المحسوبة</h3>
                <button type="button" class="irb-modal-close" id="closeModalBtn" aria-label="إغلاق النافذة">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="irb-modal-body">
                <div class="modal-grid">
                    <div class="modal-item">
                        <label>رقم الملف</label>
                        <div id="modalSerial" style="color:var(--primary-base);"></div>
                    </div>
                    <div class="modal-item">
                        <label>الباحث الرئيسي</label>
                        <div id="modalPI"></div>
                    </div>
                    <div class="modal-item" style="grid-column:1/-1;">
                        <label>عنوان البحث</label>
                        <div id="modalTitle"></div>
                    </div>
                </div>

                <div class="modal-divider"></div>

                <div class="modal-grid">
                    <div class="modal-item">
                        <label>حجم العينة المُدخل</label>
                        <div style="color:var(--accent-dark);"><i class="fa-solid fa-users"></i> <span
                                id="modalSize"></span></div>
                    </div>
                    <div class="modal-item">
                        <label>التكلفة المالية</label>
                        <div style="color:var(--success-base);"><i class="fa-solid fa-money-bill-wave"></i> <span
                                id="modalAmount"></span></div>
                    </div>
                    <div class="modal-item" style="grid-column:1/-1;">
                        <label>الملاحظات المُرفقة</label>
                        <div id="modalNotes" style="font-weight:600;"></div>
                    </div>
                    <div class="modal-item" style="grid-column:1/-1;">
                        <label>تاريخ الإدخال</label>
                        <div id="modalDate" style="color:var(--text-muted); font-size:0.9rem;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/irb-digital-system/assets/js/irb-table-tools.js"></script>
    <script>
        (function () {
            // Init Search/Filter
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
                defaultSort: 'desc',
            });

            // Modal Logic
            const modalOverlay = document.getElementById('viewModal');
            const closeBtn = document.getElementById('closeModalBtn');
            const viewButtons = document.querySelectorAll('.btn-view');

            const modalSerial = document.getElementById('modalSerial');
            const modalPI = document.getElementById('modalPI');
            const modalTitle = document.getElementById('modalTitle');
            const modalSize = document.getElementById('modalSize');
            const modalAmount = document.getElementById('modalAmount');
            const modalNotes = document.getElementById('modalNotes');
            const modalDate = document.getElementById('modalDate');

            viewButtons.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();

                    // Populate data
                    modalSerial.textContent = btn.dataset.serial;
                    modalPI.textContent = btn.dataset.pi;
                    modalTitle.textContent = btn.dataset.title;
                    modalSize.textContent = btn.dataset.size;
                    modalAmount.textContent = btn.dataset.amount + ' ج.م';

                    const notes = btn.dataset.notes.trim();
                    modalNotes.textContent = notes ? notes : 'لا توجد ملاحظات مسجلة.';

                    modalDate.textContent = btn.dataset.date;

                    // Open Modal
                    modalOverlay.classList.add('is-open');
                });
            });

            const closeModal = () => {
                modalOverlay.classList.remove('is-open');
            };

            closeBtn.addEventListener('click', closeModal);
            modalOverlay.addEventListener('click', (e) => {
                if (e.target === modalOverlay) closeModal();
            });

            // Close on escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modalOverlay.classList.contains('is-open')) {
                    closeModal();
                }
            });
        })();
    </script>
</body>

</html>