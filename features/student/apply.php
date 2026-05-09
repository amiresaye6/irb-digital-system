<?php
// Require the main initialization file
require_once __DIR__ . "/../../init.php";
require_once __DIR__ . "/../../classes/Auth.php";

// Secure the page
Auth::checkRole(['student']);

$errors = $_SESSION['form_errors'] ?? [];
$data = $_SESSION['form_data'] ?? [];

// Clear sessions after reading
unset($_SESSION['form_errors'], $_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقديم طلب بحث جديد | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/student/apply.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">

        <div class="page-header">
            <h1 class="page-title"><i class="fa-solid fa-file-circle-plus"></i> تقديم بحث جديد</h1>
            <p class="page-subtitle">يرجى تعبئة بيانات المقترح البحثي ورفع المرفقات اللازمة لبدء المراجعة</p>
        </div>

        <div class="form-card">

            <!-- Visual Progress Stepper -->
            <div class="form-stepper">
                <div class="step active" id="indicator-step1">
                    <div class="step-icon">1</div>
                    <div class="step-text">البيانات الأساسية</div>
                </div>
                <div class="step-line"></div>
                <div class="step" id="indicator-step2">
                    <div class="step-icon">2</div>
                    <div class="step-text">المرفقات والوثائق</div>
                </div>
            </div>

            <!-- Global Errors Alert -->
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

            <form action="saveData.php" method="POST" enctype="multipart/form-data" id="researchForm">
                <input type="hidden" name="form_source" value="apply_research_form">

                <!-- ==============================
                     STEP 1: Basic Information
                     ============================== -->
                <div id="step1" class="form-step active">
                    <div class="form-section-header">
                        <h3>معلومات البحث</h3>
                        <p>أدخل عنوان البحث والكلمات المفتاحية بدقة.</p>
                    </div>

                    <div class="form-group">
                        <label class="form-label">عنوان البحث <span class="required">*</span></label>
                        <input type="text" name="title" class="form-control"
                            value="<?= htmlspecialchars($data['title'] ?? '') ?>" minlength="3" maxlength="80" required
                            placeholder="اكتب هنا عنوان البحث الكامل">
                    </div>

                    <div class="form-group">
                        <label class="form-label">الكلمات المفتاحية (الحد الأدنى 5 كلمات) <span
                                class="required">*</span></label>
                        <div id="keywordsWrapper" class="dynamic-wrapper">
                            <!-- Pre-generate 5 empty inputs to match requirements -->
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <div class="dynamic-row">
                                    <input type="text" class="form-control keyword-input"
                                        placeholder="كلمة مفتاحية <?= $i ?>" <?= $i <= 5 ? 'required' : '' ?>>
                                    <?php if ($i == 5): ?>
                                        <button type="button" class="btn-icon btn-add" onclick="addKeywordRow()"
                                            title="إضافة كلمة جديدة"><i class="fa-solid fa-plus"></i></button>
                                    <?php else: ?>
                                        <div class="icon-placeholder"></div>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="keywords" id="keywords_hidden"
                            value="<?= htmlspecialchars($data['keywords'] ?? '') ?>">
                    </div>

                    <div class="form-section-header" style="margin-top: 40px;">
                        <h3>فريق البحث</h3>
                        <p>بيانات الباحث الرئيسي والمشاركين.</p>
                    </div>

                    <div class="form-group">
                        <label class="form-label">اسم الباحث الرئيسي <span class="required">*</span></label>
                        <input type="text" name="principal_investigator" class="form-control"
                            value="<?= htmlspecialchars($data['principal_investigator'] ?? '') ?>" minlength="3"
                            maxlength="80" required placeholder="الاسم الرباعي للباحث الرئيسي">
                    </div>

                    <div class="form-group">
                        <label class="form-label">المشاركون في البحث <span class="required">*</span></label>
                        <div id="coInvestigatorsWrapper" class="dynamic-wrapper">
                            <div class="dynamic-row">
                                <select class="form-control investigator-title" style="max-width: 180px;">
                                    <option value="عضو هيئة تدريس">عضو هيئة تدريس</option>
                                    <option value="باحث">باحث</option>
                                    <option value="طالب">طالب</option>
                                </select>
                                <input type="text" class="form-control investigator-name"
                                    placeholder="الاسم والانتماء (مثال: أحمد محمد - جامعة القاهرة)" required>
                                <button type="button" class="btn-icon btn-add" onclick="addInvestigatorRow()"
                                    title="إضافة مشارك آخر"><i class="fa-solid fa-plus"></i></button>
                            </div>
                        </div>
                        <input type="hidden" name="co_investigators" id="co_investigators_hidden"
                            value="<?= htmlspecialchars($data['co_investigators'] ?? '') ?>">
                    </div>

                    <!-- Step 1 Error Container -->
                    <div id="errorsPage1" class="step-error-msg"></div>

                    <div class="step-actions">
                        <button type="button" class="btn-primary" onclick="goToStep2()">
                            التالي <i class="fa-solid fa-arrow-left"></i>
                        </button>
                    </div>
                </div>

                <!-- ==============================
                     STEP 2: File Uploads
                     ============================== -->
                <div id="step2" class="form-step">
                    <div class="form-section-header">
                        <h3>المرفقات والوثائق</h3>
                        <p>يرجى رفع الملفات المطلوبة بصيغة <strong>PDF</strong> أو <strong>Word</strong> (الحد الأقصى 4
                            ميجابايت للملف).</p>
                    </div>

                    <div class="uploads-grid">

                        <!-- File 1 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="protocol" accept=".pdf,.doc,.docx" hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-file-pdf icon-main"></i>
                                    <span class="upload-title">نموذج البروتوكول <span class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                        <!-- File 2 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="conflict_of_interest" accept=".pdf,.doc,.docx" hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-file-contract icon-main"></i>
                                    <span class="upload-title">إقرار تضارب المصالح <span
                                            class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                        <!-- File 3 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="irb_checklist" accept=".pdf,.doc,.docx" hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-list-check icon-main"></i>
                                    <span class="upload-title">قائمة مراجعة IRB <span class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                        <!-- File 4 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="pi_consent" accept=".pdf,.doc,.docx" hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-user-check icon-main"></i>
                                    <span class="upload-title">موافقة الباحث الرئيسي <span
                                            class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                        <!-- File 5 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="patient_consent" accept=".pdf,.doc,.docx" hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-file-medical icon-main"></i>
                                    <span class="upload-title">موافقة المريض <span class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                        <!-- File 6 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="photos_biopsies_consent" accept=".pdf,.doc,.docx"
                                    hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-images icon-main"></i>
                                    <span class="upload-title">موافقة الصور والخزعات <span
                                            class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                        <!-- File 7 -->
                        <div class="upload-wrapper">
                            <label class="upload-zone">
                                <input type="file" required name="protocol_review_app" accept=".pdf,.doc,.docx" hidden>
                                <div class="upload-content">
                                    <i class="fa-solid fa-clipboard-list icon-main"></i>
                                    <span class="upload-title">طلب مراجعة البروتوكول <span
                                            class="required">*</span></span>
                                    <span class="upload-desc">انقر لاختيار الملف</span>
                                </div>
                                <div class="upload-status"></div>
                            </label>
                        </div>

                    </div>

                    <div class="step-actions split-actions">
                        <button type="button" class="btn-secondary" onclick="goToStep1()">
                            <i class="fa-solid fa-arrow-right"></i> السابق
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-paper-plane"></i> إرسال الطلب للمراجعة
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <script>
        // --- Step Navigation & Validation ---
        function goToStep2() {
            if (validateForm()) {
                const errorsPage1 = document.getElementById('errorsPage1');
                errorsPage1.innerHTML = "";
                errorsPage1.classList.remove('active');

                document.getElementById('step1').classList.remove('active');
                document.getElementById('step2').classList.add('active');

                document.getElementById('indicator-step1').classList.add('completed');
                document.getElementById('indicator-step2').classList.add('active');

                window.scrollTo(0, 0);
            }
        }

        function goToStep1() {
            document.getElementById('step2').classList.remove('active');
            document.getElementById('step1').classList.add('active');

            document.getElementById('indicator-step2').classList.remove('active');
            document.getElementById('indicator-step1').classList.remove('completed');

            window.scrollTo(0, 0);
        }

        function validateForm() {
            const title = document.querySelector('input[name="title"]').value.trim();
            buildKeywords(); // Ensure hidden field is updated
            const keywords = document.getElementById('keywords_hidden').value.trim();
            const pi = document.querySelector('input[name="principal_investigator"]').value.trim();
            buildCoInvestigators(); // Ensure hidden field is updated
            const coInvestigators = document.getElementById('co_investigators_hidden').value.trim();

            const errorsPage1 = document.getElementById('errorsPage1');
            let msg = "";

            if (title.length < 3 || title.length > 80) {
                msg = "عنوان البحث يجب أن يكون بين 3 و 80 حرفًا.";
            } else if (keywords.split(',').filter(k => k.trim() !== "").length < 5) {
                msg = "يرجى إدخال 5 كلمات مفتاحية على الأقل.";
            } else if (pi.length < 3 || pi.length > 80) {
                msg = "اسم الباحث الرئيسي يجب أن يكون بين 3 و 80 حرفًا.";
            } else if (coInvestigators.length === 0) {
                msg = "يرجى إدخال اسم مشارك واحد على الأقل.";
            }

            if (msg.length > 0) {
                errorsPage1.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${msg}`;
                errorsPage1.classList.add('active');
                return false;
            }

            return true;
        }

        // --- Dynamic Rows Logic ---
        function addInvestigatorRow() {
            const wrapper = document.getElementById("coInvestigatorsWrapper");
            const row = document.createElement("div");
            row.className = "dynamic-row";

            row.innerHTML = `
                <select class="form-control investigator-title" style="max-width: 180px;">
                    <option value="عضو هيئة تدريس">عضو هيئة تدريس</option>
                    <option value="باحث">باحث</option>
                    <option value="طالب">طالب</option>
                </select>
                <input type="text" class="form-control investigator-name" placeholder="الاسم والانتماء (الجامعة - الكلية - القسم)">
                <button type="button" class="btn-icon btn-remove" onclick="removeInvestigatorRow(this)" title="حذف مشارك"><i class="fa-solid fa-xmark"></i></button>
            `;
            wrapper.appendChild(row);
        }

        function removeInvestigatorRow(btn) {
            btn.parentElement.remove();
            buildCoInvestigators();
        }

        function buildCoInvestigators() {
            const rows = document.querySelectorAll(".co-investigator-row, .dynamic-row:has(.investigator-name)");
            let result = [];
            rows.forEach(row => {
                const title = row.querySelector(".investigator-title").value.trim();
                const name = row.querySelector(".investigator-name").value.trim();
                if (name !== "") {
                    result.push(title + " " + name);
                }
            });
            document.getElementById("co_investigators_hidden").value = result.join(",");
        }

        function addKeywordRow() {
            const wrapper = document.getElementById("keywordsWrapper");
            const row = document.createElement("div");
            row.className = "dynamic-row";

            row.innerHTML = `
                <input type="text" class="form-control keyword-input" placeholder="كلمة مفتاحية إضافية">
                <button type="button" class="btn-icon btn-remove" onclick="removeKeywordRow(this)" title="حذف الكلمة"><i class="fa-solid fa-xmark"></i></button>
            `;
            wrapper.appendChild(row);
        }

        function removeKeywordRow(btn) {
            btn.parentElement.remove();
            buildKeywords();
        }

        function buildKeywords() {
            const inputs = document.querySelectorAll(".keyword-input");
            let result = [];
            inputs.forEach(input => {
                const val = input.value.trim();
                if (val !== "") {
                    result.push(val);
                }
            });
            document.getElementById("keywords_hidden").value = result.join(",");
        }

        // --- Event Listeners ---
        document.addEventListener("input", function (e) {
            if (e.target.classList.contains("keyword-input")) buildKeywords();
            if (e.target.classList.contains("investigator-name")) buildCoInvestigators();
        });

        document.addEventListener("change", function (e) {
            if (e.target.classList.contains("investigator-title")) buildCoInvestigators();
        });

        document.getElementById("researchForm").addEventListener("submit", function () {
            buildCoInvestigators();
            buildKeywords();
        });

        // --- Modern File Upload Logic ---
        document.querySelectorAll('.upload-zone input[type="file"]').forEach(input => {
            input.addEventListener('change', function () {
                const zone = this.closest('.upload-zone');
                const statusIndicator = zone.querySelector('.upload-status');
                const titleElement = zone.querySelector('.upload-desc');

                if (this.files[0]) {
                    const fileSize = this.files[0].size;
                    const maxSize = 4 * 1024 * 1024; // 4MB
                    const fileName = this.files[0].name;

                    if (fileSize > maxSize) {
                        // Error State
                        zone.classList.remove('success-state');
                        zone.classList.add('error-state');
                        statusIndicator.innerHTML = `<i class="fa-solid fa-circle-xmark"></i> حجم الملف كبير جداً (الحد 4MB)`;
                        statusIndicator.classList.add('active');
                        this.value = ""; // Reset
                        titleElement.innerText = "انقر لاختيار الملف مجدداً";
                    } else {
                        // Success State
                        zone.classList.remove('error-state');
                        zone.classList.add('success-state');
                        statusIndicator.innerHTML = `<i class="fa-solid fa-circle-check"></i> تم إرفاق الملف`;
                        statusIndicator.classList.add('active');
                        titleElement.innerText = fileName; // Show file name
                    }
                } else {
                    // Empty State
                    zone.classList.remove('error-state', 'success-state');
                    statusIndicator.classList.remove('active');
                    statusIndicator.innerHTML = "";
                    titleElement.innerText = "انقر لاختيار الملف";
                }
            });
        });
    </script>
</body>

</html>