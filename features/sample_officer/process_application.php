<?php
// Include initialization which loads env, Database, Auth, and starts session
require_once __DIR__ . '/../../init.php';

// Protect route using Auth class
Auth::checkRole(['sample_officer']);

$db = new Database();
$conn = $db->getconn();
$user = Auth::user();
$officer_id = $user['id'];
$app_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Fetch application using DB class
$application = $db->selectById('applications', $app_id);

$valid_stages = ['awaiting_sample_calc', 'awaiting_sample_payment'];
if (!$application || !in_array($application['current_stage'], $valid_stages)) {
    // Send a 404 status code and redirect to the centralized 404 page
    http_response_code(404);
    header("Location: /irb-digital-system/404.php");
    exit;
}

// Fetch Student Name
$student = $db->selectById('users', $application['student_id']);
$application['student_name'] = $student ? $student['full_name'] : 'غير معروف';

// Determine Mode (New vs Edit)
$is_edit = ($application['current_stage'] === 'awaiting_sample_payment');
$sample_data = ['calculated_size' => '', 'sample_amount' => '', 'notes' => ''];
$existing_sample_id = null;

if ($is_edit) {
    // Fetch specific sample calculation using safe manual query (since DB class selectWhere doesn't support multiple ANDs)
    $app_id_esc = $conn->real_escape_string($app_id);
    $officer_id_esc = $conn->real_escape_string($officer_id);
    $query = "SELECT * FROM sample_sizes WHERE application_id = '$app_id_esc' AND sampler_id = '$officer_id_esc' LIMIT 1";

    $sampRes = $conn->query($query);
    if ($sampRes && $sampRow = $sampRes->fetch_assoc()) {
        $sample_data = $sampRow;
        $existing_sample_id = $sampRow['id'];
    }
}

// Fetch ALL attached documents safely
$app_id_esc = $conn->real_escape_string($app_id);
$docQuery = "SELECT document_type, file_path FROM documents WHERE application_id = '$app_id_esc'";
$documentsResult = $conn->query($docQuery);
$documents = $documentsResult ? $documentsResult->fetch_all(MYSQLI_ASSOC) : [];

// Dictionary for translating document names to Arabic
$docLabels = [
    'research' => ['ملف البحث', 'fa-file-lines', '#2c3e50'],
    'protocol' => ['بروتوكول البحث', 'fa-file-medical', '#2c3e50'],
    'conflict_of_interest' => ['إقرار تعارض المصالح', 'fa-handshake-angle', '#e67e22'],
    'irb_checklist' => ['قائمة فحص IRB', 'fa-list-check', '#1abc9c'],
    'pi_consent' => ['موافقة الباحث الرئيسي', 'fa-user-pen', '#3498db'],
    'patient_consent' => ['نموذج موافقة المرضى', 'fa-clipboard-user', '#9b59b6'],
    'photos_biopsies_consent' => ['موافقة الصور والعينات', 'fa-camera', '#e74c3c'],
    'protocol_review_app' => ['نموذج مراجعة البروتوكول', 'fa-file-shield', '#16a085'],
];

$error = null;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $calculated_size = filter_input(INPUT_POST, 'calculated_size', FILTER_VALIDATE_INT);
    $sample_amount = filter_input(INPUT_POST, 'sample_amount', FILTER_VALIDATE_FLOAT);
    $notes = trim($_POST['notes'] ?? '');

    if ($calculated_size > 0 && $sample_amount >= 0) {
        try {
            // Start transaction manually since DB class doesn't wrap it
            $conn->begin_transaction();

            if ($is_edit && $existing_sample_id) {
                // UPDATE Existing Record using DB Class
                $db->updateById('sample_sizes', $existing_sample_id, [
                    'calculated_size' => $calculated_size,
                    'sample_amount' => $sample_amount,
                    'notes' => $notes
                ]);

                $logAction = "قام بتعديل حجم العينة إلى [$calculated_size] بتكلفة [$sample_amount] جنيه";
                $notifyMessage = "تم تحديث بيانات وتكلفة عينة بحثك (" . $application['serial_number'] . "). يرجى المراجعة وسداد الرسوم.";
                $redirectPage = "requests_history.php";
                $_SESSION['success'] = "تم تعديل بيانات العينة بنجاح.";
            } else {
                // INSERT New Record using DB Class
                $db->insert('sample_sizes', [
                    'application_id' => $app_id,
                    'sampler_id' => $officer_id,
                    'calculated_size' => $calculated_size,
                    'sample_amount' => $sample_amount,
                    'notes' => $notes
                ]);

                // Update application stage
                $db->updateById('applications', $app_id, [
                    'current_stage' => 'awaiting_sample_payment'
                ]);

                $logAction = "Sample size of [$calculated_size] calculated and updated by [" . $user['full_name'] . "]";
                $notifyMessage = "تم حساب حجم العينة لبحثك (" . $application['serial_number'] . "). يرجى المتابعة وسداد رسوم العينة المحددة.";
                $redirectPage = "dashboard.php";
                $_SESSION['success'] = "تم إدخال حجم العينة بنجاح، وتم إرسال إشعار للطالب للدفع.";
            }

            // Log the action (Audit Trail)
            $db->insert('logs', [
                'application_id' => $app_id,
                'user_id' => $officer_id,
                'action' => $logAction
            ]);

            // Notify the student
            $db->insert('notifications', [
                'user_id' => $application['student_id'],
                'application_id' => $app_id,
                'message' => $notifyMessage,
                'channel' => 'system'
            ]);

            $conn->commit();
            header("Location: " . $redirectPage);
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
        }
    } else {
        $error = "يرجى إدخال أرقام صحيحة وإيجابية لحجم العينة والمبلغ.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'تعديل بيانات العينة' : 'معالجة العينة' ?> -
        <?= htmlspecialchars($application['serial_number']) ?>
    </title>

    <!-- External Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- External Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/sampler/process_applications.css">
    <!-- New CSS File Included Here -->
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <div class="wrapper">

            <div class="page-header">
                <h2 class="page-title">
                    <i class="fa-solid <?= $is_edit ? 'fa-pen-to-square' : 'fa-file-invoice' ?>"></i>
                    <?= $is_edit ? 'تعديل بيانات العينة' : 'إدخال حساب العينة' ?>
                </h2>
                <a href="<?= $is_edit ? 'requests_history.php' : 'dashboard.php' ?>" class="btn-back">
                    <i class="fa-solid fa-arrow-right"></i> عودة للطابور
                </a>
            </div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Application Info Card -->
            <div class="info-card">
                <div class="info-grid">
                    <div class="info-item">
                        <label>رقم الملف</label>
                        <div><?= htmlspecialchars($application['serial_number']) ?></div>
                    </div>
                    <div class="info-item">
                        <label>الباحث الرئيسي</label>
                        <div><?= htmlspecialchars($application['principal_investigator']) ?></div>
                    </div>
                    <div class="info-item full-width">
                        <label>عنوان البحث</label>
                        <div><?= htmlspecialchars($application['title']) ?></div>
                    </div>
                </div>

                <h4 class="section-title"><i class="fa-solid fa-folder-open"></i> المرفقات العلمية
                    (<?= count($documents) ?>)</h4>

                <?php if (empty($documents)): ?>
                    <div class="no-docs"><i class="fa-solid fa-file-circle-xmark"></i>
                        <p>لا توجد مستندات مرفوعة لهذا البحث.</p>
                    </div>
                <?php else: ?>
                    <div class="docs-grid">
                        <?php foreach ($documents as $doc):
                            $type = $doc['document_type'];
                            $label = $docLabels[$type] ?? [$type, 'fa-file', '#7f8c8d'];
                            $filePath = '/irb-digital-system/' . htmlspecialchars($doc['file_path']);
                            $physicalPath = __DIR__ . '/../../' . $doc['file_path'];
                            ?>
                            <div class="doc-card">
                                <div class="doc-icon" style="background:<?= $label[2] ?>">
                                    <i class="fa-solid <?= $label[1] ?>"></i>
                                </div>

                                <div class="doc-info">
                                    <div class="doc-name"><?= htmlspecialchars($label[0]) ?></div>

                                    <?php if (file_exists($physicalPath)): ?>
                                        <div class="doc-actions">
                                            <a href="<?= $filePath ?>" target="_blank" class="doc-btn"
                                                title="استعراض في تبويب جديد">
                                                <i class="fa-solid fa-eye"></i> عرض
                                            </a>
                                            <a href="<?= $filePath ?>" download class="doc-btn" title="تحميل الملف لجهازك">
                                                <i class="fa-solid fa-download"></i> تحميل
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="alert-error"
                                            style="margin:0; padding:4px 8px; font-size:0.8rem; display:inline-block;">
                                            الملف غير متوفر حالياً
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Analysis Form Card -->
            <form method="POST" class="info-card <?= $is_edit ? 'edit-mode' : '' ?>">
                <h3 class="section-title">
                    <i class="fa-solid <?= $is_edit ? 'fa-pen-to-square' : 'fa-keyboard' ?>"></i>
                    <?= $is_edit ? 'تعديل نتيجة التحليل' : 'نتيجة التحليل التقني' ?>
                </h3>

                <div class="info-grid">
                    <div class="form-group">
                        <label for="calculated_size">حجم العينة المطلوب إحصائياً *</label>
                        <input type="number" id="calculated_size" name="calculated_size" class="form-control"
                            placeholder="مثال: 150" required min="1"
                            value="<?= htmlspecialchars($sample_data['calculated_size']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="sample_amount">التكلفة المالية (جنيه مصري) *</label>
                        <input type="number" step="0.01" id="sample_amount" name="sample_amount" class="form-control"
                            placeholder="مثال: 500.00" required min="0"
                            value="<?= htmlspecialchars($sample_data['sample_amount']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="notes">ملاحظات إضافية (اختياري)</label>
                    <textarea id="notes" name="notes" class="form-control"
                        placeholder="أضف أي توضيحات للطالب بخصوص طريقة الحساب..."><?= htmlspecialchars($sample_data['notes']) ?></textarea>
                </div>

                <button type="submit" class="btn-submit <?= $is_edit ? 'btn-warning' : '' ?>">
                    <i class="fa-solid <?= $is_edit ? 'fa-floppy-disk' : 'fa-paper-plane' ?>"></i>
                    <?= $is_edit ? 'حفظ التعديلات' : 'حفظ وإرسال الإشعار للطالب' ?>
                </button>
            </form>

        </div>
    </div>
</body>

</html>

