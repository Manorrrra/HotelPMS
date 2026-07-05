<?php

require_once __DIR__ . '/../Models/User.php';
class AuthController {

    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

   public function login(): void {
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        require_once __DIR__ . '/../Views/auth/login.php';
        return;
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
        require_once __DIR__ . '/../Views/auth/login.php';
        return;
    }

    $user = $this->userModel->findByUsername($username);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = "Invalid credentials.";
        require_once __DIR__ . '/../Views/auth/login.php';
        return;
    }

    
    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    $this->userModel->updateLastLogin($user['user_id']);
    $this->redirectByRole($user['role']);
}

public function logout(): void {
    $_SESSION = array(); 
    header("Location: index.php?url=login"); 
    exit;
}
private function redirectByRole(string $role): void {
    header("Location: index.php?url=dashboard");
    exit;
}
}