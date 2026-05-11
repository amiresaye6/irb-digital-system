<?php
require_once __DIR__ . "/../../init.php";
require_once __DIR__ . "/../../includes/irb_helpers.php";
require_once __DIR__ . "/../../classes/Database.php";
require_once __DIR__ . "/../../classes/Auth.php";
require_once __DIR__ . "/../../includes/pagination.php";

Auth::checkRole(['admin', 'super_admin', 'manager']);

$db = new Database();
$conn = $db->getconn();

// Flash messages
$flashError = $_SESSION['error'] ?? '';
$flashSuccess = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// Fetch all users
$query = "SELECT id, full_name, email, role, is_active, national_id, phone_number, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($query);
$allUsers = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $allUsers[] = $row;
    }
}

$roleTranslations = [
    'admin'          => 'مسؤول نظام',
    'super_admin'    => 'مشرف عام',
    'manager'        => 'مدير',
    'reviewer'       => 'مراجع',
    'sample_officer' => 'ضابط عينات',
    'student'        => 'باحث'
];

$roleColors = [
    'super_admin'    => '#1abc9c',
    'admin'          => '#1abc9c',
    'manager'        => '#3498db',
    'reviewer'       => '#f1c40f',
    'sample_officer' => '#9b59b6',
    'student'        => '#7f8c8d'
];

// Defensive role check
$can_manage = Auth::hasRole(['super_admin', 'admin', 'manager']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين | IRB Digital System</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-select.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">
    
    <style>
        body { background: var(--bg-page); }
        
        .content {
            margin-right: 260px;
            min-height: 100vh;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .content > * { 
            width: 100%; 
            max-width: 1120px; /* Matched assign_reviewers.php */
        }

        .page-title {
            color: var(--primary-base);
            margin-bottom: 8px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.6rem;
        }

        .page-title i { color: var(--accent-base); }

        .page-subtitle {
            color: var(--text-muted);
            margin-bottom: 12px;
            font-weight: 500;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .toolbar-card {
            background: linear-gradient(180deg, rgba(44, 62, 80, 0.04) 0%, rgba(255, 255, 255, 0.92) 100%);
            border: 1px solid rgba(189, 195, 199, 0.6);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 15px 18px;
            margin-bottom: 15px;
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(150px, 0.6fr) minmax(150px, 0.6fr);
            gap: 15px;
            align-items: end;
        }

        .toolbar-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 5px;
            grid-column: 1 / -1;
        }

        .toolbar-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--primary-base);
            font-weight: 800;
            font-size: 1rem;
            margin: 0;
        }

        .btn-add-user-creative {
            background: linear-gradient(135deg, var(--primary-base), var(--accent-base));
            color: white !important;
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 800;
            display: inline-flex; align-items: center; gap: 8px;
            box-shadow: 0 5px 15px rgba(26, 188, 156, 0.2);
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        .btn-add-user-creative:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(26, 188, 156, 0.3); }

        .btn-reset {
            border: 1.5px solid var(--border-light);
            background: #fff;
            color: var(--primary-base);
            border-radius: 10px;
            padding: 9px 14px;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: all var(--transition-smooth);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            font-size: 0.88rem;
        }
        .btn-reset:hover { background: var(--primary-light); border-color: var(--primary-base); transform: translateY(-1px); }

        .filter-group { display: flex; flex-direction: column; gap: 6px; }
        .filter-label { font-size: 0.8rem; font-weight: 800; color: var(--primary-base); display: flex; align-items: center; gap: 6px; }

        .search-input {
            width: 100%; border: 1.5px solid rgba(189, 195, 199, 0.9); border-radius: 10px;
            padding: 10px 40px 10px 12px; font-family: inherit; font-size: 0.9rem; font-weight: 600;
            background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%237f8c8d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'/%3E%3C/svg%3E") no-repeat right 12px center;
        }
        .search-input:focus { outline: none; border-color: var(--accent-base); box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.12); }

        .results-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .results-chip {
            display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px;
            border-radius: 999px; background: var(--primary-light); color: var(--primary-base);
            font-weight: 700; font-size: 0.85rem;
        }

        .data-card { 
            background: var(--bg-surface); 
            padding: 25px; 
            border-radius: var(--radius-lg); 
            box-shadow: var(--shadow-md); 
            border: 1px solid var(--border-light); 
            margin-top: 15px; 
            overflow: visible;
        }
        .table-wrap { overflow-x: auto; border-radius: var(--radius-lg); }
        .data-table { width: 100%; border-collapse: collapse; text-align: right; font-size: 0.95rem; }
        .data-table th { padding: 14px 12px; background: var(--primary-base); color: white; font-weight: 800; font-size: 0.9rem; border-bottom: 2px solid var(--primary-base); white-space: nowrap; }
        .data-table td { padding: 14px 12px; border-bottom: 1px solid var(--border-light); vertical-align: middle; word-wrap: break-word; overflow-wrap: break-word; }
        .data-table tr:hover { background: var(--primary-light); }

        .sortable-button { width: 100%; border: 0; background: transparent; color: inherit; font: inherit; font-weight: 800; display: inline-flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; padding: 0; }
        .sort-direction { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 999px; background: rgba(255, 255, 255, 0.15); }

        .user-info-block { display: flex; flex-direction: column; gap: 4px; }
        .user-info-block strong { color: var(--text-main); font-size: 1rem; font-weight: 700; }
        .user-info-block span { color: var(--text-muted); font-size: 0.88rem; font-weight: 600; display:flex; align-items:center; gap:6px; }

        .role-badge { padding: 6px 12px; border-radius: var(--radius-sm); font-size: 0.8rem; font-weight: 700; color: white; display: inline-block; white-space: nowrap; }

        /* Status Toggle */
        .status-toggle { position: relative; display: inline-block; width: 44px; height: 24px; }
        .status-toggle input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: var(--accent-base); }
        input:checked + .slider:before { transform: translateX(20px); }
        .toggle-container { display: flex; align-items: center; gap: 8px; }
        .toggle-text { font-size: 0.8rem; font-weight: 700; color: var(--text-muted); }

        .actions-stack { display: flex; gap: 8px; align-items: center; }
        .btn-mini { width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center; text-decoration: none; border: none; cursor: pointer; transition: 0.2s; background: #f1f5f9; color: var(--text-muted); }
        .btn-mini-edit { background: #e0f2fe; color: #0ea5e9; }
        .btn-mini-edit:hover { background: #0ea5e9; color: white; transform: translateY(-2px); }
        .btn-mini-delete { background: #fee2e2; color: #ef4444; }
        .btn-mini-delete:hover { background: #ef4444; color: white; transform: translateY(-2px); }

        .row-hidden { display: none; }
        .no-results { display: none; text-align: center; padding: 40px; color: var(--text-muted); }

        @media (max-width: 1000px) {
            .content { margin-right: 0; padding: 20px 14px; }
            .toolbar-card { grid-template-columns: 1fr; }
            .btn-reset { width: 100%; justify-content: center; }
        }

        @media (max-width: 768px) {
            .data-table thead { display: none; }
            .data-table, .data-table tbody, .data-table tr, .data-table td { display: block; width: 100%; box-sizing: border-box; }
            .data-table tr { background: var(--bg-surface); margin-bottom: 18px; border-radius: var(--radius-lg); box-shadow: 0 5px 15px rgba(0,0,0,0.06); border: 1px solid var(--border-light); padding: 18px; }
            .data-table td { display: flex; flex-direction: column; align-items: flex-start; padding: 13px 0; border-bottom: 1px solid var(--primary-light); gap: 8px; }
            .data-table td:last-child { border-bottom: none; padding-bottom: 0; }
            .data-table td:first-child { padding-top: 0; }
            .data-table td::before { content: attr(data-label); font-weight: 800; color: var(--primary-base); font-size: 0.9rem; border-bottom: 2px solid var(--accent-base); display: inline-block; padding-bottom: 3px; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-users-gear"></i> إدارة المستخدمين</h2>
        <p class="page-subtitle">تحكم في صلاحيات الوصول، إدارة الحسابات، ومراقبة نشاط المستخدمين داخل النظام.</p>

        <div class="toolbar-card">
            <div class="toolbar-meta">
                <h3 class="toolbar-title"><i class="fa-solid fa-sliders"></i> أدوات التصفية والبحث</h3>
                <?php if ($can_manage): ?>
                <a href="add_user.php" class="btn-add-user-creative">
                    <i class="fa-solid fa-plus"></i> إضافة مستخدم جديد
                </a>
                <?php endif; ?>
            </div>

            <div class="filter-group">
                <label class="filter-label"><i class="fa-solid fa-magnifying-glass"></i> البحث السريع</label>
                <input type="text" id="userSearch" class="search-input" placeholder="بحث بالاسم، البريد، الرقم القومي...">
            </div>

            <div class="filter-group">
                <label class="filter-label"><i class="fa-solid fa-user-tag"></i> نوع الحساب</label>
                <select id="roleFilter" class="irb-select irb-select--compact">
                    <option value="all">الكل</option>
                    <?php foreach ($roleTranslations as $key => $val): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($val) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label"><i class="fa-solid fa-shield-halved"></i> حالة الحساب</label>
                <select id="activeFilter" class="irb-select irb-select--compact">
                    <option value="all">الكل</option>
                    <option value="active">نشط</option>
                    <option value="inactive">معطل</option>
                </select>
            </div>
        </div>

        <div class="results-bar">
            <div class="results-chip">
                <i class="fa-solid fa-list-ol"></i>
                <span>إجمالي المستخدمين: <strong id="resultsCount"><?= count($allUsers) ?></strong></span>
            </div>
            <button type="button" id="resetFilters" class="btn-reset">
                <i class="fa-solid fa-rotate-left"></i> إعادة ضبط الفلاتر
            </button>
        </div>

        <?php if ($flashError): ?>
            <div class="alert alert-danger" style="margin-bottom: 15px; border-radius: 12px; background: #fee2e2; color: #b91c1c; padding: 15px; border: 1px solid #fecaca; display:flex; align-items:center; gap:10px; font-weight:700;">
                <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($flashError) ?>
            </div>
        <?php endif; ?>
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success" style="margin-bottom: 15px; border-radius: 12px; background: #dcfce7; color: #15803d; padding: 15px; border: 1px solid #bbf7d0; display:flex; align-items:center; gap:10px; font-weight:700;">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($flashSuccess) ?>
            </div>
        <?php endif; ?>

        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="25%">المستخدم</th>
                            <th width="25%">بيانات التواصل</th>
                            <th width="15%">الصلاحية</th>
                            <th width="15%" class="sortable-header">
                                <button type="button" id="dateSortHeader" class="sortable-button">
                                    <span>تاريخ الانضمام</span>
                                    <span class="sort-direction" id="dateSortIcon"><i class="fa-solid fa-arrow-up-wide-short"></i></span>
                                </button>
                            </th>
                            <th width="10%">الحالة</th>
                            <?php if ($can_manage): ?><th width="10%">الإجراءات</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (empty($allUsers)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state" style="text-align:center; padding: 40px 20px; color: var(--text-muted);">
                                        <i class="fa-solid fa-users-slash" style="font-size:3rem; opacity:0.3; margin-bottom:12px;"></i>
                                        <p style="font-weight:700; font-size:1.05rem;">لا يوجد مستخدمين مسجلين حالياً.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($allUsers as $u): 
                                $isActive = (bool)$u['is_active'];
                                $searchBlob = strtolower(trim($u['full_name'] . ' ' . $u['email'] . ' ' . ($u['national_id'] ?? '') . ' ' . ($u['phone_number'] ?? '')));
                            ?>
                            <tr data-search="<?= htmlspecialchars($searchBlob) ?>" 
                                data-role="<?= htmlspecialchars($u['role']) ?>"
                                data-active="<?= $isActive ? 'active' : 'inactive' ?>"
                                data-date="<?= htmlspecialchars($u['created_at']) ?>">
                                <td data-label="المستخدم">
                                    <div class="user-info-block">
                                        <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                                        <span><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($u['email']) ?></span>
                                    </div>
                                </td>
                                <td data-label="بيانات التواصل">
                                    <div class="user-info-block">
                                        <span>هوية: <?= htmlspecialchars($u['national_id'] ?: '---') ?></span>
                                        <span>هاتف: <span dir="ltr"><?= htmlspecialchars($u['phone_number'] ?: '---') ?></span></span>
                                    </div>
                                </td>
                                <td data-label="الصلاحية">
                                    <span class="role-badge" style="background:<?= $roleColors[$u['role']] ?? '#94a3b8' ?>">
                                        <?= $roleTranslations[$u['role']] ?? $u['role'] ?>
                                    </span>
                                </td>
                                <td data-label="تاريخ الانضمام">
                                    <div style="color:var(--text-main); font-weight:700;"><?= date('Y/m/d', strtotime($u['created_at'])) ?></div>
                                </td>
                                <td data-label="الحالة">
                                    <?php if ($u['id'] !== (int)$_SESSION['user_id'] && $u['role'] !== 'super_admin'): ?>
                                        <div class="toggle-container">
                                            <label class="status-toggle">
                                                <input type="checkbox" <?= $isActive ? 'checked' : '' ?> 
                                                       onchange="toggleUserStatus(<?= $u['id'] ?>, this.checked, '<?= addslashes(htmlspecialchars($u['full_name'])) ?>')">
                                                <span class="slider"></span>
                                            </label>
                                            <span class="toggle-text"><?= $isActive ? 'نشط' : 'معطل' ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="role-badge" style="background:#e2e8f0; color:#475569; font-size:0.7rem;">حساب أساسي</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($can_manage): ?>
                                <td data-label="الإجراءات">
                                    <div class="actions-stack">
                                        <?php if ($u['id'] !== (int)$_SESSION['user_id'] && $u['role'] !== 'super_admin'): ?>
                                            <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn-mini btn-mini-edit" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <button class="btn-mini btn-mini-delete" onclick="confirmDelete(<?= $u['id'] ?>, '<?= addslashes(htmlspecialchars($u['full_name'])) ?>')" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                            <tr id="noResultsRow" class="no-results">
                                <td colspan="6">
                                    <i class="fa-solid fa-filter-circle-xmark" style="font-size:2.4rem; color:var(--border-dark); opacity:0.6; margin-bottom:10px;"></i>
                                    <p style="font-weight: 800; font-size: 1.05rem; margin: 0 0 6px;">لا توجد نتائج مطابقة للبحث</p>
                                    <p style="margin: 0; font-size:0.9rem;">تأكد من كتابة الكلمات بشكل صحيح أو قم بتغيير الفلاتر.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php irb_render_table_pagination('usersPagination'); ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Custom Table Tools Logic for multiple filters with irb-pagination UI
            const searchInput = document.getElementById('userSearch');
            const roleFilter = document.getElementById('roleFilter');
            const activeFilter = document.getElementById('activeFilter');
            const resetButton = document.getElementById('resetFilters');
            const sortHeader = document.getElementById('dateSortHeader');
            const sortIcon = document.getElementById('dateSortIcon');
            const resultsCount = document.getElementById('resultsCount');
            const tableBody = document.getElementById('usersTableBody');
            const noResultsRow = document.getElementById('noResultsRow');
            const paginationContainer = document.getElementById('usersPagination');
            
            if (!tableBody || !paginationContainer) return;

            const pageSize = 10;
            let sortDirection = 'desc';
            let currentPage = 1;

            const toArabicDigits = (value) => String(value).replace(/[0-9]/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]);
            const getRows = () => Array.from(tableBody.querySelectorAll('tr[data-search]'));

            function renderPagination(totalItems) {
                const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
                if (totalItems === 0) {
                    paginationContainer.innerHTML = '';
                    return;
                }

                currentPage = Math.min(Math.max(currentPage, 1), totalPages);
                const startIndex = toArabicDigits((currentPage - 1) * pageSize + 1);
                const endIndex = toArabicDigits(Math.min(currentPage * pageSize, totalItems));
                const totalLabel = toArabicDigits(totalItems);
                const currentLabel = toArabicDigits(currentPage);
                const totalPagesLabel = toArabicDigits(totalPages);

                paginationContainer.innerHTML = `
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

                paginationContainer.querySelectorAll('[data-page]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const target = btn.dataset.page;
                        if (target === 'prev') currentPage = Math.max(1, currentPage - 1);
                        else if (target === 'next') currentPage = Math.min(totalPages, currentPage + 1);
                        else currentPage = Number(target);
                        applyFilters();
                    });
                });
            }

            function updateSortUI() {
                const isAsc = sortDirection === 'asc';
                sortIcon.innerHTML = isAsc 
                    ? '<i class="fa-solid fa-arrow-up-wide-short"></i>' 
                    : '<i class="fa-solid fa-arrow-down-wide-short"></i>';
            }

            function applyFilters() {
                const rows = getRows();
                if (!rows.length) return;

                const q = searchInput.value.trim().toLowerCase();
                const r = roleFilter.value;
                const a = activeFilter.value;

                let filtered = rows.filter(row => {
                    const matchQ = row.dataset.search.includes(q);
                    const matchR = r === 'all' || row.dataset.role === r;
                    const matchA = a === 'all' || row.dataset.active === a;
                    return matchQ && matchR && matchA;
                });

                filtered.sort((a, b) => {
                    const tA = new Date(a.dataset.date).getTime();
                    const tB = new Date(b.dataset.date).getTime();
                    return sortDirection === 'asc' ? tA - tB : tB - tA;
                });

                const totalItems = filtered.length;
                const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
                currentPage = Math.min(currentPage, totalPages);
                const start = (currentPage - 1) * pageSize;
                const visible = filtered.slice(start, start + pageSize);

                rows.forEach(row => row.classList.add('row-hidden'));
                visible.forEach(row => {
                    row.classList.remove('row-hidden');
                    tableBody.appendChild(row);
                });

                if (noResultsRow) noResultsRow.style.display = filtered.length ? 'none' : 'table-row';
                if (resultsCount) resultsCount.textContent = filtered.length;

                renderPagination(totalItems);
            }

            searchInput.addEventListener('input', () => { currentPage = 1; applyFilters(); });
            roleFilter.addEventListener('change', () => { currentPage = 1; applyFilters(); });
            activeFilter.addEventListener('change', () => { currentPage = 1; applyFilters(); });
            sortHeader.addEventListener('click', () => {
                sortDirection = sortDirection === 'desc' ? 'asc' : 'desc';
                currentPage = 1;
                updateSortUI();
                applyFilters();
            });
            resetButton.addEventListener('click', () => {
                searchInput.value = '';
                roleFilter.value = 'all';
                activeFilter.value = 'all';
                sortDirection = 'desc';
                currentPage = 1;
                updateSortUI();
                applyFilters();
            });

            updateSortUI();
            applyFilters();
        });

        function toggleUserStatus(userId, isChecked, fullName) {
            const status = isChecked ? 'active' : 'inactive';
            const actionText = isChecked ? 'تفعيل' : 'تعطيل';
            Swal.fire({
                title: 'تأكيد تغيير الحالة',
                text: `هل أنت متأكد من ${actionText} حساب ${fullName}؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: isChecked ? '#1abc9c' : '#ef4444',
                confirmButtonText: 'نعم، متأكد',
                cancelButtonText: 'إلغاء',
                background: '#fff',
                color: '#2c3e50',
                confirmButtonColor: '#1abc9c',
                cancelButtonColor: '#95a5a6'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `toggle_user_status.php?id=${userId}&status=${status}`;
                } else {
                    document.querySelector(`input[onchange*="toggleUserStatus(${userId},"]`).checked = !isChecked;
                }
            });
        }

        function confirmDelete(userId, fullName) {
            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد أنك تريد حذف المستخدم "${fullName}" نهائياً؟ لا يمكن التراجع عن هذا الإجراء.`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'نعم، احذف نهائياً',
                cancelButtonText: 'إلغاء'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `delete_user.php?id=${userId}`;
                }
            });
        }
    </script>
</body>
</html>
