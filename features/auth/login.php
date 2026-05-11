<?php
session_start();
$error= $_GET['error'] ?? '';
$success= $_SESSION['success'] ?? '';
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | نظام IRB البحثي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Cairo', sans-serif;
            background: #ecf0f1;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
        direction: rtl;
    }

    .card {
        background: #ffffff;
        border-radius: 20px;
        border: 0.5px solid #e2e8f0;
        border-top: 4px solid #1abc9c;
        padding: 40px 36px;
        width: 100%;
        max-width: 450px;
        position: relative;
        box-shadow: 0 4px 14px rgba(0,0,0,0.12);
    }

    /* Logo */
    .logo-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
        margin-bottom: 28px;
    }

    .logo-circle {
        width: 60px;
        height: 60px;
        border-radius: 18px;
        background: linear-gradient(135deg, #eafaf6, #d0f5ea);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 14px rgba(26,188,156,0.18);
    }

    .logo-circle svg {
        width: 30px;
        height: 30px;
        fill: #0f6e56;
    }

    .card-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        text-align: center;
        margin: 0;
    }

    .card-sub {
        font-size: 0.84rem;
        color: #64748b;
        text-align: center;
        margin-top: 4px;
        font-weight: 500;
    }

    /* Alerts */
    .alert {
        border-radius: 10px;
        padding: 11px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .alert-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    .alert-danger  { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .alert-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
    .alert-success { background: #f0fdf9; color: #065f46; border: 1px solid #a7f3d0; }

    /* Fields */
    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        margin-bottom: 18px;
    }

    .field label {
        font-size: 0.82rem;
        font-weight: 700;
        color: #374151;
    }

    .field input {
        border: 1.5px solid #e5e7eb;
        border-radius: 11px;
        padding: 12px 14px;
        font-size: 0.92rem;
        background: #f9fafb;
        color: #111827;
        font-family: 'Cairo', sans-serif;
        text-align: right;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        width: 100%;
    }

    .field input:focus {
        border-color: #1abc9c;
        background: #ffffff;
        box-shadow: 0 0 0 4px rgba(26,188,156,0.1);
    }

    .field input::placeholder {
        color: #9ca3af;
        font-size: 0.85rem;
    }

    /* Login Button */
    .btn-irb-auth-main {
        width: 100%;
        padding: 14px 24px;
        margin-top: 6px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(135deg, #2c3e50 0%, #1abc9c 100%);
        color: #ffffff;
        font-family: 'Cairo', sans-serif;
        font-size: 1rem;
        font-weight: 800;
        cursor: pointer;
        transition: opacity 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        box-shadow: 0 4px 18px rgba(26,188,156,0.28);
        letter-spacing: 0.3px;
    }

    .btn-irb-auth-main:hover {
        opacity: 0.92;
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(26,188,156,0.38);
    }

    .btn-irb-auth-main:active {
        transform: translateY(0);
        box-shadow: 0 3px 12px rgba(26,188,156,0.25);
    }

    /* Forgot password */
    .forgot-link {
        display: block;
        text-align: center;
        margin-top: 14px;
        font-size: 0.82rem;
        color: #6b7280;
        text-decoration: none;
        transition: color 0.2s;
    }

    .forgot-link:hover { color: #1abc9c; }

    /* Divider */
    .divider {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 22px 0;
    }

    .divider-line {
        flex: 1;
        height: 1px;
        background: #f1f5f9;
    }

    .divider-text {
        font-size: 0.78rem;
        color: #9ca3af;
        font-weight: 600;
    }

    /* Footer */
    .footer-note {
        text-align: center;
        font-size: 0.84rem;
        color: #6b7280;
        font-weight: 600;
    }

    .footer-note a {
        color: #1abc9c;
        text-decoration: none;
        font-weight: 700;
        transition: color 0.2s;
    }

    .footer-note a:hover { color: #0f9277; }

    @media (max-width: 480px) {
        .card { padding: 36px 24px 28px; }
    }
</style>
</head>
<body>

<div class="card">

    <!-- Logo & Title -->
    <div class="logo-wrap">
        <div class="logo-circle">
            <svg viewBox="0 0 24 24">
                <path d="M19.5 8.5h-2v-2a5.5 5.5 0 0 0-11 0v2h-2A1.5 1.5 0 0 0 3 10v9a1.5 1.5 0 0 0 1.5 1.5h15A1.5 1.5 0 0 0 21 19v-9a1.5 1.5 0 0 0-1.5-1.5zm-9 6.5a1.5 1.5 0 1 1 3 0v2h-3v-2zm1-9a3.5 3.5 0 0 1 3.5 3.5v2h-7v-2A3.5 3.5 0 0 1 11.5 6z"/>
            </svg>
        </div>
        <div>
            <p class="card-title">مرحباً بعودتك</p>
            <p class="card-sub">سجّل دخولك للوصول إلى بوابة IRB البحثية</p>
        </div>
    </div>

    <!-- Alerts -->
    <?php if($error == 'invalid'): ?>
        <div class="alert alert-danger">
            <span class="alert-dot"></span>
            <span>البريد الإلكتروني أو كلمة المرور غير صحيحة</span>
        </div>
    <?php elseif($error == 'inactive'): ?>
        <div class="alert alert-warning">
            <span class="alert-dot"></span>
            <span>حسابك قيد المراجعة، يرجى انتظار موافقة الإدارة</span>
        </div>
    <?php elseif($error == 'must_login'): ?>
        <div class="alert alert-warning">
            <span class="alert-dot"></span>
            <span>يرجى تسجيل الدخول للوصول لهذه الصفحة</span>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="alert alert-success">
            <span class="alert-dot"></span>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>

    <!-- Form -->
    <form action="submitlogin.php" method="POST">
        <div class="field">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email"
                   placeholder="name@university.edu.eg"
                   class="<?php echo $error == 'invalid' ? 'error' : ''; ?>"
                   required>
        </div>

        <div class="field">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password"
                   placeholder="••••••••"
                   class="<?php echo $error == 'invalid' ? 'error' : ''; ?>"
                   required>
        </div>

        <button type="submit" class="btn-irb-auth-main">دخول إلى المنصة</button>
    </form>

    <a href="forgot_password.php" class="forgot-link">نسيت كلمة المرور؟</a>

    <div class="divider">
        <div class="divider-line"></div>
        <span class="divider-text">أو</span>
        <div class="divider-line"></div>
    </div>

    <p class="footer-note">
        ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a>
    </p>
</div>

</body>
</html>