<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . "/../../classes/Auth.php";
Auth::checkRole(['admin', 'super_admin']);

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_users.php"); exit;
}

$user_id = intval($_GET['id']);
$db   = new Database();
$conn = $db->conn;

// Safety: cannot deactivate yourself
if ($user_id === (int)$_SESSION['user_id']) {
    $_SESSION['manage_error'] = 'لا يمكنك إيقاف حسابك الخاص.';
    header("Location: manage_users.php"); exit;
}

$stmt = $conn->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
$stmt->bind_param("i", $user_id);
if ($stmt->execute() && $stmt->affected_rows > 0) {
    $_SESSION['manage_success'] = 'تم إيقاف الحساب بنجاح. لن يتمكن المستخدم من تسجيل الدخول.';
} else {
    $_SESSION['manage_error'] = 'تعذّر إيقاف الحساب. ربما تم تحديثه مسبقاً.';
}
header("Location: manage_users.php");
exit;
