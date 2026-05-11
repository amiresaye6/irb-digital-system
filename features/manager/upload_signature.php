<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../includes/irb_helpers.php';
require_once __DIR__ . "/../../classes/Auth.php";
Auth::checkRole(['manager']);

$db   = new Database();
$conn = $db->conn;

$message = '';
$msgType = '';

// Fetch existing signature
$sig_stmt = $conn->prepare("SELECT signature_url FROM signatures WHERE userId = ? LIMIT 1");
$sig_stmt->bind_param("i", $_SESSION['user_id']);
$sig_stmt->execute();
$sig_row = $sig_stmt->get_result()->fetch_assoc();
$existingSig = $sig_row['signature_url'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sig_image'])) {
    $user_id    = $_SESSION['user_id'];
    $target_dir = __DIR__ . '/../../uploads/signatures/';
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $file_name   = "sig_user_{$user_id}.png";
    $target_file = $target_dir . $file_name;
    $db_path     = "../../uploads/signatures/{$file_name}";

    // Validate it's actually an image
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES['sig_image']['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/jpg'])) {
        $message = 'يرجى رفع ملف صورة (PNG أو JPG) فقط.';
        $msgType = 'error';
    } elseif ($_FILES['sig_image']['size'] > 2 * 1024 * 1024) {
        $message = 'حجم الملف يجب أن يكون أقل من 2 ميجابايت.';
        $msgType = 'error';
    } elseif (move_uploaded_file($_FILES['sig_image']['tmp_name'], $target_file)) {
        $stmt = $conn->prepare(
            "INSERT INTO signatures (userId, signature_url)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE signature_url = ?"
        );
        $stmt->bind_param("iss", $user_id, $db_path, $db_path);
        $stmt->execute();
        $existingSig = $db_path;
        $message = 'تم تحديث توقيعك الإلكتروني بنجاح!';
        $msgType = 'success';
    } else {
        $message = 'فشل رفع الملف. تأكد من صلاحيات المجلد.';
        $msgType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التوقيع الإلكتروني | نظام إدارة الموافقات البحثية</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <style>
        body { background: var(--bg-page); }
        .content { margin-right: 260px; min-height: 100vh; padding: 40px 24px; display: flex; flex-direction: column; align-items: center; }
        .content > * { width: 100%; max-width: 700px; }

        /* Page title */
        .page-title { color: var(--primary-base); font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
        .page-title i { color: var(--accent-base); }
        .page-subtitle { color: var(--text-muted); font-size: 0.9rem; font-weight: 500; margin-bottom: 24px; }

        /* Flash */
        .flash { padding: 14px 18px; border-radius: var(--radius-md); font-weight: 700; font-size: 0.9rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
        .flash-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .flash-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        /* Cards */
        .card { background: var(--bg-surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border: 1px solid var(--border-light); padding: 30px; margin-bottom: 20px; }
        .card-header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid var(--border-light); }
        .card-header-icon { width: 46px; height: 46px; border-radius: var(--radius-md); background: rgba(26,188,156,0.1); color: var(--accent-base); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .card-header h3 { color: var(--primary-base); font-size: 1.1rem; font-weight: 800; margin: 0; }
        .card-header p  { color: var(--text-muted); font-size: 0.82rem; font-weight: 600; margin: 3px 0 0; }

        /* Upload zone */
        .upload-zone { border: 2.5px dashed rgba(26,188,156,0.4); border-radius: var(--radius-lg); padding: 36px 20px; text-align: center; background: rgba(26,188,156,0.02); cursor: pointer; transition: all 0.3s; position: relative; margin-bottom: 20px; }
        .upload-zone:hover, .upload-zone.drag-over { border-color: var(--accent-base); background: rgba(26,188,156,0.06); }
        .upload-zone input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .upload-zone-icon { font-size: 2.5rem; color: var(--accent-base); margin-bottom: 12px; }
        .upload-zone-text { font-weight: 700; color: var(--primary-base); font-size: 0.95rem; margin-bottom: 6px; }
        .upload-zone-hint { font-size: 0.8rem; color: var(--text-muted); font-weight: 600; }

        /* Preview */
        .preview-area { border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 20px; background: repeating-conic-gradient(#f5f5f5 0% 25%, #fff 0% 50%) 0 0 / 20px 20px; text-align: center; min-height: 120px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; }
        .preview-area img { max-height: 120px; max-width: 100%; filter: drop-shadow(0 4px 10px rgba(0,0,0,0.12)); }
        .preview-placeholder { color: var(--text-muted); font-size: 0.88rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 8px; }
        .preview-placeholder i { font-size: 2rem; opacity: 0.3; }

        /* Existing sig */
        .current-sig-card { background: linear-gradient(135deg, rgba(26,188,156,0.05) 0%, #fff 100%); border: 1px solid rgba(26,188,156,0.2); border-radius: var(--radius-lg); padding: 24px; margin-bottom: 20px; }
        .current-sig-label { font-size: 0.82rem; font-weight: 800; color: var(--accent-base); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 14px; display: flex; align-items: center; gap: 7px; }
        .current-sig-preview { display: flex; justify-content: center; background: repeating-conic-gradient(#f5f5f5 0% 25%, #fff 0% 50%) 0 0 / 20px 20px; padding: 20px; border-radius: var(--radius-md); }
        .current-sig-preview img { max-height: 100px; max-width: 100%; }

        /* Help note */
        .help-note { background: rgba(44,62,80,0.04); border-right: 4px solid var(--primary-base); padding: 12px 16px; border-radius: 0 var(--radius-md) var(--radius-md) 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 600; margin-bottom: 22px; }

        /* Submit btn */
        .btn-submit { width: 100%; padding: 14px; background: linear-gradient(135deg, var(--primary-base), var(--accent-base)); color: white; border: none; border-radius: var(--radius-md); font-family: inherit; font-weight: 800; font-size: 1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; transition: all var(--transition-smooth); text-decoration: none !important; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(26,188,156,0.35); }

        @media(max-width: 992px) { .content { margin-right: 0; padding: 24px 14px; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <h2 class="page-title"><i class="fa-solid fa-signature"></i> التوقيع الإلكتروني</h2>
        <p class="page-subtitle">أضف توقيعك الإلكتروني الذي سيظهر تلقائياً على شهادات الاعتماد المُصدرة</p>

        <?php if ($message): ?>
            <div class="flash flash-<?= $msgType ?>">
                <i class="fa-solid <?= $msgType === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($existingSig): ?>
            <div class="current-sig-card">
                <div class="current-sig-label"><i class="fa-solid fa-check-circle"></i> التوقيع الحالي المحفوظ</div>
                <div class="current-sig-preview">
                    <img src="/irb-digital-system/<?= ltrim(str_replace('../../', '', $existingSig), '/') ?>" alt="توقيعي الحالي">
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="card-header-icon"><i class="fa-solid fa-pen-nib"></i></div>
                <div>
                    <h3>رفع توقيع جديد</h3>
                    <p>سيتم استبدال التوقيع الحالي بالملف الجديد</p>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data" id="sigForm">
                <div class="help-note">
                    <i class="fa-solid fa-lightbulb"></i>
                    يُفضل استخدام صيغة <strong>PNG</strong> بخلفية شفافة للحصول على أفضل نتيجة على الشهادات. الحجم الأقصى: 2 ميجابايت.
                </div>

                <div class="upload-zone" id="uploadZone">
                    <input type="file" name="sig_image" id="sigInput" accept="image/png,image/jpeg,image/jpg" required>
                    <div class="upload-zone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <div class="upload-zone-text">اسحب وأفلت صورة التوقيع هنا</div>
                    <div class="upload-zone-hint">أو انقر للاختيار من جهازك • PNG / JPG</div>
                </div>

                <div class="preview-area" id="previewArea">
                    <div class="preview-placeholder" id="previewPlaceholder">
                        <i class="fa-regular fa-image"></i>
                        <span>ستظهر معاينة توقيعك هنا</span>
                    </div>
                    <img id="previewImg" src="" alt="معاينة" style="display:none;">
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ التوقيع واعتماده
                </button>
            </form>
        </div>
    </div>

    <script>
        const input       = document.getElementById('sigInput');
        const zone        = document.getElementById('uploadZone');
        const previewImg  = document.getElementById('previewImg');
        const placeholder = document.getElementById('previewPlaceholder');

        function showPreview(file) {
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                placeholder.style.display = 'none';
                // Update zone text
                zone.querySelector('.upload-zone-text').textContent = file.name;
            };
            reader.readAsDataURL(file);
        }

        input.addEventListener('change', e => showPreview(e.target.files[0]));

        zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
        zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
        zone.addEventListener('drop', e => {
            e.preventDefault();
            zone.classList.remove('drag-over');
            if (e.dataTransfer.files[0]) {
                // Create a DataTransfer to assign to input
                const dt = new DataTransfer();
                dt.items.add(e.dataTransfer.files[0]);
                input.files = dt.files;
                showPreview(e.dataTransfer.files[0]);
            }
        });
    </script>
</body>
</html>