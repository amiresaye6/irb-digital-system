<?php
session_start();
require_once "../../init.php";
require_once "../../classes/Database.php";
require_once "../../classes/Auth.php";

Auth::checkRole(['super_admin', 'manager']);

$db = new Database();
$conn = $db->getconn();

$userId = (int)($_GET['id'] ?? 0);
$user = null;

if ($userId) {
    $res = $conn->query("SELECT * FROM users WHERE id = $userId");
    $user = $res->fetch_assoc();
}

if (!$user) {
    $_SESSION['error'] = "المستخدم غير موجود.";
    header("Location: manage_users.php");
    exit();
}

$roleTranslations = [
    'admin'          => 'مسؤول نظام',
    'super_admin'    => 'مشرف عام',
    'manager'        => 'مدير',
    'reviewer'       => 'مراجع',
    'sample_officer' => 'ضابط عينات',
    'student'        => 'باحث'
];

$errors = $_SESSION['errors'] ?? [];
$success = $_SESSION['success'] ?? '';
unset($_SESSION['errors'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل مستخدم | IRB Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../includes/style.css"> <!-- Fixed sidebar issues -->
    <link rel="stylesheet" href="../../assets/css/global.css">
    <style>
        body { background: var(--bg-page); }
        .content { margin-right: 260px; min-height: 100vh; padding: 40px 24px; display: flex; flex-direction: column; align-items: center; }
        
        .page-header { width: 100%; max-width: 800px; margin-bottom: 25px; }
        .page-title { color: var(--primary-base); font-weight: 800; display: flex; align-items: center; gap: 12px; font-size: 1.8rem; margin: 0; }
        .page-title i { color: var(--accent-base); }
        
        .form-card {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.95) 0%, rgba(248, 250, 252, 0.9) 100%);
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            padding: 40px;
            width: 100%;
            max-width: 800px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
        }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .form-group-full { grid-column: 1 / -1; }

        .field { display: flex; flex-direction: column; gap: 10px; }
        .field label { font-weight: 800; font-size: 1.05rem; color: var(--primary-dark); display: flex; align-items: center; gap: 8px; }
        .field label i { color: var(--accent-base); font-size: 1.1rem; }
        
        .field input, .field select {
            padding: 14px 18px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            font-family: inherit;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-main);
            background: #fff;
            transition: all 0.3s;
        }
        .field input:focus, .field select:focus {
            outline: none;
            border-color: var(--accent-base);
            box-shadow: 0 0 0 4px rgba(26, 188, 156, 0.15);
        }

        .form-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 40px; padding-top: 25px; border-top: 2px dashed #e2e8f0; }
        
        .btn-cancel {
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 800;
            font-size: 1.1rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 12px;
            transition: 0.3s;
        }
        .btn-cancel:hover { background: #f1f5f9; color: var(--primary-dark); }
        
        .btn-submit {
            background: linear-gradient(135deg, var(--primary-base), var(--accent-base));
            color: white;
            border: none;
            padding: 14px 32px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 1.1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 6px 15px rgba(26, 188, 156, 0.25);
            transition: all 0.3s;
        }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(26, 188, 156, 0.35); }

        @media (max-width: 768px) {
            .content { margin-right: 0; padding: 20px 15px; }
            .form-grid { grid-template-columns: 1fr; }
            .form-card { padding: 25px; }
            .form-actions { flex-direction: column-reverse; gap: 20px; }
            .btn-submit, .btn-cancel { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <?php include "../../includes/sidebar.php"; ?>
    
    <div class="content">
        <div class="page-header">
            <h1 class="page-title"><i class="fa-solid fa-user-pen"></i> تعديل بيانات المستخدم</h1>
        </div>

        <div class="form-card">
            <form action="update_user.php" method="POST">
                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                
                <div class="form-grid">
                    <div class="field form-group-full">
                        <label><i class="fa-solid fa-user"></i> الاسم الكامل</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    
                    <div class="field">
                        <label><i class="fa-solid fa-envelope"></i> البريد الإلكتروني</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    
                    <div class="field">
                        <label><i class="fa-solid fa-id-card-clip"></i> الصلاحية</label>
                        <select name="role">
                            <?php foreach ($roleTranslations as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $user['role'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="field">
                        <label><i class="fa-solid fa-id-card"></i> الرقم القومي</label>
                        <input type="text" name="national_id" value="<?= htmlspecialchars($user['national_id']) ?>">
                    </div>
                    
                    <div class="field">
                        <label><i class="fa-solid fa-phone"></i> رقم الهاتف</label>
                        <input type="text" name="phone_number" value="<?= htmlspecialchars($user['phone_number']) ?>" dir="ltr">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="manage_users.php" class="btn-cancel"><i class="fa-solid fa-arrow-right-long"></i> تراجع وإلغاء</a>
                    <button type="submit" class="btn-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
