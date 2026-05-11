<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . "/../../classes/Auth.php";
Auth::checkRole(['manager']);

$db   = new Database();
$conn = $db->conn;

// Fixed SQL: GROUP BY a.id to prevent duplicate rows when multiple reviewers approved
$sql = "SELECT
            a.id as app_id,
            a.serial_number,
            a.title,
            u.full_name as student_name,
            a.created_at,
            MAX(r.id) as review_id
        FROM applications a
        JOIN users u ON a.student_id = u.id
        JOIN reviews r ON r.application_id = a.id AND r.decision = 'approved' AND r.assignment_status = 'accepted'
        WHERE a.current_stage = 'approved_by_reviewer'
        GROUP BY a.id
        ORDER BY a.created_at ASC";

$result = $conn->query($sql);
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قائمة القرارات النهائية | نظام إدارة الموافقات البحثية</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../includes/style.css">
    <link rel="stylesheet" href="../../assets/css/global.css">
    <style>
        body { background: var(--bg-page); }
        .content { margin-right: 260px; min-height: 100vh; padding: 30px 24px; display: flex; flex-direction: column; align-items: center; }
        .content > * { width: 100%; max-width: 1150px; }

        .page-title    { color: var(--primary-base); font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
        .page-title i  { color: var(--accent-base); }
        .page-subtitle { color: var(--text-muted); font-size: 0.9rem; font-weight: 500; margin-bottom: 22px; }

        /* Toolbar */
        .toolbar { background: linear-gradient(180deg, rgba(44,62,80,0.04) 0%, #fff 100%); border: 1px solid rgba(189,195,199,0.6); border-radius: var(--radius-lg); padding: 14px 18px; margin-bottom: 18px; display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap; }
        .toolbar-group { display: flex; flex-direction: column; gap: 4px; }
        .toolbar-label { font-size: 0.78rem; font-weight: 800; color: var(--text-muted); }
        .toolbar-input { border: 1.5px solid rgba(189,195,199,0.9); border-radius: 10px; padding: 9px 14px; font-family: inherit; font-weight: 600; font-size: 0.9rem; background: #fff; min-width: 240px; transition: border-color 0.2s; }
        .toolbar-input:focus { outline: none; border-color: var(--accent-base); }
        .results-count { margin-right: auto; font-size: 0.82rem; color: var(--text-muted); font-weight: 700; align-self: flex-end; }

        /* Table card */
        .table-card { background: var(--bg-surface); padding: 25px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border: 1px solid var(--border-light); overflow: visible; margin-bottom: 20px; margin-top: 25px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: right; }
        thead th { padding: 14px 16px; background: var(--primary-base); color: white; font-weight: 700; font-size: 0.85rem; white-space: nowrap; cursor: pointer; user-select: none; }
        thead th:hover { background: var(--primary-dark); }
        thead th .sort-icon { margin-right: 6px; font-size: 0.75rem; opacity: 0.7; }
        tbody tr { border-bottom: 1px solid var(--border-light); transition: background 0.15s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: rgba(26,188,156,0.04); }
        tbody td { padding: 14px 16px; font-size: 0.88rem; color: var(--text-main); vertical-align: middle; }

        .serial-badge { background: var(--primary-light); color: var(--primary-base); padding: 4px 10px; border-radius: 8px; font-weight: 800; font-size: 0.82rem; display: inline-block; }
        .status-approved { background: linear-gradient(135deg,#27ae60,#2ecc71); color: white; padding: 5px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; }

        .sortable-header { user-select: none; }
        .sortable-button { width: 100%; border: 0; background: transparent; color: inherit; font: inherit; font-weight: 800; display: inline-flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; padding: 0; }
        .sortable-button i { font-size: 0.95rem; opacity: 0.9; }
        .sort-direction { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 999px; background: rgba(255, 255, 255, 0.15); }



        /* Empty */
        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 3rem; color: var(--border-dark); opacity: 0.4; margin-bottom: 14px; }
        .empty-state p { color: var(--text-muted); font-weight: 700; }

        /* Pagination */
        .pagination { display: flex; justify-content: center; align-items: center; gap: 6px; padding: 16px; flex-wrap: wrap; }
        .page-btn { width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border-light); background: white; color: var(--text-main); font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s; font-family: inherit; }
        .page-btn:hover { border-color: var(--accent-base); color: var(--accent-base); }
        .page-btn.active { background: var(--primary-base); border-color: var(--primary-base); color: white; }
        .page-btn:disabled { opacity: 0.4; cursor: default; }

        @media(max-width: 992px) { .content { margin-right: 0; padding: 20px 14px; } }

        /* ── Mobile card layout ── */
        @media(max-width: 768px) {
            .toolbar { flex-direction: column; }
            .toolbar-input { min-width: 100%; }

            table thead { display: none; }
            table, table tbody, table tr, table td { display: block; width: 100%; box-sizing: border-box; }
            table tr {
                background: var(--bg-surface);
                margin-bottom: 18px;
                border-radius: var(--radius-lg);
                box-shadow: 0 5px 15px rgba(0,0,0,0.06);
                border: 1px solid var(--border-light);
                padding: 18px;
            }
            table tr:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); background: var(--bg-surface); }
            table td {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                padding: 13px 0;
                border-bottom: 1px solid var(--primary-light);
                gap: 7px;
            }
            table td:last-child { border-bottom: none; padding-bottom: 0; }
            table td:first-child { padding-top: 0; }
            table td::before {
                content: attr(data-label);
                font-weight: 800;
                color: var(--primary-base);
                font-size: 0.85rem;
                border-bottom: 2px solid var(--accent-base);
                display: inline-block;
                padding-bottom: 3px;
            }
            .serial-badge, .status-approved, .btn-submit { width: fit-content; }
        }

        .btn-submit { 
            background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); 
            color: white; 
            padding: 8px 16px; 
            border-radius: var(--radius-md); 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            font-weight: 800; 
            font-size: 0.85rem; 
            text-decoration: none !important;
            transition: all var(--transition-smooth);
            border: none;
            box-shadow: var(--shadow-sm);
        }
        .btn-submit:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 25px rgba(26,188,156,0.35); 
            color: white;
        }
    </style>
    <link rel="stylesheet" href="../../assets/css/irb-pagination.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-gavel"></i> قائمة القرارات النهائية</h2>
        <p class="page-subtitle">الأبحاث التي وافق عليها جميع المراجعون وتنتظر اعتمادك النهائي</p>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="toolbar-group" style="flex:1">
                <span class="toolbar-label">بحث</span>
                <input type="text" id="searchInput" class="toolbar-input" placeholder="بحث بالرقم التسلسلي، عنوان البحث، اسم الباحث...">
            </div>
            <span class="results-count" id="resultsCount"><?= count($rows) ?> بحث</span>
        </div>

        <div class="table-card">
            <?php if (empty($rows)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-inbox"></i>
                    <p>لا توجد أبحاث بانتظار الاعتماد النهائي حالياً</p>
                    <p style="font-size:0.85rem;color:var(--text-muted);font-weight:500;">ستظهر هنا الأبحاث بعد أن يوافق عليها جميع المراجعون</p>
                </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>الرقم التسلسلي</th>
                            <th>عنوان البحث</th>
                            <th>اسم الباحث</th>
                            <th class="sortable-header">
                                <button type="button" onclick="sortTable(3)" class="sortable-button" aria-label="ترتيب حسب تاريخ التقديم">
                                    <span>تاريخ التقديم</span>
                                    <span class="sort-direction" id="dateSortIcon"><i class="fa-solid fa-arrow-down-wide-short"></i></span>
                                </button>
                            </th>
                            <th>الحالة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody id="mainTable">
                        <?php foreach ($rows as $row): ?>
                        <tr data-search="<?= strtolower(htmlspecialchars($row['serial_number'] . ' ' . $row['title'] . ' ' . $row['student_name'])) ?>">
                            <td data-label="الرقم التسلسلي"><span class="serial-badge"><?= htmlspecialchars($row['serial_number']) ?></span></td>
                            <td data-label="عنوان البحث" style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($row['title']) ?></td>
                            <td data-label="اسم الباحث"><?= htmlspecialchars($row['student_name']) ?></td>
                            <td data-label="تاريخ التقديم"><?= irb_format_arabic_date($row['created_at']) ?></td>
                            <td data-label="الحالة"><span class="status-approved"><i class="fa-solid fa-check-circle"></i> موصى بالموافقة</span></td>
                            <td data-label="الإجراء">
                                <a href="decision_details.php?id=<?= $row['review_id'] ?>" class="btn-submit">
                                    <i class="fa-solid fa-eye"></i> عرض القرار
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div id="pagination"></div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    const ROWS_PER_PAGE = 10;
    const tbody  = document.getElementById('mainTable');
    const search = document.getElementById('searchInput');
    const count  = document.getElementById('resultsCount');
    const pag    = document.getElementById('pagination');
    let currentPage = 1;
    let sortAsc = true, sortCol = -1;

    const toArabicDigits = (value) => String(value).replace(/[0-9]/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]);

    function allRows() { return tbody ? Array.from(tbody.querySelectorAll('tr[data-search]')) : []; }

    function getVisible() {
        const s = search ? search.value.toLowerCase() : '';
        return allRows().filter(tr => !s || tr.dataset.search.includes(s));
    }

    function render() {
        if (!tbody) return;
        const rows = getVisible();
        const totalItems = rows.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / ROWS_PER_PAGE));
        
        if (currentPage > totalPages) currentPage = 1;
        const start = (currentPage - 1) * ROWS_PER_PAGE;
        
        allRows().forEach(tr => { tr.style.display = 'none'; });
        rows.forEach((tr, i) => { 
            if (i >= start && i < start + ROWS_PER_PAGE) {
                tr.style.display = '';
            }
        });
        
        if (count) count.textContent = totalItems + ' بحث';
        buildPagination(totalItems, totalPages);
    }

    function buildPagination(totalItems, totalPages) {
        if (!pag) return;
        if (totalItems === 0) {
            pag.innerHTML = '';
            return;
        }

        const startIndex = toArabicDigits((currentPage - 1) * ROWS_PER_PAGE + 1);
        const endIndex = toArabicDigits(Math.min(currentPage * ROWS_PER_PAGE, totalItems));
        const totalLabel = toArabicDigits(totalItems);
        const currentLabel = toArabicDigits(currentPage);
        const totalPagesLabel = toArabicDigits(totalPages);

        pag.innerHTML = `
            <div class="irb-pagination__bar">
                <div class="irb-pagination__meta">
                    <span class="irb-pagination__chip">عرض ${startIndex} - ${endIndex} من ${totalLabel}</span>
                    <span class="irb-pagination__chip irb-pagination__chip--soft">${currentLabel} / ${totalPagesLabel}</span>
                </div>
                <div class="irb-pagination__controls">
                    <button type="button" class="irb-pagination__arrow" data-page="prev" ${currentPage === 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-right"></i></button>
                    <button type="button" class="irb-pagination__arrow" data-page="next" ${currentPage === totalPages ? 'disabled' : ''}><i class="fa-solid fa-chevron-left"></i></button>
                </div>
            </div>
        `;

        pag.querySelectorAll('[data-page]').forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.page;
                if (target === 'prev') currentPage = Math.max(1, currentPage - 1);
                else if (target === 'next') currentPage = Math.min(totalPages, currentPage + 1);
                render();
            });
        });
    }

    function sortTable(col) {
        if (!tbody) return;
        if(sortCol===col) sortAsc=!sortAsc; else { sortCol=col; sortAsc=true; }
        
        const icon = document.getElementById('dateSortIcon');
        if (icon && col === 3) {
            icon.innerHTML = sortAsc ? '<i class="fa-solid fa-arrow-up-wide-short"></i>' : '<i class="fa-solid fa-arrow-down-wide-short"></i>';
        }

        const rows=allRows();
        rows.sort((a,b)=>{ 
            const av = a.cells[col]?.textContent.trim() || '';
            const bv = b.cells[col]?.textContent.trim() || '';
            return sortAsc ? av.localeCompare(bv, 'ar') : bv.localeCompare(av, 'ar');
        });
        rows.forEach(r=>tbody.appendChild(r));
        currentPage=1; render();
    }

    if (search) search.addEventListener('input', () => { currentPage = 1; render(); });
    render();
    </script>
</body>
</html>
