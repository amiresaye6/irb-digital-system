<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . "/../../classes/Auth.php";
Auth::checkRole(['manager', 'super_admin', 'admin']);
$is_super_admin = ($_SESSION['role'] === 'super_admin');
$can_manage     = in_array($_SESSION['role'], ['admin', 'super_admin']);

$db = new Database();

// Fetch ALL users in one query — unified table
$sql      = "SELECT id, full_name, email, role, is_active, national_id, phone_number, created_at FROM users ORDER BY is_active ASC, created_at DESC";
$allUsers = $db->getconn()->query($sql)->fetch_all(MYSQLI_ASSOC);

$roleTranslations = [
    'admin'          => 'مدير النظام',
    'manager'        => 'مدير اللجنة',
    'reviewer'       => 'مُراجع',
    'sample_officer' => 'مسؤول عينات',
    'student'        => 'باحث / طالب',
    'super_admin'    => 'مدير عام',
];

$roleColors = [
    'admin'          => '#2c3e50',
    'manager'        => '#8e44ad',
    'reviewer'       => '#1abc9c',
    'sample_officer' => '#e67e22',
    'student'        => '#2980b9',
    'super_admin'    => '#c0392b',
];

$flashSuccess = $_SESSION['manage_success'] ?? null;
$flashError   = $_SESSION['manage_error']   ?? null;
unset($_SESSION['manage_success'], $_SESSION['manage_error']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين | IRB System</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/irb-pagination.css">
    <style>
        body { background: var(--bg-page); }
        .content { margin-right: 260px; padding: 28px 24px; display: flex; flex-direction: column; align-items: center; }
        .content > * { width: 100%; max-width: 1200px; }

        /* Page header */
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; flex-wrap: wrap; gap: 14px; }
        .page-title { color: var(--primary-base); font-weight: 800; font-size: 1.55rem; margin: 0; display: flex; align-items: center; gap: 10px; }
        .page-title i { color: var(--accent-base); }
        .btn-add { background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: 800; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 7px; transition: 0.2s; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(26,188,156,0.35); }

        /* Flash messages */
        .flash { padding: 12px 18px; border-radius: var(--radius-md); font-weight: 700; font-size: 0.9rem; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
        .flash-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .flash-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        /* Toolbar */
        .toolbar { background: linear-gradient(180deg, rgba(44,62,80,0.04) 0%, #fff 100%); border: 1px solid rgba(189,195,199,0.6); border-radius: var(--radius-lg); padding: 16px 20px; margin-bottom: 20px; display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap; }
        .toolbar-group { display: flex; flex-direction: column; gap: 5px; }
        .toolbar-label { font-size: 0.78rem; font-weight: 800; color: var(--text-muted); }
        .toolbar-input { border: 1.5px solid rgba(189,195,199,0.9); border-radius: 10px; padding: 9px 14px; font-family: inherit; font-weight: 600; font-size: 0.9rem; background: #fff; min-width: 200px; transition: border-color 0.2s; }
        .toolbar-input:focus { outline: none; border-color: var(--accent-base); }
        .results-count { margin-right: auto; font-size: 0.82rem; color: var(--text-muted); font-weight: 700; align-self: flex-end; }

        /* Table card */
        .data-card { background: var(--bg-surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border: 1px solid var(--border-light); overflow: hidden; margin-bottom: 24px; padding: 25px; }
        .table-wrap { overflow-x: auto; border-radius: var(--radius-md); }
        .data-table { width: 100%; border-collapse: collapse; text-align: right; font-size: 0.95rem; }
        .data-table th { padding: 14px 16px; background: var(--primary-base); color: white; font-weight: 800; font-size: 0.88rem; white-space: nowrap; border-bottom: 2px solid var(--primary-dark); }
        .data-table td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); vertical-align: middle; }
        .data-table tr:hover td { background-color: var(--primary-light); }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .td-name strong { font-size: 0.95rem; font-weight: 800; }
        .td-name small { color: var(--text-muted); font-size: 0.8rem; }
        .td-contact small { display: block; color: var(--text-muted); font-size: 0.8rem; font-weight: 600; }

        /* Role badge */
        .role-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 800; color: white; }

        /* Status badge */
        .status-active   { background: linear-gradient(135deg,#27ae60,#2ecc71); color: white; padding: 4px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; }
        .status-pending  { background: linear-gradient(135deg,#f39c12,#e67e22); color: white; padding: 4px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; }
        .status-inactive { background: linear-gradient(135deg,#95a5a6,#7f8c8d); color: white; padding: 4px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; }

        /* Action buttons */
        .actions-cell { display: flex; gap: 7px; flex-wrap: wrap; }
        .btn-act { padding: 6px 13px; border-radius: 8px; font-weight: 700; font-size: 0.78rem; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; transition: 0.2s; border: none; cursor: pointer; font-family: inherit; }
        .btn-activate   { background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); color: white; }
        .btn-reject     { background: #e74c3c; color: white; }
        .btn-deactivate { background: #f39c12; color: white; }
        .btn-act:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(26,188,156,0.35); }

        /* Empty state */
        .empty-row td { text-align: center; padding: 40px; color: var(--text-muted); font-weight: 700; }

        /* Pagination is handled globally by table-tools.css */

        /* Empty state */
        .no-results-state { text-align: center; padding: 40px 20px; color: var(--text-muted); }
        .no-results-state i { font-size: 3rem; opacity: 0.4; color: var(--border-dark); margin-bottom: 12px; }

        /* Mobile card layout */
        @media(max-width: 992px) { .content { margin-right: 0; } }
        @media(max-width: 768px) {
            .toolbar { flex-direction: column; }
            .toolbar-input { min-width: 100%; }
            .data-table thead { display: none; }
            .data-table, .data-table tbody, .data-table tr, .data-table td { display: block; width: 100%; box-sizing: border-box; }
            .data-table tr { background: var(--bg-surface); margin-bottom: 18px; border-radius: var(--radius-lg); box-shadow: 0 5px 15px rgba(0,0,0,0.06); border: 1px solid var(--border-light); padding: 18px; transition: transform 0.2s; }
            .data-table tr:hover td { background: transparent; }
            .data-table tr:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
            .data-table td { display: flex; flex-direction: column; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid var(--primary-light); gap: 7px; }
            .data-table td:last-child { border-bottom: none; padding-bottom: 0; }
            .data-table td:first-child { padding-top: 0; }
            .data-table td::before { content: attr(data-label); font-weight: 800; color: var(--primary-base); font-size: 0.88rem; border-bottom: 2px solid var(--accent-base); display: inline-block; padding-bottom: 3px; }
            .role-badge, .status-active, .status-pending, .status-inactive, .btn-act { width: fit-content; align-self: flex-start; }
            .actions-cell { flex-direction: row; flex-wrap: wrap; }
        }
        @media(max-width: 640px) { .toolbar { flex-direction: column; } .toolbar-input { min-width: 100%; } }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 9999; }
        .modal-overlay.open { display: flex; }
        .modal-box { background: white; border-radius: 16px; padding: 32px; max-width: 400px; width: 90%; text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,0.25); animation: scaleUp 0.25s ease; }
        @keyframes scaleUp { from { transform: scale(0.85); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .modal-icon { font-size: 3rem; margin-bottom: 14px; }
        .modal-box h3 { color: var(--primary-dark); font-size: 1.15rem; margin-bottom: 8px; }
        .modal-box p { color: var(--text-muted); font-size: 0.92rem; margin-bottom: 24px; }
        .modal-actions { display: flex; gap: 10px; justify-content: center; }
        .modal-confirm, .modal-cancel { flex: 1; padding: 12px; border-radius: 9px; font-weight: 700; font-size: 0.9rem; border: none; cursor: pointer; font-family: inherit; transition: 0.2s; text-decoration: none; display: flex; align-items: center; justify-content: center; }
        .modal-confirm { background: #e74c3c; color: white; }
        .modal-confirm.green { background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); }
        .modal-confirm.green:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(26,188,156,0.35); }
        .modal-confirm.amber { background: #f39c12; }
        .modal-confirm:hover { opacity: 0.85; }
        .modal-cancel { background: #f1f2f6; color: #2d3436; }
        .modal-cancel:hover { background: #dfe4ea; }

        @media(max-width: 992px) { .content { margin-right: 0; } }
        @media(max-width: 640px) { .toolbar { flex-direction: column; } .toolbar-input { min-width: 100%; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-box">
            <div class="modal-icon" id="modalIcon">❓</div>
            <h3 id="modalTitle">تأكيد الإجراء</h3>
            <p id="modalMsg">هل أنت متأكد من تنفيذ هذا الإجراء؟</p>
            <div class="modal-actions">
                <button class="modal-cancel" onclick="closeModal()">إلغاء</button>
                <a href="#" id="modalConfirmBtn" class="modal-confirm">تأكيد</a>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="page-header">
            <h2 class="page-title"><i class="fa-solid fa-users-gear"></i> إدارة المستخدمين</h2>
            <?php if ($can_manage && !$is_super_admin): ?>
                <a href="add_user.php" class="btn-add"><i class="fa-solid fa-user-plus"></i> إضافة مستخدم</a>
            <?php endif; ?>
        </div>

        <?php if ($flashSuccess): ?>
            <div class="flash flash-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash flash-error"><i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="toolbar-group" style="flex:1">
                <span class="toolbar-label">بحث</span>
                <input type="text" id="searchInput" class="toolbar-input" placeholder="بحث بالاسم، البريد، الرقم القومي...">
            </div>
            <div class="toolbar-group">
                <span class="toolbar-label">نوع الحساب</span>
                <select id="roleFilter" class="toolbar-input">
                    <option value="">الكل</option>
                    <option value="student">باحث / طالب</option>
                    <option value="reviewer">مُراجع</option>
                    <option value="manager">مدير اللجنة</option>
                    <option value="admin">مدير النظام</option>
                    <option value="super_admin">مدير عام</option>
                    <option value="sample_officer">مسؤول عينات</option>
                </select>
            </div>
            <div class="toolbar-group">
                <span class="toolbar-label">الحالة</span>
                <select id="statusFilter" class="toolbar-input">
                    <option value="">الكل</option>
                    <option value="1">نشط</option>
                    <option value="0">بانتظار التفعيل / موقوف</option>
                </select>
            </div>
            <span class="results-count" id="resultsCount"><?= count($allUsers) ?> مستخدم</span>
        </div>

        <!-- Unified Table -->
        <div class="data-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>المستخدم</th>
                            <th>بيانات التواصل</th>
                            <th>الصلاحية</th>
                            <th>الحالة</th>
                            <th>تاريخ الانضمام</th>
                            <?php if ($can_manage): ?><th>الإجراءات</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="usersTable">
                        <?php if (empty($allUsers)): ?>
                            <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted);font-weight:700;">لا يوجد مستخدمون</td></tr>
                        <?php else: ?>
                            <?php foreach ($allUsers as $u):
                                $roleColor = $roleColors[$u['role']] ?? '#7f8c8d';
                                $isActive  = (int)$u['is_active'];
                                $statusClass = $isActive ? 'status-active' : 'status-pending';
                                $statusText  = $isActive ? 'نشط' : 'بانتظار التفعيل';
                                $statusIcon  = $isActive ? 'fa-circle-check' : 'fa-clock';
                            ?>
                            <tr
                                data-search="<?= strtolower(htmlspecialchars($u['full_name'] . ' ' . $u['email'] . ' ' . $u['national_id'])) ?>"
                                data-role="<?= $u['role'] ?>"
                                data-status="<?= $isActive ?>">
                                <td class="td-name" data-label="المستخدم">
                                    <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                                    <small><?= htmlspecialchars($u['email']) ?></small>
                                </td>
                                <td class="td-contact" data-label="بيانات التواصل">
                                    <small>الرقم القومي: <?= htmlspecialchars($u['national_id'] ?: '—') ?></small>
                                    <small>الهاتف: <?= htmlspecialchars($u['phone_number'] ?: '—') ?></small>
                                </td>
                                <td data-label="الصلاحية">
                                    <span class="role-badge" style="background:<?= $roleColor ?>">
                                        <?= $roleTranslations[$u['role']] ?? $u['role'] ?>
                                    </span>
                                </td>
                                <td data-label="الحالة">
                                    <span class="<?= $statusClass ?>">
                                        <i class="fa-solid <?= $statusIcon ?>"></i> <?= $statusText ?>
                                    </span>
                                </td>
                                <td data-label="تاريخ الانضمام"><?= date('Y/m/d', strtotime($u['created_at'])) ?></td>
                                <?php if ($can_manage): ?>
                                <td data-label="الإجراءات">
                                    <div class="actions-cell">
                                        <?php if (!$isActive): ?>
                                            <button class="btn-act btn-activate" onclick="confirmAction(
                                                'تفعيل الحساب',
                                                'هل تريد تفعيل حساب <?= addslashes(htmlspecialchars($u['full_name'])) ?>؟',
                                                'activate_user.php?id=<?= $u['id'] ?>',
                                                '✅','green'
                                            )">
                                                <i class="fa-solid fa-check"></i> تفعيل
                                            </button>
                                            <?php if (!$is_super_admin): ?>
                                            <button class="btn-act btn-reject" onclick="confirmAction(
                                                'رفض الحساب',
                                                'هل تريد رفض وحذف حساب <?= addslashes(htmlspecialchars($u['full_name'])) ?>؟ لا يمكن التراجع.',
                                                'reject_user.php?id=<?= $u['id'] ?>',
                                                '🗑️','')">
                                                <i class="fa-solid fa-xmark"></i> رفض
                                            </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if (!$is_super_admin && $u['id'] !== (int)$_SESSION['user_id']): ?>
                                            <button class="btn-act btn-deactivate" onclick="confirmAction(
                                                'إيقاف الحساب',
                                                'هل تريد إيقاف حساب <?= addslashes(htmlspecialchars($u['full_name'])) ?>؟ لن يتمكن من تسجيل الدخول.',
                                                'deactivate_user.php?id=<?= $u['id'] ?>',
                                                '⏸️','amber'
                                            )">
                                                <i class="fa-solid fa-ban"></i> إيقاف
                                            </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- Pagination -->
            <div id="pagination"></div>
        </div>
    </div>

    <script>
    const ROWS_PER_PAGE = 15;
    const tbody  = document.getElementById('usersTable');
    const search = document.getElementById('searchInput');
    const role   = document.getElementById('roleFilter');
    const status = document.getElementById('statusFilter');
    const count  = document.getElementById('resultsCount');
    const pag    = document.getElementById('pagination');
    let currentPage = 1;

    function getVisibleRows() {
        const s = search.value.toLowerCase();
        const r = role.value;
        const st = status.value;
        return Array.from(tbody.querySelectorAll('tr[data-search]')).filter(tr => {
            const matchSearch = !s || tr.dataset.search.includes(s);
            const matchRole   = !r  || tr.dataset.role === r;
            const matchStatus = st === '' || tr.dataset.status === st;
            return matchSearch && matchRole && matchStatus;
        });
    }

    function render() {
        const rows = getVisibleRows();
        const totalPages = Math.ceil(rows.length / ROWS_PER_PAGE) || 1;
        if (currentPage > totalPages) currentPage = 1;
        const start = (currentPage - 1) * ROWS_PER_PAGE;
        const end   = start + ROWS_PER_PAGE;

        // Show/hide rows
        Array.from(tbody.querySelectorAll('tr[data-search]')).forEach(tr => tr.style.display = 'none');
        rows.forEach((tr, i) => { tr.style.display = (i >= start && i < end) ? '' : 'none'; });

        count.textContent = rows.length + ' مستخدم';

        // Pagination (standard IRBTableTools style)
        pag.innerHTML = '';
        if (totalPages > 1) {
            const toArabicDigits = (value) => String(value).replace(/[0-9]/g, (digit) => ({
                '0': '٠', '1': '١', '2': '٢', '3': '٣', '4': '٤', '5': '٥', '6': '٦', '7': '٧', '8': '٨', '9': '٩'
            }[digit]));

            const startIndex = toArabicDigits((currentPage - 1) * ROWS_PER_PAGE + 1);
            const endIndex = toArabicDigits(Math.min(currentPage * ROWS_PER_PAGE, rows.length));
            const totalLabel = toArabicDigits(rows.length);
            const currentPageLabel = toArabicDigits(currentPage);
            const totalPageLabel = toArabicDigits(totalPages);

            pag.innerHTML = [
                '<div class="irb-pagination__bar">',
                '<div class="irb-pagination__meta">',
                '<span class="irb-pagination__chip">عرض ' + startIndex + ' - ' + endIndex + ' من ' + totalLabel + '</span>',
                '<span class="irb-pagination__chip irb-pagination__chip--soft">' + currentPageLabel + ' / ' + totalPageLabel + '</span>',
                '</div>',
                '<div class="irb-pagination__controls">',
                '<button type="button" class="irb-pagination__arrow" data-page="prev" ' + (currentPage === 1 ? 'disabled' : '') + ' aria-label="الصفحة السابقة"><i class="fa-solid fa-chevron-right"></i></button>',
                '<button type="button" class="irb-pagination__arrow" data-page="next" ' + (currentPage === totalPages ? 'disabled' : '') + ' aria-label="الصفحة التالية"><i class="fa-solid fa-chevron-left"></i></button>',
                '</div>',
                '</div>'
            ].join('');

            pag.querySelectorAll('[data-page]').forEach((button) => {
                button.addEventListener('click', () => {
                    const target = button.getAttribute('data-page');
                    if (target === 'prev') currentPage = Math.max(1, currentPage - 1);
                    else if (target === 'next') currentPage = Math.min(totalPages, currentPage + 1);
                    render();
                });
            });
        }
    }

    search.addEventListener('input', () => { currentPage = 1; render(); });
    role.addEventListener('change',   () => { currentPage = 1; render(); });
    status.addEventListener('change', () => { currentPage = 1; render(); });
    render();

    // Modal
    function confirmAction(title, msg, url, icon, btnClass) {
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalMsg').textContent   = msg;
        document.getElementById('modalIcon').textContent  = icon || '❓';
        const btn = document.getElementById('modalConfirmBtn');
        btn.href  = url;
        btn.className = 'modal-confirm' + (btnClass ? ' ' + btnClass : '');
        document.getElementById('confirmModal').classList.add('open');
    }
    function closeModal() {
        document.getElementById('confirmModal').classList.remove('open');
    }
    document.getElementById('confirmModal').addEventListener('click', e => {
        if (e.target === document.getElementById('confirmModal')) closeModal();
    });
    </script>
</body>
</html>