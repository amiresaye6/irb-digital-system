<?php
session_start();
require_once "../../classes/Database.php";
require_once "../../classes/Auth.php";

Auth::checkRole(['super_admin', 'manager']);

if (isset($_GET['id'])) {
    $userId = (int)$_GET['id'];
    
    // Prevent self-deletion
    if ($userId === (int)$_SESSION['user_id']) {
        $_SESSION['error'] = "لا يمكنك حذف حسابك الخاص.";
        header("Location: manage_users.php");
        exit();
    }

    $db = new Database();
    $conn = $db->getconn();
    
    // Check if user is super_admin (protect them)
    $check = $conn->query("SELECT role FROM users WHERE id = $userId");
    $user = $check->fetch_assoc();
    
    if ($user && $user['role'] === 'super_admin' && $_SESSION['role'] !== 'super_admin') {
        $_SESSION['error'] = "ليس لديك صلاحية لحذف هذا المستوى من المستخدمين.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "تم حذف المستخدم بنجاح.";
        } else {
            $_SESSION['error'] = "حدث خطأ أثناء محاولة حذف المستخدم.";
        }
    }
}

header("Location: manage_users.php");
exit();
