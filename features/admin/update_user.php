<?php
session_start();
require_once "../../classes/Database.php";
require_once "../../classes/Auth.php";

Auth::checkRole(['super_admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $national_id = $_POST['national_id'];
    $phone_number = $_POST['phone_number'];
    $password = $_POST['password'] ?? '';

    $db = new Database();
    $conn = $db->getconn();

    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, role=?, national_id=?, phone_number=?, password=? WHERE id=?");
        $stmt->bind_param("ssssssi", $full_name, $email, $role, $national_id, $phone_number, $hashed, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, role=?, national_id=?, phone_number=? WHERE id=?");
        $stmt->bind_param("sssssi", $full_name, $email, $role, $national_id, $phone_number, $id);
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = "تم تحديث بيانات المستخدم بنجاح.";
    } else {
        $_SESSION['error'] = "حدث خطأ أثناء التحديث.";
    }
}

header("Location: manage_users.php");
exit();
