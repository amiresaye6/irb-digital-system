<?php
class Auth {
    public static function check() {
        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if(!isset($_SESSION['user_id'])) {
            header("Location: /irb-digital-system/unauthorized.php");
            exit();
        }
    }

    public static function checkRole($allowed_roles) {
        self::check();
        if(!is_array($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }
        if(isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') return;
        if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
            header("Location: /irb-digital-system/unauthorized.php");
            exit();
        }
    }

    public static function login($user) {
        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['email']     = $user['email'];
    }

    public static function logout() {
        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();
    }

    public static function user() {
        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return [
            'id'        => $_SESSION['user_id']   ?? null,
            'full_name' => $_SESSION['full_name'] ?? null,
            'role'      => $_SESSION['role']       ?? null,
            'email'     => $_SESSION['email']      ?? null,
        ];
    }

    public static function hasRole($allowed_roles) {
        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if(!isset($_SESSION['role'])) return false;
        if($_SESSION['role'] === 'super_admin') return true;
        
        if(!is_array($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }
        return in_array($_SESSION['role'], $allowed_roles);
    }
}
