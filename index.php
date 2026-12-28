<?php
ini_set('dsiplay_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * VCMS Front Controller & Router
 * Central entry point for all web application requests.
 */

define('VCMS_APP', true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timeout_duration = 1800; // 30 minutes
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    session_start();
    header('Location: index.php?page=login&msg=' . urlencode('Session expired. Please log in again.'));
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__.'/config/config/db.php';
require_once __DIR__.'/models/User.php';
require_once __DIR__.'/models/VideoCopy.php';
require_once __DIR__.'/models/Rental.php';
require_once __DIR__.'/controllers/AuthController.php';
require_once __DIR__.'/controllers/CheckoutController.php';
require_once __DIR__.'/controllers/ReturnController.php';

if (file_exists(__DIR__.'/views/helpers.local.php')) {
    require_once __DIR__.'/views/helpers.local.php';
} else {
    require_once __DIR__.'/views/helpers.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $auth =  new AuthController($pdo);
        $result = $auth->login($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($result['success']) {
            $role = $_SESSION['role'] ?? '';
            if (in_array($role, ['Staff On-Duty', 'System Administrator'], true)) {
                header('Location: index.php?page=checkout');
            } else {
                header('Location: index.php?page=catalog');
            }
            exit();
        } else {
            header('Location: index.php?page=login&error=' . urlencode($result['message']));
            exit();
        }
    }

    if ($action === 'logout') {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        session_destroy();
        header ('Location: index.php?page=login&msg=' . urlencode('You have been logged out successfully'));
        exit();
    }

    if ($action === 'checkout') {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['Staff On-Duty', 'System Administrator'], true))
    {
        header ('Location: index.php?page=forbidden');
        exit();
    }

    $checkout = new CheckoutController($pdo);
    $result = $checkout->checkout(
        (int)($_POST['member_id'] ?? 0),
        (int)($_POST['copy_id'] ?? 0),
        (int)($_SESSION['user_id'] ?? 0),
        $_POST['condition'] ?? 'GOOD', !empty($_POST['authorizer_id']) ? (int)$_POST['authorizer_id']: null
        );

        $redirect = $result['success'] ? 'msg=' : 'error=';
        header('Location: index.php?page=checkout&' . $redirect . urlendcode($result['message']));
        exit();
    }

    if ($action === 'return') {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['Staff On-Duty', 'System Administrator'], true))
    {
        header ('Location: index.php?page=forbidden');
        exit();
    }

    $copyID = (int)($_POST['copy_id'] ?? 0);
    $condition = strtoupper($_POST['condition'] ?? 'GOOD');

    $rentalModel = new Rental($pdo);
    $active = $rentalModel->findActiveForCopy($copyID);

    if (!$active) {
        header('Location: index.php?page=returns&error=' . urlencode('No active rental found.'));
        exit();
    }

    $returnController = new ReturnController($pdo);
    $result = $returnController->processReturn((int)$active['rental_id'], $condition);
    $_SESSION['return_result'] = $result;
    $redirect = $result['success'] ? 'msg=' : 'error=';
    header('Location: index.php?page=returns&' . $redirect . urlencode($result['message']));
    exit();
    }
}

$page = $_GET['page'] ?? '';

if (empty($page)) {
    $page = isset($_SESSION['user_id']) ? 'catalog' : 'login';
}

$role = $_SESSION['role'] ?? '';
$publicPages = ['login', 'catalog', 'notfound', 'forbidden'];
$counterPages = ['checkout', 'returns'];
$adminPages = ['inventory', 'dashboard', 'reports'];
$personalPages = ['history', 'profile'];

if (!in_array($page, $publicPages, true)){
    if (empty($_SESSION['user_id'])) {
        header ('Location: index.php?page=login&error' . urlencode('PLease log in to continue.'));
        exit();
    }

if (in_array($page, $counterPages, true) && !in_array($role, ['Staff On-Duty', 'System Administrator'], true)) {
        header ('Location: index.php?page=forbidden');
        exit();
    }

if (in_array($page, $adminPages, true) && $role!== 'System Administrator') {
        header ('Location: index.php?page=forbidden');
        exit();
    }

if (in_array($page, $personalPages, true) && !in_array($role, ['Club Member', 'Staff Personal'], true)) {
        header ('Location: index.php?page=forbidden');
        exit();
    }
}

$rows = [];
$summary = [];
$videos = [];
$profile = null;
$result = null;

if ($page === 'catalog') {
    $sql = "SELECT v.video_id, v.title, v.certificate, v.min_age, v.price_band,
    v.daily_rate, v.genre, 
                        SUM(c.is_available) AS available,
                        GROUP_CONCAT(CASE WHEN c.is_available = 1 and c.retired_at IS NULL THEN c.copy_id END) AS copy_ids
                            FROM videos v
                            LEFT JOIN video_copies c ON c.video_id = v.video_id AND c.retired_at IS NULL
                                WHERE 1=1";


                            if (isset($_GET['q']) && $_GET['q'] !== '') {
                                $q = $pdo->quote('%' . $_GET['q'] . '%');
                                $sql .= " AND v.title LIKE $q";
                            }

                            if (isset($_GET['certificate']) && $_GET['certificate'] !== '') {
                                $c = $pdo->quote($_GET['certificate']);
                                $sql .= " AND v.certificate = $c";
                            }
                        

                            if (isset($_GET['genre']) && $_GET['genre'] !== '') {
                                $g = $pdo->quote($_GET['genre']);
                                $sql .= " AND v.genre = $g";
                            }

                            $sql .= " GROUP BY v.video_id ORDER BY v.title ASC";
                            $rows = queryRows($pdo, $sql);

} else if ($page === 'history') {
    $sql = "SELECT r.rental_id, r.copy_id, v.title, r.checkout_date, r.due_date,
        r.status, r.return_date,
            COALESCE((SELECT SUM(f.amount) FROM fees f WHERE f.rental_id = r.rental_id), 0) AS fees
                FROM rentals r
                JOIN video_copies c ON c.copy_id = r.copy_id
                JOIN videos v ON v.video_id = c.video_id
                WHERE r.member_id = ? ORDER BY r.rental_id DESC";

                $rows = queryRows($pdo, $sql, [(int)($_SESSION['user_id'] ?? 0)]);
} else if ($page === 'profile') {
    $userModel = new User($pdo);
    $profile = $userModel->findById((int) ($_SESSION['user_id'] ?? 0));
} else if ($page === 'inventory') {
    $videos = queryRows($pdo, "SELECT * FROM videos ORDER BY title ASC");
    $rows = queryRows($pdo, "SELECT c.copy_id, c.is_available, c.`condition`, c.retired_at, v.title
            FROM video_copies c
            JOIN videos v ON v.video_id = c.video_id ORDER BY c.copy_id ASC");
} else if ($page === 'dashboard' || $page === 'reports') {
    $summary['titles'] = (int)$pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
    $summary['copies'] = (int)$pdo->query("SELECT COUNT(*) FROM video_copies WHERE retired_at IS NULL")->fetchcolumn();
    $summary['active'] = (int)$pdo->query("SELECT COUNT(*) FROM rentals WHERE status IN ('RENTED', 'OVERDUE')")->fetchcolumn();
    $summary['fees'] = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fees")->fetchcolumn();
    $rows = queryRows($pdo, "SELECT r.rental_id, r.copy_id, v.title, r.checkout_date, r.due_date, r.status, r.return_date,
            COALESCE((SELECT SUM(f.amount) FROM fees f WHERE f.rental_id = r.rental_id), 0) AS fees
                    FROM rentals r
                    JOIN video_copies c ON c.copy_id = r.copy_id
                    JOIN videos v ON v.video_id = c.video_id
                    ORDER BY r.rental_id DESC LIMIT 50");
} else if ($page === 'returns') {
    if (isset($_SESSION['return_result'])) {
        $result = $_SESSION['return_result'];
        unset($_SESSION['return_result']);
    }
}

$routes = [
    'login' => 'views/login.php',
    'catalog' => 'views/catalog.php',
    'dashboard' => 'views/dashboard.php',
    'history' => 'views/history.php',
    'checkout' => 'views/checkout.php',
    'returns' => 'views/returns.php',
    'inventory' => 'views/inventory.php',
    'reports' => 'views/reports.php',
    'forbidden' => 'views/forbidden.php',
    'notfound' => 'views/notfound.php',
    'profile' => 'views/profile.php',
];

$viewFile = $routes[$page] ?? 'views/notfound.php';

if (file_exists(__DIR__. '/views/header.php')) {
    require_once __DIR__. '/views/header.php';
}

if (file_exists(__DIR__. '/' . $viewFile)) {
    require_once __DIR__. '/' . $viewFile;
} else {
    require_once __DIR__.'/views/notfound.php';
}

if (file_exists(__DIR__. '/views/footer.php')) {
    require_once __DIR__. '/views/footer.php';
}
