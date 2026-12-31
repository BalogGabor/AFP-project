<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

// Csak POST kéréseket fogadunk el
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Csak POST kérés engedélyezett.']);
    exit;
}

// JSON bemenet beolvasása
$input = json_decode(file_get_contents('php://input'), true);
$email = isset($input['email']) ? trim(strtolower($input['email'])) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Érvénytelen e-mail cím!']);
    exit;
}

try {
    // Felhasználó lekérdezése az adatbázisból
    $stmt = $pdo->prepare("SELECT id, email, first_name, last_name, role FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Nem található felhasználó ezzel az e-mail címmel!']);
        exit;
    }

    // Munkamenet (session) adatok mentése
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    // Céloldal meghatározása a szerepkör (role) alapján
    switch ($user['role']) {
        case 'admin':
            $redirectUrl = 'admin_bootstrap.html';
            break;
        case 'szallito':
            $redirectUrl = 'szallito_home.html';
            break;
        case 'megbizo':
            $redirectUrl = 'megbizo_home.html';
            break;
        default:
            $redirectUrl = 'index_bootstrap.html';
            break;
    }

    // Sikeres válasz visszaküldése a frontendnek
    echo json_encode([
        'success' => true,
        'redirect' => $redirectUrl,
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'role' => $user['role']
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Szerverhiba történt a bejelentkezés során.']);
}
