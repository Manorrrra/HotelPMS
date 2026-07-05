<?php
class GuestAuthController
{

    private $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            require_once __DIR__ . '/../Views/auth/guest-login.php';
            return;
        }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = "Please fill in all fields.";
            require_once __DIR__ . '/../Views/auth/guest-login.php';
            return;
        }

        $stmt = $this->conn->prepare(
            "SELECT * FROM guests WHERE email = ? AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([$email]);
        $guest = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$guest || !password_verify($password, $guest['password_hash'])) {
            $error = "Invalid email or password.";
            require_once __DIR__ . '/../Views/auth/guest-login.php';
            return;
        }

        session_start();
        $_SESSION['guest_id']   = $guest['guest_id'];
        $_SESSION['guest_name'] = $guest['first_name'] . ' ' . $guest['last_name'];
        $_SESSION['guest_email'] = $guest['email'];
        $_SESSION['is_guest']   = true;

        header("Location: /hotelpms/public/index.php?url=/guest-dashboard");
        exit;
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            require_once __DIR__ . '/../Views/auth/guest-register.php';
            return;
        }

        $first_name       = trim($_POST['first_name'] ?? '');
        $last_name        = trim($_POST['last_name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $phone            = trim($_POST['phone'] ?? '');
        $nationality      = trim($_POST['nationality'] ?? '');
        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

       
        if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
            $error = "Please fill in all required fields.";
            require_once __DIR__ . '/../Views/auth/guest-register.php';
            return;
        }

        if ($password !== $password_confirm) {
            $error = "Passwords do not match.";
            require_once __DIR__ . '/../Views/auth/guest-register.php';
            return;
        }

       
        $check = $this->conn->prepare("SELECT guest_id FROM guests WHERE email = ? LIMIT 1");
        $check->execute([$email]);
        if ($check->rowCount() > 0) {
            $error = "Email already registered.";
            require_once __DIR__ . '/../Views/auth/guest-register.php';
            return;
        }

      
        $stmt = $this->conn->prepare(
            "INSERT INTO guests (first_name, last_name, email, phone, nationality, password_hash)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $first_name,
            $last_name,
            $email,
            $phone,
            $nationality,
            password_hash($password, PASSWORD_BCRYPT)
        ]);

       
        header("Location: /hotelpms/public/index.php?url=/guest-login");
        exit;
    }

    public function logout(): void
    {
        session_start();
        session_destroy();
        header("Location: /hotelpms/public/index.php");
        exit;
    }
}
