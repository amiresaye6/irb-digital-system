<?php
require_once "../init.php";
require_once __DIR__ . "/../classes/Auth.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
    header('Location: ../features/auth/login.php');
    exit;
}

$id     = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$dbobj  = new Database();
$user   = $dbobj->selectById("users", $id);
$success = $_SESSION['success'] ?? '';
$errors  = $_SESSION['errors']  ?? [];
unset($_SESSION['success'], $_SESSION['errors']);

$isStudent = ($role === 'student');

$rolesAr = [
    'student'        => 'طالب / باحث',
    'reviewer'       => 'مراجع علمي',
    'sample_officer' => 'ضابط عينات',
    'manager'        => 'مدير اللجنة',
    'super_admin'    => 'مدير عام',
];
$roleColors = [
    'student'        => '#2980b9',
    'reviewer'       => '#1abc9c',
    'sample_officer' => '#e67e22',
    'manager'        => '#8e44ad',
    'super_admin'    => '#c0392b',
];

// Build avatar initials from full name
$nameParts = explode(' ', trim($user['full_name'] ?? 'U N'));
$initials  = mb_strtoupper(mb_substr($nameParts[0] ?? 'U', 0, 1, 'UTF-8') . mb_substr($nameParts[1] ?? 'N', 0, 1, 'UTF-8'), 'UTF-8');
$roleColor = $roleColors[$role] ?? '#2c3e50';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي | نظام إدارة الموافقات البحثية</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../includes/style.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        body { background: var(--bg-page); }
        .content { margin-right: 260px; min-height: 100vh; padding: 36px 30px; display: flex; flex-direction: column; align-items: center; }
        .content > * { width: 100%; max-width: 1100px; }

        /* Page title */
        .page-title { color: var(--primary-base); font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
        .page-title i { color: var(--accent-base); }
        .page-subtitle { color: var(--text-muted); font-size: 0.9rem; font-weight: 500; margin-bottom: 24px; }

        /* Toasts */
        .toast { padding: 14px 18px; border-radius: var(--radius-md); font-weight: 700; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
        .toast-success { background: rgba(46,204,113,0.1); color: #27ae60; border: 1px solid rgba(46,204,113,0.2); }
        .toast-error   { background: rgba(231,76,60,0.1);  color: #c0392b; border: 1px solid rgba(231,76,60,0.2); }
        @keyframes slideDown { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }

        /* Two-column layout */
        .profile-grid { display: grid; grid-template-columns: 290px 1fr; gap: 24px; align-items: start; }
        @media(max-width: 900px) { .profile-grid { grid-template-columns: 1fr; } }

        /* LEFT: Identity card */
        .identity-card { background: var(--bg-surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border: 1px solid var(--border-light); overflow: hidden; position: sticky; top: 24px; }
        .identity-banner { height: 90px; background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-base) 100%); position: relative; }
        .avatar-circle { width: 88px; height: 88px; border-radius: 50%; background: <?= $roleColor ?>; color: white; font-size: 1.8rem; font-weight: 800; display: flex; align-items: center; justify-content: center; border: 4px solid white; box-shadow: 0 6px 20px rgba(0,0,0,0.15); position: absolute; bottom: -44px; right: 50%; transform: translateX(50%); letter-spacing: 2px; }
        .identity-body { padding: 56px 22px 26px; text-align: center; }
        .identity-name { font-size: 1.15rem; font-weight: 800; color: var(--primary-dark); margin-bottom: 8px; }
        .identity-email { font-size: 0.82rem; color: var(--text-muted); font-weight: 600; margin-bottom: 14px; word-break: break-all; }
        .role-pill { display: inline-flex; align-items: center; gap: 6px; padding: 6px 16px; border-radius: 999px; color: white; font-size: 0.8rem; font-weight: 800; background: <?= $roleColor ?>; margin-bottom: 20px; }
        .divider { height: 1px; background: var(--border-light); margin: 0 0 20px; }
        .meta-item { display: flex; justify-content: space-between; align-items: center; font-size: 0.84rem; padding: 6px 0; color: var(--text-muted); }
        .meta-item strong { color: var(--text-main); font-weight: 700; }
        .status-pill { display: inline-flex; align-items: center; gap: 5px; font-size: 0.78rem; font-weight: 800; padding: 3px 10px; border-radius: 999px; }
        .status-active   { background: rgba(39,174,96,0.15); color: #27ae60; }
        .status-inactive { background: rgba(231,76,60,0.15); color: #e74c3c; }

        /* ID docs (students) */
        .id-docs { padding: 16px 22px 22px; border-top: 1px solid var(--border-light); }
        .id-docs-title { font-size: 0.8rem; font-weight: 800; color: var(--primary-base); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 14px; display: flex; align-items: center; gap: 6px; }
        .id-img { width: 100%; border-radius: var(--radius-md); border: 1px solid var(--border-light); height: 100px; object-fit: cover; margin-bottom: 10px; }
        .id-img-placeholder { height: 80px; border-radius: var(--radius-md); border: 1px dashed var(--border-dark); background: var(--bg-page); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 0.8rem; font-weight: 600; margin-bottom: 10px; }
        .id-label { font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-bottom: 6px; }

        /* RIGHT: Info + Edit */
        .right-col { display: flex; flex-direction: column; gap: 20px; }
        .card { background: var(--bg-surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border: 1px solid var(--border-light); padding: 28px; }
        .card-title { font-size: 1.05rem; font-weight: 800; color: var(--primary-base); border-right: 4px solid var(--accent-base); padding-right: 12px; margin-bottom: 22px; display: flex; align-items: center; gap: 10px; }

        .fields-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        @media(max-width: 600px) { .fields-grid { grid-template-columns: 1fr; } }
        .field { display: flex; flex-direction: column; gap: 5px; }
        .field label { font-size: 0.83rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.4px; }
        .field input, .field span { font-size: 1rem; font-weight: 700; color: var(--text-main); background: transparent; border: none; border-bottom: 1.5px solid var(--border-light); padding: 9px 0; transition: border-color 0.2s; }
        .field input:focus { outline: none; border-color: var(--accent-base); }
        .field input[readonly] { color: var(--text-muted); cursor: not-allowed; }
        .field-hint { font-size: 0.78rem; color: var(--text-muted); font-weight: 600; }
        .field-full { grid-column: 1 / -1; }

        .btn-row { display: flex; gap: 12px; margin-top: 6px; flex-wrap: wrap; }
        .btn-save { background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); color: white; border: none; padding: 11px 28px; border-radius: var(--radius-md); font-family: inherit; font-weight: 800; font-size: 0.92rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.25s; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(26,188,156,0.35); }

        /* Password section */
        .pwd-toggle { display: flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; padding: 12px 16px; border-radius: var(--radius-md); border: 1.5px dashed rgba(26,188,156,0.3); background: rgba(26,188,156,0.03); color: var(--primary-base); font-weight: 700; font-size: 0.9rem; transition: 0.2s; }
        .pwd-toggle:hover { background: rgba(26,188,156,0.08); }
        .pwd-toggle i { color: var(--accent-base); }
        .pwd-fields { display: none; padding-top: 18px; }
        .pwd-fields.open { display: block; }
        .pwd-fields .field input { border: 1.5px solid var(--border-light); border-radius: 8px; padding: 10px 14px; width: 100%; }
        .pwd-fields .field input:focus { border-color: var(--accent-base); }

        /* Info shield */
        .shield-note { display: flex; align-items: center; gap: 12px; padding: 13px 16px; background: rgba(26,188,156,0.04); border: 1px dashed rgba(26,188,156,0.25); border-radius: var(--radius-md); font-size: 0.83rem; color: var(--text-muted); font-weight: 600; margin-top: 4px; }
        .shield-note i { color: var(--accent-base); flex-shrink: 0; }

        @media(max-width: 992px) { .content { margin-right: 0; padding: 22px 14px; } }
        @media(max-width: 900px) { .identity-card { position: relative; top: auto; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-id-badge"></i> الملف الشخصي</h2>
        <p class="page-subtitle">استعرض وقم بتحديث بياناتك الأكاديمية والشخصية</p>

        <?php if (!empty($success)): ?>
            <div class="toast toast-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $err): ?>
                <div class="toast toast-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="profile-grid">

            <!-- LEFT: Identity Card -->
            <div class="identity-card">
                <div class="identity-banner">
                    <div class="avatar-circle"><?= $initials ?></div>
                </div>
                <div class="identity-body">
                    <div class="identity-name"><?= htmlspecialchars($user['full_name']) ?></div>
                    <div class="identity-email"><?= htmlspecialchars($user['email']) ?></div>
                    <span class="role-pill">
                        <i class="fa-solid fa-shield-halved"></i>
                        <?= $rolesAr[$role] ?? $role ?>
                    </span>
                    <div class="divider"></div>
                    <div class="meta-item">
                        <span>حالة الحساب</span>
                        <span class="status-pill <?= $user['is_active'] ? 'status-active' : 'status-inactive' ?>">
                            <i class="fa-solid <?= $user['is_active'] ? 'fa-circle-check' : 'fa-clock' ?>"></i>
                            <?= $user['is_active'] ? 'نشط' : 'غير مفعّل' ?>
                        </span>
                    </div>
                    <?php if (!empty($user['national_id'])): ?>
                    <div class="meta-item">
                        <span>الرقم القومي</span>
                        <strong><?= htmlspecialchars(substr($user['national_id'], 0, 6)) ?>***</strong>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['phone_number'])): ?>
                    <div class="meta-item">
                        <span>رقم الهاتف</span>
                        <strong><?= htmlspecialchars($user['phone_number']) ?></strong>
                    </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <span>تاريخ الانضمام</span>
                        <strong><?= date('Y/m/d', strtotime($user['created_at'])) ?></strong>
                    </div>
                </div>

                <?php if ($isStudent && (!empty($user['id_front_url']) || !empty($user['id_back_url']))): ?>
                <div class="id-docs">
                    <div class="id-docs-title"><i class="fa-solid fa-id-card"></i> وثائق الهوية</div>
                    <div class="id-label">وجه البطاقة</div>
                    <?php if (!empty($user['id_front_url'])): ?>
                        <img src="../<?= htmlspecialchars($user['id_front_url']) ?>" class="id-img" alt="وجه البطاقة">
                    <?php else: ?>
                        <div class="id-img-placeholder"><i class="fa-regular fa-image"></i> لا توجد صورة</div>
                    <?php endif; ?>
                    <div class="id-label">ظهر البطاقة</div>
                    <?php if (!empty($user['id_back_url'])): ?>
                        <img src="../<?= htmlspecialchars($user['id_back_url']) ?>" class="id-img" alt="ظهر البطاقة">
                    <?php else: ?>
                        <div class="id-img-placeholder"><i class="fa-regular fa-image"></i> لا توجد صورة</div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Edit Forms -->
            <div class="right-col">

                <!-- Profile Edit Card -->
                <div class="card">
                    <div class="card-title"><i class="fa-solid fa-user-pen"></i> تحديث البيانات الشخصية</div>
                    <form action="update_profile.php" method="POST">
                        <div class="fields-grid">
                            <div class="field">
                                <label>الاسم الكامل</label>
                                <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="field">
                                <label>البريد الإلكتروني</label>
                                <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
                                <span class="field-hint">لا يمكن تغيير البريد — تواصل مع الدعم الفني</span>
                            </div>
                            <div class="field">
                                <label>رقم الهاتف</label>
                                <input type="text" name="phone_number" value="<?= htmlspecialchars($user['phone_number'] ?? '') ?>">
                            </div>
                            <div class="field">
                                <label>الرقم القومي</label>
                                <input type="text" value="<?= htmlspecialchars($user['national_id'] ?? '') ?>" readonly>
                                <span class="field-hint">لا يمكن تغيير الرقم القومي</span>
                            </div>
                            <div class="field">
                                <label>الكلية</label>
                                <input type="text" name="faculty" value="<?= htmlspecialchars($user['faculty'] ?? '') ?>" placeholder="مثال: كلية الطب">
                            </div>
                            <div class="field">
                                <label>القسم العلمي</label>
                                <input type="text" name="department" value="<?= htmlspecialchars($user['department'] ?? '') ?>" placeholder="مثال: قسم الباطنة">
                            </div>
                        </div>
                        <div class="btn-row" style="margin-top:22px;">
                            <button type="submit" class="btn-save"><i class="fa-solid fa-floppy-disk"></i> حفظ التغييرات</button>
                        </div>
                        <div class="shield-note" style="margin-top:18px;">
                            <i class="fa-solid fa-shield-alt"></i>
                            بياناتك محمية. لا يمكن تعديل البريد الإلكتروني أو الرقم القومي إلا عبر الدعم الفني.
                        </div>
                    </form>
                </div>

                <!-- Password Change Card -->
                <div class="card">
                    <div class="card-title"><i class="fa-solid fa-lock"></i> تغيير كلمة المرور</div>
                    <div class="pwd-toggle" onclick="togglePwd()">
                        <i class="fa-solid fa-chevron-down" id="pwdChevron"></i>
                        انقر لتغيير كلمة المرور الخاصة بك
                    </div>
                    <div class="pwd-fields" id="pwdFields">
                        <form action="update_password.php" method="POST" style="margin-top:0">
                            <div class="fields-grid" style="padding-top:4px;">
                                <div class="field field-full">
                                    <label>كلمة المرور الحالية</label>
                                    <input type="password" name="current_password" placeholder="••••••••" required>
                                </div>
                                <div class="field">
                                    <label>كلمة المرور الجديدة</label>
                                    <input type="password" name="new_password" placeholder="••••••••" required>
                                </div>
                                <div class="field">
                                    <label>تأكيد كلمة المرور</label>
                                    <input type="password" name="confirm_password" placeholder="••••••••" required>
                                </div>
                            </div>
                            <div class="btn-row" style="margin-top:18px;">
                                <button type="submit" class="btn-save" style="background:linear-gradient(135deg,#e74c3c,#c0392b)">
                                    <i class="fa-solid fa-key"></i> تحديث كلمة المرور
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        function togglePwd() {
            const fields   = document.getElementById('pwdFields');
            const chevron  = document.getElementById('pwdChevron');
            const isOpen   = fields.classList.toggle('open');
            chevron.style.transform = isOpen ? 'rotate(180deg)' : '';
            chevron.style.transition = 'transform 0.3s ease';
        }
    </script>
</body>
</html>

