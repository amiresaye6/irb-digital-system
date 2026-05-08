<!-- depricated  -->


<?php
// Require the main initialization file
require_once __DIR__ . "/../../init.php";

// Secure the page
Auth::checkRole(['student']);

// Securely fetch user data using prepared statements
$id = Auth::user()['id'];
$db = new Database();
$conn = $db->getconn();

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle messages
$success = $_SESSION['success'] ?? '';
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['success'], $_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/profile.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">

        <!-- Alerts (Custom styled, NO Bootstrap) -->
        <?php if ($success): ?>
            <div class="irb-alert alert-success">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="irb-alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Welcome Banner (Consistent with Dashboard) -->
        <div class="welcome-banner">
            <div class="welcome-content">
                <div class="user-avatar">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="user-greeting">
                    <h1 class="greeting-title"><?= htmlspecialchars($user['full_name'] ?? 'مستخدم') ?></h1>
                    <div class="user-meta">
                        <span class="meta-item"><i class="fa-solid fa-envelope"></i>
                            <?= htmlspecialchars($user['email'] ?? '') ?></span>
                        <span class="meta-divider">•</span>
                        <span class="meta-item <?= $user['is_active'] ? 'text-success' : 'text-warning' ?>">
                            <i class="fa-solid <?= $user['is_active'] ? 'fa-circle-check' : 'fa-clock' ?>"></i>
                            <?= $user['is_active'] ? 'حساب نشط' : 'قيد التدقيق' ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="welcome-action">
                <button onclick="toggleModal(true)" class="btn-action">
                    <i class="fa-solid fa-user-pen"></i> تحديث البيانات
                </button>
            </div>
        </div>

        <div class="profile-layout-grid">

            <!-- Academic & Personal Info Card -->
            <div class="data-card">
                <div class="card-header-flex">
                    <h3 class="card-title-text"><i class="fa-solid fa-address-card"></i> المعلومات الأساسية</h3>
                </div>

                <div class="info-list">
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-user"></i> الاسم الكامل</span>
                        <span class="info-value"><?= htmlspecialchars($user['full_name'] ?? '—') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-envelope"></i> البريد الإلكتروني</span>
                        <span class="info-value" dir="ltr"><?= htmlspecialchars($user['email'] ?? '—') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-phone"></i> رقم الهاتف</span>
                        <span class="info-value"
                            dir="ltr"><?= htmlspecialchars($user['phone_number'] ?: 'غير مسجل') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-id-card"></i> الرقم القومي</span>
                        <span
                            class="info-value tracking-wide"><?= htmlspecialchars($user['national_id'] ?? '—') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-graduation-cap"></i> الكلية</span>
                        <span class="info-value"><?= htmlspecialchars($user['faculty'] ?: '—') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-building-user"></i> القسم</span>
                        <span class="info-value"><?= htmlspecialchars($user['department'] ?: '—') ?></span>
                    </div>
                </div>

                <div class="privacy-alert">
                    <i class="fa-solid fa-shield-halved"></i>
                    <p>لحماية خصوصيتك، لا يمكن تعديل الرقم القومي أو البريد الإلكتروني من هنا. يرجى التواصل مع الدعم
                        الفني للتعديل.</p>
                </div>
            </div>

            <!-- Documents Card -->
            <div class="data-card">
                <div class="card-header-flex">
                    <h3 class="card-title-text"><i class="fa-solid fa-image-portrait"></i> وثائق الهوية</h3>
                </div>

                <div class="doc-section">
                    <label class="doc-label">وجه البطاقة</label>
                    <?php if (!empty($user['id_front_url'])): ?>
                        <img src="../../<?= htmlspecialchars($user['id_front_url']) ?>" class="img-preview" alt="ID Front">
                    <?php else: ?>
                        <div class="img-placeholder"><i class="fa-solid fa-image"></i> لا توجد صورة</div>
                    <?php endif; ?>
                </div>

                <div class="doc-section" style="margin-top: 20px;">
                    <label class="doc-label">ظهر البطاقة</label>
                    <?php if (!empty($user['id_back_url'])): ?>
                        <img src="../../<?= htmlspecialchars($user['id_back_url']) ?>" class="img-preview" alt="ID Back">
                    <?php else: ?>
                        <div class="img-placeholder"><i class="fa-solid fa-image"></i> لا توجد صورة</div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3><i class="fa-solid fa-pen-to-square"></i> تحديث البيانات</h3>
                <button type="button" class="btn-close" onclick="toggleModal(false)"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>

            <form action="update_profile.php" method="POST" class="custom-form">
                <div class="form-group">
                    <label>الاسم الكامل</label>
                    <input type="text" name="full_name" class="form-input"
                        value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>رقم الهاتف</label>
                    <input type="text" name="phone_number" class="form-input"
                        value="<?= htmlspecialchars($user['phone_number'] ?? '') ?>" required dir="ltr">
                </div>

                <div class="form-group">
                    <label>الكلية</label>
                    <input type="text" name="faculty" class="form-input"
                        value="<?= htmlspecialchars($user['faculty'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>القسم العلمي</label>
                    <input type="text" name="department" class="form-input"
                        value="<?= htmlspecialchars($user['department'] ?? '') ?>">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="toggleModal(false)">إلغاء</button>
                    <button type="submit" class="btn-save">حفظ التغييرات</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleModal(show) {
            const modal = document.getElementById('editModal');
            if (show) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            } else {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        window.onclick = function (event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                toggleModal(false);
            }
        }
    </script>
</body>

</html>