<?php
session_start();
require_once "../../classes/Database.php";
require_once "../../classes/Auth.php";

Auth::checkRole(['admin', 'super_admin', 'manager']);

if (isset($_GET['id']) && isset($_GET['status'])) {
    $userId = (int)$_GET['id'];
    $is_active = $_GET['status'] === 'active' ? 1 : 0;
    
    // Prevent self-deactivation if needed (optional)
    if ($userId === (int)$_SESSION['user_id'] && $is_active === 0) {
        $_SESSION['error'] = "لا يمكنك تعطيل حسابك الخاص.";
        header("Location: manage_users.php");
        exit();
    }

    $db = new Database();
    $conn = $db->getconn();
    
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_active, $userId);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = ($is_active === 1) ? "تم تفعيل الحساب بنجاح." : "تم تعطيل الحساب بنجاح.";
    } else {
        $_SESSION['error'] = "حدث خطأ أثناء تحديث حالة الحساب.";
    }
}

header("Location: manage_users.php");
exit();
