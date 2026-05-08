<?php
// Require the main initialization file
require_once __DIR__ . '/../../init.php';

// Secure the page
Auth::checkRole(['student']);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['form_source']) && $_POST['form_source'] === 'apply_research_form') {

    $errors = [];

    // --- Validation Logic ---
    if (empty($_POST['title'])) {
        array_push($errors, "عنوان البحث فارغ");
    } elseif (mb_strlen($_POST['title']) < 3) {
        array_push($errors, "عنوان البحث لا يمكن أن يكون أقل من 3 حروف");
    } elseif (mb_strlen($_POST['title']) > 80) {
        array_push($errors, "عنوان البحث لا يمكن أن يكون أكثر من 80 حرف");
    }

    if (empty($_POST['principal_investigator'])) {
        array_push($errors, "حقل اسم الباحث الرئيسي فارغ");
    } elseif (mb_strlen($_POST['principal_investigator']) < 3) {
        array_push($errors, "اسم الباحث الرئيسي لا يمكن أن يكون أقل من 3 حروف");
    } elseif (mb_strlen($_POST['principal_investigator']) > 80) {
        array_push($errors, "اسم الباحث الرئيسي لا يمكن أن يكون أكثر من 80 حرف");
    }

    if (empty($_POST['co_investigators'])) {
        array_push($errors, "حقل المشاركين في البحث فارغ");
    }

    $keywords_array = [];
    if (empty($_POST['keywords'])) {
        array_push($errors, "حقل الكلمات المفتاحية فارغ");
    } else {
        $keywords_array = array_values(
            array_filter(
                array_map('trim', explode(',', $_POST['keywords']))
            )
        );
        if (count($keywords_array) < 5) {
            array_push($errors, "يجب إدخال 5 كلمات مفتاحية على الأقل");
        }
    }

    // --- File Validation ---
    $allowed_types = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    $max_size = 4 * 1024 * 1024; // 4MB

    $file_fields = [
        'protocol' => 'نموذج البروتوكول',
        'conflict_of_interest' => 'إقرار تضارب المصالح',
        'irb_checklist' => 'قائمة مراجعة IRB',
        'pi_consent' => 'موافقة الباحث الرئيسي',
        'patient_consent' => 'موافقة المريض',
        'photos_biopsies_consent' => 'موافقة الصور والخزعات',
        'protocol_review_app' => 'طلب مراجعة البروتوكول',
    ];

    foreach ($file_fields as $field_name => $field_label) {
        if (empty($_FILES[$field_name]["name"])) {
            array_push($errors, "$field_label: الملف مطلوب");
        } elseif (!in_array($_FILES[$field_name]["type"], $allowed_types)) {
            array_push($errors, "$field_label: يُسمح فقط بملفات PDF أو Word");
        } elseif ($_FILES[$field_name]["size"] > $max_size) {
            array_push($errors, "$field_label: حجم الملف يجب أن يكون أقل من 4 ميجابايت");
        }
    }

    // --- Failed Validation Redirect ---
    if (count($errors) > 0) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = [
            'title' => $_POST['title'] ?? '',
            'principal_investigator' => $_POST['principal_investigator'] ?? '',
            'co_investigators' => $_POST['co_investigators'] ?? '',
            'keywords' => $_POST['keywords'] ?? '',
        ];
        header("Location: apply.php");
        exit;
    }

    // --- Success Data Processing ---
    $title = $_POST['title'];
    $principal_investigator = $_POST['principal_investigator'];

    $co_investigators_array = array_values(
        array_filter(
            array_map('trim', explode(',', $_POST['co_investigators']))
        )
    );
    $co_investigators_json = json_encode($co_investigators_array, JSON_UNESCAPED_UNICODE);

    $student_id = Auth::user()['id'];
    $database = new Database();
    $conn = $database->getconn();

    // 1. Insert Application
    $sql = "INSERT INTO applications (title, principal_investigator, co_investigators, student_id) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $title, $principal_investigator, $co_investigators_json, $student_id);
    $stmt->execute();
    $stmt->close();

    $last_id = $conn->insert_id;
    $year = date("Y");
    $serial_number = "IRB-$year-" . str_pad($last_id, 5, "0", STR_PAD_LEFT);

    // 2. Update Serial Number
    $updateSql = "UPDATE applications SET serial_number = ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("si", $serial_number, $last_id);
    $updateStmt->execute();
    $updateStmt->close();

    // 3. Insert Keywords
    foreach ($keywords_array as $keyword) {
        $sqlKw = "INSERT INTO Keywords (application_id, serial_number, keyword) VALUES (?, ?, ?)";
        $stmtKw = $conn->prepare($sqlKw);
        $stmtKw->bind_param("iss", $last_id, $serial_number, $keyword);
        $stmtKw->execute();
        $stmtKw->close();
    }

    // 4. File Uploading
    $documents_dir = __DIR__ . "/../../uploads/documents/$last_id/";
    $documents_dir_db = "uploads/documents/$last_id/";

    if (!is_dir($documents_dir)) {
        mkdir($documents_dir, 0755, true);
    }

    $docSql = "INSERT INTO documents (application_id, document_type, file_path) VALUES (?, ?, ?)";
    $docStmt = $conn->prepare($docSql);

    foreach ($file_fields as $field_name => $field_label) {
        $file_name = basename($_FILES[$field_name]["name"]);
        $abs_destination = $documents_dir . $last_id . "_" . $field_name . "_" . $file_name;
        $db_path = $documents_dir_db . $last_id . "_" . $field_name . "_" . $file_name;

        if (move_uploaded_file($_FILES[$field_name]["tmp_name"], $abs_destination)) {
            $docStmt->bind_param("iss", $last_id, $field_name, $db_path);
            $docStmt->execute();
        }
    }
    $docStmt->close();

    // 5. Insert Log
    $logs = [
        "application_id" => $last_id,
        "user_id" => $student_id,
        "action" => "تم تقديم البحث بنجاح ورفع المستندات",
        "type" => "submission"
    ];
    $database->insert("logs", $logs);

    // Clear Sessions
    $_SESSION['form_errors'] = [];
    $_SESSION['form_data'] = [];

    // --- Render Success View ---
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تم تقديم الطلب بنجاح | النظام الرقمي</title>

        <!-- Fonts and Icons -->
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

        <!-- Core Stylesheets -->
        <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
        <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">

        <!-- Page Specific Stylesheet -->
        <link rel="stylesheet" href="/irb-digital-system/assets/css/student/apply_success.css">
    </head>

    <body>

        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="content">
            <div class="success-wrapper">
                <div class="success-card">

                    <div class="icon-box">
                        <i class="fa-solid fa-check"></i>
                    </div>

                    <h1 class="success-title">تم استلام طلبك بنجاح!</h1>
                    <p class="success-message">لقد تم تسجيل طلب البحث الخاص بك في النظام وإرفاق كافة الوثائق بنجاح. يرجى
                        الاحتفاظ برقم المرجع الموضح أدناه للمتابعة الدورية لحالة طلبك.</p>

                    <div class="serial-badge">
                        <i class="fa-solid fa-hashtag"></i> <?= htmlspecialchars($serial_number) ?>
                    </div>

                    <div class="info-alert">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>سيتم مراجعة الملفات المرفقة من قبل لجنة الأخلاقيات (IRB) وإشعارك بالنتيجة قريباً.</span>
                    </div>

                    <div class="action-buttons">
                        <a href="dashboard.php" class="btn-secondary">
                            <i class="fa-solid fa-gauge-high"></i> لوحة التحكم
                        </a>
                        <a href="apply.php" class="btn-primary">
                            <i class="fa-solid fa-file-circle-plus"></i> تقديم طلب آخر
                        </a>
                    </div>

                </div>
            </div>
        </div>

    </body>

    </html>
    <?php
} else {
    // If accessed directly without POST, redirect to apply
    header("Location: apply.php");
    exit;
}
?>