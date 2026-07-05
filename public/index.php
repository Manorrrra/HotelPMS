<?php
session_start();
require_once '../config/Database.php';
require_once '../app/Models/User.php';
require_once '../app/Controllers/AuthController.php';


$url    = trim($_GET['url'] ?? '', '/');
$module = $_GET['module'] ?? null;


if ($module) {
    switch ($module) {
        case 'rooms':
            require_once '../app/Controllers/RoomController.php';
            (new RoomController())->handleRequest();
            exit;
        case 'reservations':
            require_once '../app/Controllers/ReservationController.php';
            (new ReservationController())->handleRequest();
            exit;
        case 'guests':
            require_once '../app/Controllers/GuestController.php';
            (new GuestController())->handleRequest();
            exit;
        case 'maintenance':
            require_once '../app/Controllers/WorkOrderController.php';
            (new WorkOrderController())->handleRequest();
            exit;
             case 'billing':
            $action = $_GET['action'] ?? '';
            switch ($action) {
                case 'charge':
                    require_once '../app/Controllers/ChargeController.php';
                    $controller = new ChargeController();
                    echo json_encode($controller->postChargeToRoom(
                        $_POST['room_id'] ?? 0,
                        $_POST['description'] ?? '',
                        $_POST['amount'] ?? 0,
                        $_POST['item_type'] ?? 'Manual',
                        $_SESSION['user_id'] ?? 1
                    ));
                    exit;
   case 'folio':
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // AJAX من الـ dashboard → رجع JSON
        header('Content-Type: application/json');
         require_once __DIR__ . '/../app/Controllers/ConsolidatedFolioController.php';
        $reservation_id = intval($_POST['reservation_id'] ?? 0);
        if ($reservation_id === 0) {
            echo json_encode(['success' => false, 'error' => 'reservation_id is required']);
            exit;
        }
        echo json_encode((new ConsolidatedFolioController())->generateConsolidatedFolio($reservation_id));
    } else {
        // GET من الـ URL → عرض الـ HTML page
        require_once __DIR__ . '/../app/Views/billing/folio.php';
        require_once __DIR__ . '/../app/Controllers/ConsolidatedFolioController.php';
    }
    exit;
               case 'payment':
    header('Content-Type: application/json');
    require_once '../app/Controllers/PaymentController.php';
    $controller = new PaymentController();
    $action = $_POST['action'] ?? 'process_payment';
    if ($action === 'convert_balance') {
        echo json_encode($controller->convertFolioBalance(
            intval($_POST['folio_id'] ?? 0),
            $_POST['currency_code'] ?? 'EGP'
        ));
    } else {
        echo json_encode($controller->processMultiCurrencyPayment(
            intval($_POST['folio_id'] ?? 0),
            $_POST['currency_code'] ?? 'EGP',
            $_SESSION['user_id'] ?? 1
        ));
    }
    exit;
                case 'split':
                    require_once '../app/Controllers/SplitBillController.php';
                    $splitAction = $_POST['action'] ?? 'execute_split';
                    $controller = new SplitBillController();
                    if ($splitAction === 'preview_split') {
                        echo json_encode($controller->recalculateSubBalances(
                            $_POST['folio_id'] ?? 0,
                            $_POST['split_method'] ?? 'equal',
                            json_decode($_POST['split_data'] ?? '{}', true) ?: []
                        ));
                    } else {
                        echo json_encode($controller->splitGuestFolio(
                            $_POST['original_folio_id'] ?? 0,
                            $_POST['guest_a_id'] ?? 0,
                            $_POST['guest_b_id'] ?? 0,
                            $_POST['split_method'] ?? 'equal',
                            json_decode($_POST['split_data'] ?? '{}', true) ?: [],
                            $_SESSION['user_id'] ?? 1
                        ));
                    }
                    exit;
               case 'night_audit':
    require_once '../app/Controllers/NightAuditController.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        header('Content-Type: application/json');
        echo json_encode((new NightAuditController())->runNightAudit());
    } else {
        
        require_once '../app/Views/billing/night_audit.php';
    }
    exit;
                case 'invoice':
                    require_once '../app/Controllers/InvoiceController.php';
                    (new InvoiceController())->generatePDF($_GET['id'] ?? 0);
                    exit;
                default:
                    require_once '../app/Views/billing/billing_dashboard.php';
                    exit;
            }
        default:
            http_response_code(404);
            exit;
    }
}

// 2. لو الشغل URL Routing عادي
switch ($url) {
    case '':
        require_once '../app/Views/auth/welcome.php';
        break;

    case 'login':
        (new AuthController())->login();
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    case 'guest-login':
        require_once '../app/Controllers/GuestAuthController.php';
        (new GuestAuthController())->login();
        break;

    case 'guest-register':
        require_once '../app/Controllers/GuestAuthController.php';
        (new GuestAuthController())->register();
        break;

    case 'guest-logout':
        require_once '../app/Controllers/GuestAuthController.php';
        (new GuestAuthController())->logout();
        break;

    case 'dashboard':
        require_once '../app/Views/dashboard/index.php';
        break;

    case 'users':
    case 'staff':
        require_once '../app/Controllers/UserController.php';
        (new UserController())->handleRequest();
        break;

    case 'rooms':
        require_once '../app/Controllers/RoomController.php';
        (new RoomController())->handleRequest();
        break;

    case 'reservations':
        require_once '../app/Controllers/ReservationController.php';
        (new ReservationController())->handleRequest();
        break;

    case 'guest-dashboard':
        require_once '../app/Views/guestSide/dashboard.php';
        break;

    case 'guests':
        require_once '../app/Controllers/GuestController.php';
        (new GuestController())->handleRequest();
        break;

    case 'housekeeping':
        require_once '../app/Controllers/HousekeepingController.php';
        (new HousekeepingController())->handleRequest();
        break;

    case 'notifications':
        require_once '../app/Controllers/NotificationController.php';
        (new NotificationController())->handleRequest();
        break;
    case 'maintenance':
        require_once '../app/Controllers/WorkOrderController.php';
        (new WorkOrderController())->handleRequest();
        break;
        case 'billing':                // ← New URL route
        require_once '../app/Views/billing/billing_dashboard.php';
        break;
       case 'reports':
     require_once '../app/Views/reports/index.php';
    break;
    default:
        http_response_code(404);
        echo "404 Not Found";
        break;
}
