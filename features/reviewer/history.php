<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . "/../../classes/Auth.php";

Auth::checkRole(['manager', 'super_admin']);
$is_super_admin = ($_SESSION['role'] === 'super_admin');

require_once __DIR__ . '/../../classes/Reviews.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . '/../../includes/pagination.php';

$reviewsObj = new Reviews();
$allReviews = $reviewsObj->getAllSystemReviews();

function getAssignmentBadge($status, $date)
{
    $dateHtml = '';
    if ($date) {
        $formattedDate = irb_format_arabic_date($date);
        $dateHtml = "<div class='badge-date'><i class='fa-regular fa-calendar'></i> {$formattedDate}</div>";
    }

    switch ($status) {
        case 'awaiting_acceptance':
            return '<span class="status-badge awaiting"><i class="fa-solid fa-clock"></i> بانتظار القبول</span>' . $dateHtml;
        case 'accepted':
            return '<span class="status-badge approved"><i class="fa-solid fa-check"></i> تم القبول</span>' . $dateHtml;
        case 'refused':
            return '<span class="status-badge rejected"><i class="fa-solid fa-xmark"></i> اعتذر</span>' . $dateHtml;
        case 'timed_out':
            return '<span class="status-badge timeout"><i class="fa-solid fa-hourglass-end"></i> انتهت المهلة</span>' . $dateHtml;
        default:
            return '<span class="status-badge pending">غير محدد</span>';
    }
}

function getDecisionBadge($assignment_status, $decision)
{
    if ($assignment_status !== 'accepted') {
        return '<span class="empty-dash">—</span>';
    }

    switch ($decision) {
        case 'approved':
            return '<span class="status-badge approved"><i class="fa-solid fa-check-circle"></i> موافقة</span>';
        case 'needs_modification':
            return '<span class="status-badge modification"><i class="fa-solid fa-pen-to-square"></i> يحتاج تعديل</span>';
        case 'rejected':
            return '<span class="status-badge rejected"><i class="fa-solid fa-ban"></i> مرفوض</span>';
        default:
            return '<span class="status-badge reviewing"><i class="fa-solid fa-spinner fa-spin"></i> قيد المراجعة</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل المراجعات والتحكيم | النظام الرقمي</title>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/superAdmin/reviews_history.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <div class="page-header">
            <h2 class="page-title"><i class="fa-solid fa-list-check"></i> سجل المراجعات والتحكيم</h2>
            <p class="page-subtitle">استعرض جميع المراجعات السابقة والحالية، وتابع قرارات المراجعين والتعليقات الخاصة
                بكل بحث.</p>
        </div>

        <div class="toolbar-card">
            <div class="toolbar-meta">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> البحث والتصفية</h3>
                <button type="button" id="resetFilters" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> إعادة
                    ضبط</button>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="searchReviews"><i class="fa-solid fa-magnifying-glass"></i> البحث
                    السريع</label>
                <input type="text" id="searchReviews" class="search-input"
                    placeholder="ابحث برقم الملف، اسم المراجع، الخ...">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="assignmentFilter"><i class="fa-solid fa-handshake"></i> حالة
                    الإسناد</label>
                <select id="assignmentFilter" class="filter-select irb-select irb-select--compact">
                    <option value="all">جميع الحالات</option>
                    <option value="awaiting_acceptance">بانتظار القبول</option>
                    <option value="accepted">تم القبول</option>
                    <option value="refused">اعتذر عن المراجعة</option>
                    <option value="timed_out">انتهت المهلة</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="decisionFilter"><i class="fa-solid fa-gavel"></i> القرار
                    الأكاديمي</label>
                <select id="decisionFilter" class="filter-select irb-select irb-select--compact">
                    <option value="all">جميع القرارات</option>
                    <option value="pending">قيد المراجعة</option>
                    <option value="approved">موافقة</option>
                    <option value="needs_modification">يحتاج تعديل</option>
                    <option value="rejected">مرفوض</option>
                </select>
            </div>
        </div>

        <div class="results-bar">
            <div class="results-chip">
                <i class="fa-solid fa-list"></i>
                <span>إجمالي النتائج: <strong id="resultsCount"><?= count($allReviews) ?></strong></span>
            </div>
        </div>

        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="12%">رقم الملف</th>
                            <th width="30%">بيانات البحث</th>
                            <th width="18%">المراجع</th>
                            <th width="15%">حالة الإسناد</th>
                            <th width="15%">القرار الأكاديمي</th>
                            <th width="10%">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="reviewsTableBody">
                        <?php if (empty($allReviews)): ?>
                            <tr id="emptyStateRow">
                                <td colspan="6">
                                    <div class="no-results-state">
                                        <i class="fa-solid fa-inbox"></i>
                                        <p class="empty-title">لا توجد مراجعات مسجلة في النظام.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($allReviews as $review):
                                $searchBlob = strtolower(trim($review['serial_number'] . ' ' . $review['title'] . ' ' . $review['student_name'] . ' ' . $review['reviewer_name']));
                                $assignStatus = $review['assignment_status'];
                                $decisionStatus = $review['decision'] ? $review['decision'] : 'pending';
                                $reviewJson = htmlspecialchars(json_encode($review, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr class="review-row" data-search="<?= $searchBlob ?>" data-assignment="<?= $assignStatus ?>"
                                    data-decision="<?= $decisionStatus ?>">
                                    <td data-label="رقم الملف">
                                        <span class="badge-serial"><?= htmlspecialchars($review['serial_number']) ?></span>
                                    </td>
                                    <td data-label="بيانات البحث">
                                        <div class="app-title"><?= htmlspecialchars($review['title']) ?></div>
                                        <div class="app-investigator">
                                            <i class="fa-solid fa-user-graduate"></i>
                                            <strong>الطالب:</strong> <?= htmlspecialchars($review['student_name']) ?>
                                        </div>
                                    </td>
                                    <td data-label="المراجع">
                                        <div class="reviewer-name">
                                            <?= htmlspecialchars($review['reviewer_name']) ?>
                                        </div>
                                        <?php if (!empty($review['reviewer_department'])): ?>
                                            <div class="reviewer-dept">
                                                قسم: <?= htmlspecialchars($review['reviewer_department']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="حالة الإسناد">
                                        <?= getAssignmentBadge($review['assignment_status'], $review['assigned_at']) ?>
                                    </td>
                                    <td data-label="القرار الأكاديمي">
                                        <?= getDecisionBadge($review['assignment_status'], $review['decision']) ?>
                                    </td>
                                    <td data-label="الإجراءات">
                                        <button type="button" class="btn-action view-details-btn"
                                            data-review="<?= $reviewJson ?>">
                                            <i class="fa-solid fa-eye"></i> التفاصيل
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="noResultsRow" class="no-results" style="display:none;">
                                <td colspan="6">
                                    <i class="fa-solid fa-filter-circle-xmark"></i>
                                    <p class="no-results-title">لا توجد نتائج مطابقة للبحث أو التصفية</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div id="customPagination" class="custom-pagination"></div>
        </div>
    </div>

    <!-- Review Details Modal -->
    <div id="reviewModal" class="custom-modal-overlay">
        <div class="custom-modal-box modal-lg">
            <div class="modal-header">
                <h3><i class="fa-solid fa-file-signature"></i> تفاصيل المراجعة <span id="m_serial"
                        class="serial-tag"></span></h3>
                <button type="button" class="btn-close-modal" id="closeModalBtn"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>

            <div class="modal-body">
                <div class="detail-section">
                    <h4><i class="fa-solid fa-microscope"></i> معلومات البحث</h4>
                    <div class="detail-grid">
                        <div class="detail-item full-width">
                            <label>عنوان البحث</label>
                            <p id="m_title" class="fw-bold text-primary"></p>
                        </div>
                        <div class="detail-item">
                            <label>الباحث (الطالب)</label>
                            <p id="m_student"><i class="fa-solid fa-user-graduate text-muted"></i> <span></span></p>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h4><i class="fa-solid fa-user-check"></i> بيانات المراجع والإسناد</h4>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>اسم المراجع</label>
                            <p id="m_reviewer" class="fw-bold"></p>
                        </div>
                        <div class="detail-item">
                            <label>تاريخ الإسناد</label>
                            <p id="m_assigned_at" dir="ltr" class="text-right"></p>
                        </div>
                        <div class="detail-item">
                            <label>تاريخ إتمام المراجعة</label>
                            <p id="m_reviewed_at" dir="ltr" class="text-right"></p>
                        </div>
                        <div class="detail-item">
                            <label>القرار النهائي</label>
                            <div id="m_decision_badge" style="margin-top: 5px;"></div>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h4><i class="fa-solid fa-comments"></i> ملاحظات وتعليقات المراجع</h4>
                    <div id="m_refusal_reason" class="irb-alert alert-danger" style="display:none;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <div>
                            <strong>سبب الاعتذار: </strong> <span id="m_refusal_text"></span>
                        </div>
                    </div>
                    <div id="m_comments_container" class="comments-box"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('searchReviews');
            const assignFilter = document.getElementById('assignmentFilter');
            const decisionFilter = document.getElementById('decisionFilter');
            const resetButton = document.getElementById('resetFilters');
            const rows = Array.from(document.querySelectorAll('.review-row'));
            const noResultsRow = document.getElementById('noResultsRow');
            const resultsCount = document.getElementById('resultsCount');
            const paginationContainer = document.getElementById('customPagination');

            const pageSize = 10;
            let currentPage = 1;
            let filteredRows = [...rows];

            function applyFilters() {
                const term = searchInput.value.toLowerCase();
                const assignVal = assignFilter.value;
                const decisionVal = decisionFilter.value;

                filteredRows = rows.filter(row => {
                    const searchData = row.getAttribute('data-search');
                    const assignData = row.getAttribute('data-assignment');
                    const decisionData = row.getAttribute('data-decision');

                    const matchesSearch = searchData.includes(term);
                    const matchesAssign = assignVal === 'all' || assignData === assignVal;
                    const matchesDecision = decisionVal === 'all' || decisionData === decisionVal;

                    return matchesSearch && matchesAssign && matchesDecision;
                });

                currentPage = 1;
                renderTable();
            }

            function renderTable() {
                rows.forEach(r => r.style.display = 'none');

                const start = (currentPage - 1) * pageSize;
                const end = start + pageSize;
                filteredRows.slice(start, end).forEach(r => r.style.display = '');

                resultsCount.textContent = filteredRows.length;
                if (noResultsRow) noResultsRow.style.display = filteredRows.length === 0 ? '' : 'none';

                renderPagination();
            }

            function renderPagination() {
                paginationContainer.innerHTML = '';
                const totalPages = Math.ceil(filteredRows.length / pageSize);
                if (totalPages <= 1) return;

                const prevBtn = document.createElement('button');
                prevBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
                prevBtn.disabled = currentPage === 1;
                prevBtn.addEventListener('click', () => { currentPage--; renderTable(); });
                paginationContainer.appendChild(prevBtn);

                for (let i = 1; i <= totalPages; i++) {
                    const pageBtn = document.createElement('button');
                    pageBtn.textContent = i;
                    if (i === currentPage) pageBtn.classList.add('active');
                    pageBtn.addEventListener('click', () => { currentPage = i; renderTable(); });
                    paginationContainer.appendChild(pageBtn);
                }

                const nextBtn = document.createElement('button');
                nextBtn.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
                nextBtn.disabled = currentPage === totalPages;
                nextBtn.addEventListener('click', () => { currentPage++; renderTable(); });
                paginationContainer.appendChild(nextBtn);
            }

            searchInput.addEventListener('input', applyFilters);
            assignFilter.addEventListener('change', applyFilters);
            decisionFilter.addEventListener('change', applyFilters);

            resetButton.addEventListener('click', () => {
                searchInput.value = '';
                assignFilter.value = 'all';
                decisionFilter.value = 'all';
                applyFilters();
            });

            if (rows.length > 0) renderTable();

            // Modal Logic
            const modal = document.getElementById('reviewModal');
            const closeBtn = document.getElementById('closeModalBtn');

            function closeModal() {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }

            closeBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            document.getElementById('reviewsTableBody').addEventListener('click', function (e) {
                const btn = e.target.closest('.view-details-btn');
                if (!btn) return;

                const data = JSON.parse(btn.getAttribute('data-review'));

                document.getElementById('m_serial').textContent = data.serial_number;
                document.getElementById('m_title').textContent = data.title;
                document.querySelector('#m_student span').textContent = data.student_name;
                document.getElementById('m_reviewer').textContent = data.reviewer_name;

                document.getElementById('m_assigned_at').textContent = data.assigned_at ? new Date(data.assigned_at).toLocaleString('ar-EG') : 'غير متوفر';
                document.getElementById('m_reviewed_at').textContent = data.reviewed_at ? new Date(data.reviewed_at).toLocaleString('ar-EG') : 'لم تتم المراجعة بعد';

                const refusalBox = document.getElementById('m_refusal_reason');
                if (data.assignment_status === 'refused') {
                    refusalBox.style.display = 'flex';
                    document.getElementById('m_refusal_text').textContent = data.refusal_reason || 'غير محدد';
                    document.getElementById('m_decision_badge').innerHTML = '<span class="status-badge rejected">اعتذر عن المراجعة</span>';
                } else if (data.assignment_status === 'awaiting_acceptance') {
                    refusalBox.style.display = 'none';
                    document.getElementById('m_decision_badge').innerHTML = '<span class="status-badge awaiting">بانتظار القبول</span>';
                } else if (data.assignment_status === 'timed_out') {
                    refusalBox.style.display = 'none';
                    document.getElementById('m_decision_badge').innerHTML = '<span class="status-badge timeout">انتهت المهلة</span>';
                } else {
                    refusalBox.style.display = 'none';
                    let badgeHtml = '';
                    if (data.decision === 'approved') badgeHtml = '<span class="status-badge approved"><i class="fa-solid fa-check-circle"></i> موافقة</span>';
                    else if (data.decision === 'needs_modification') badgeHtml = '<span class="status-badge modification"><i class="fa-solid fa-pen-to-square"></i> يحتاج تعديل</span>';
                    else if (data.decision === 'rejected') badgeHtml = '<span class="status-badge rejected"><i class="fa-solid fa-ban"></i> مرفوض</span>';
                    else badgeHtml = '<span class="status-badge reviewing"><i class="fa-solid fa-spinner fa-spin"></i> قيد الانتظار</span>';
                    document.getElementById('m_decision_badge').innerHTML = badgeHtml;
                }

                const commentsContainer = document.getElementById('m_comments_container');
                commentsContainer.innerHTML = '';
                if (data.comments && data.comments.length > 0) {
                    data.comments.forEach(c => {
                        const d = new Date(c.created_at).toLocaleString('ar-EG');
                        commentsContainer.innerHTML += `
                            <div class="comment-item">
                                <span class="comment-date"><i class="fa-regular fa-clock"></i> ${d}</span>
                                <p class="comment-text">${c.comment}</p>
                            </div>
                        `;
                    });
                } else {
                    commentsContainer.innerHTML = '<div class="empty-feed"><i class="fa-regular fa-comment-dots"></i> لا توجد تعليقات مسجلة.</div>';
                }

                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        });
    </script>
</body>

</html>