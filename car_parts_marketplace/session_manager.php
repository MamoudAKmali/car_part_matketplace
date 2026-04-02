<?php

class SessionManager {
    private static $instance = null;
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new SessionManager();
        }
        return self::$instance;
    }
    
    public function startSecureSession() {
        session_start([
            'cookie_lifetime' => 0,
            'cookie_path' => '/',
            'cookie_secure' => isset($_SERVER['HTTPS']),
            'cookie_httponly' => true,
            'cookie_samesite' => 'Strict',
            'use_strict_mode' => true
        ]);
        
        // إنشاء session token فريد إذا لم يكن موجوداً
        if (empty($_SESSION['session_token'])) {
            $_SESSION['session_token'] = $this->generateSessionToken();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            $_SESSION['created_at'] = time();
        }
        
        // التحقق من صحة الجلسة
        if (!$this->validateSession()) {
            $this->destroySession();
            header("Location: login.php?error=invalid_session");
            exit();
        }
        
        // تجديد الجلسة إذا كانت قديمة
        $this->renewSessionIfNeeded();
    }
    
    private function generateSessionToken() {
        return bin2hex(random_bytes(32));
    }
    
    private function validateSession() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // التحقق من وكيل المستخدم
        if (!isset($_SESSION['user_agent']) || $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            return false;
        }
        
        // التحقق من عمر الجلسة (8 ساعات كحد أقصى)
        if (isset($_SESSION['created_at']) && (time() - $_SESSION['created_at']) > 28800) {
            return false;
        }
        
        return true;
    }
    
    private function renewSessionIfNeeded() {
        // تجديد الجلسة كل 30 دقيقة
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 1800) {
            session_regenerate_id(true);
            $_SESSION['last_activity'] = time();
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
    
    public function destroySession() {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    public function getSessionToken() {
        return $_SESSION['session_token'] ?? null;
    }
    
    public function validateTabSession($tabToken) {
        return isset($_SESSION['session_token']) && $_SESSION['session_token'] === $tabToken;
    }
}

?>