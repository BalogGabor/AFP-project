<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function valasz(string $uzenet, bool $sikeres = false, int $statusz = 400): void
{
    http_response_code($statusz);
    $cim = $sikeres ? 'Sikeres mentés' : 'Nem sikerült a mentés';
    $szin = $sikeres ? 'success' : 'danger';

    echo '<!doctype html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>' . htmlspecialchars($cim, ENT_QUOTES, 'UTF-8') . '</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="alert alert-' . $szin . '" role="alert">
            <h1 class="h5">' . htmlspecialchars($cim, ENT_QUOTES, 'UTF-8') . '</h1>
            <p class="mb-0">' . htmlspecialchars($uzenet, ENT_QUOTES, 'UTF-8') . '</p>
        </div>
        <a class="btn btn-primary" href="szallito_bootstrap.html">Vissza a kapacitásbejelentőhöz</a>
        <a class="btn btn-secondary" href="index_bootstrap.html">Főoldal</a>
    </main>
</body>
</html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    valasz('Ez az oldal az űrlap elküldésére szolgál. Kérjük, a kapacitásbejelentő űrlapot használja.', false, 405);
}

// Felhasználó azonosítója
$userId = 5; // Példa felhasználó ID, ezt a tényleges bejelentkezett felhasználó ID-jával kell helyettesíteni

// Űrlapmezők
$mezok = [
    'vehicle_type',
    'body_type',
    'max_weight_kg',
    'license_plate',
    'free_space_info',
    'departure_country',
    'departure_city',
    'destination_country',
    'destination_city',
    'available_from',
    'available_to'
];

$adatok = [];

foreach ($mezok as $mezo) {
    $adatok[$mezo] = trim((string)($_POST[$mezo] ?? ''));

    if ($adatok[$mezo] === '') {
        valasz('Minden mező kitöltése kötelező. Hiányzó mező: ' . $mezo . '.');
    }
}

// Engedélyezett járműtípusok
$engedelyezettJarmuvek = ['furgon', 'kisteher', 'teherauto', 'kamion'];
$engedelyezettFelepitmenyek = ['ponyvas', 'dobozos', 'hutos', 'platos', 'specialis'];

if (!in_array($adatok['vehicle_type'], $engedelyezettJarmuvek, true)) {
    valasz('Érvénytelen járműtípus.');
}

if (!in_array($adatok['body_type'], $engedelyezettFelepitmenyek, true)) {
    valasz('Érvénytelen felépítménytípus.');
}

// Teherbírás ellenőrzése
if (!is_numeric($adatok['max_weight_kg']) || (float)$adatok['max_weight_kg'] <= 0) {
    valasz('A maximális teherbírásnak pozitív számnak kell lennie.');
}

// Karakterhossz ellenőrzések
if (mb_strlen($adatok['license_plate']) > 20) {
    valasz('A rendszám legfeljebb 20 karakter lehet.');
}

if (mb_strlen($adatok['free_space_info']) > 255) {
    valasz('A szabad raktér leírása legfeljebb 255 karakter lehet.');
}

$datalistak = [
    'departure_country',
    'departure_city',
    'destination_country',
    'destination_city'
];

foreach ($datalistak as $mezo) {
    if (mb_strlen($adatok[$mezo]) > 100) {
        valasz('A(z) ' . $mezo . ' mező legfeljebb 100 karakter lehet.');
    }
}

// Dátumok ellenőrzése
$kezdet = DateTime::createFromFormat('!Y-m-d', $adatok['available_from']);
$vege = DateTime::createFromFormat('!Y-m-d', $adatok['available_to']);

if (!$kezdet || $kezdet->format('Y-m-d') !== $adatok['available_from']) {
    valasz('Érvénytelen kezdődátum.');
}

if (!$vege || $vege->format('Y-m-d') !== $adatok['available_to']) {
    valasz('Érvénytelen záródátum.');
}

if ($vege < $kezdet) {
    valasz('A kapacitás vége nem lehet korábbi a kezdeténél.');
}

// Adatok mentése az adatbázisba
try {
    $sql = "INSERT INTO vehicle_capacity (
        user_id,
        vehicle_type,
        body_type,
        max_weight_kg,
        license_plate,
        free_space_info,
        departure_country,
        departure_city,
        destination_country,
        destination_city,
        available_from,
        available_to
    ) VALUES (
        :user_id,
        :vehicle_type,
        :body_type,
        :max_weight_kg,
        :license_plate,
        :free_space_info,
        :departure_country,
        :departure_city,
        :destination_country,
        :destination_city,
        :available_from,
        :available_to
    )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':user_id' => $userId,
        ':vehicle_type' => $adatok['vehicle_type'],
        ':body_type' => $adatok['body_type'],
        ':max_weight_kg' => $adatok['max_weight_kg'],
        ':license_plate' => $adatok['license_plate'],
        ':free_space_info' => $adatok['free_space_info'],
        ':departure_country' => $adatok['departure_country'],
        ':departure_city' => $adatok['departure_city'],
        ':destination_country' => $adatok['destination_country'],
        ':destination_city' => $adatok['destination_city'],
        ':available_from' => $adatok['available_from'],
        ':available_to' => $adatok['available_to']
    ]);

    // Sikeres mentés után visszairányítás a főoldalra
    header('Location: index_bootstrap.html');
    exit;

} catch (PDOException $e) {
    error_log('Szállítói kapacitás mentési hiba: ' . $e->getMessage());

    valasz(
        'Adatbázishiba: ' . $e->getMessage(),
        false,
        500
    );
}
