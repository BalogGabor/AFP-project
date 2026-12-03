<?php
declare(strict_types=1);

function valasz(string $uzenet, bool $sikeres = false, int $statusz = 400, string $hibakod = ''): void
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
            <p class="mb-0">' . htmlspecialchars($uzenet, ENT_QUOTES, 'UTF-8') . '</p>';

    if ($hibakod !== '') {
        echo '<p class="mt-2 mb-0 small">Hibakód: ' . htmlspecialchars($hibakod, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    echo '</div>
        <a class="btn btn-primary" href="megbizo_bootstrap.html">Vissza a fuvarfeladáshoz</a>
        <a class="btn btn-secondary" href="index_bootstrap.html">Főoldal</a>
    </main>
</body>
</html>';

    exit;
}

// POST metódus ellenőrzése
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    valasz(
        'Ez az oldal az űrlap elküldésére szolgál. Kérjük, a fuvarfeladó űrlapot használja.',
        false,
        405
    );
}

// Felhasználó azonosítója
$userId = 5; // Példa felhasználó ID

// Űrlapmezők
$mezok = [
    'cargo_type',
    'weight_kg',
    'volume_info',
    'loading_country',
    'loading_city',
    'unloading_country',
    'unloading_city',
    'loading_date',
    'unloading_date',
    'target_price'
];

$adatok = [];

foreach ($mezok as $mezo) {
    $adatok[$mezo] = trim((string)($_POST[$mezo] ?? ''));

    if ($adatok[$mezo] === '') {
        valasz('Minden mező kitöltése kötelező. Hiányzó mező: ' . $mezo . '.');
    }
}

// Engedélyezett árukategóriák
$engedelyezettAruk = [
    'raklapos',
    'hutos',
    'ömlesztett',
    'koltoztetes',
    'gep'
];

if (!in_array($adatok['cargo_type'], $engedelyezettAruk, true)) {
    valasz('Érvénytelen árukategória.');
}

// Összsúly ellenőrzése
if (!is_numeric($adatok['weight_kg']) || (float)$adatok['weight_kg'] <= 0) {
    valasz('Az összsúlynak pozitív számnak kell lennie.');
}

// Irányár ellenőrzése
if (!is_numeric($adatok['target_price']) || (float)$adatok['target_price'] <= 0) {
    valasz('A tervezett irányárnak pozitív számnak kell lennie.');
}

// Karakterhossz ellenőrzések
if (mb_strlen($adatok['volume_info']) > 255) {
    valasz('A terjedelem legfeljebb 255 karakter lehet.');
}

$helyszinMezok = [
    'loading_country',
    'loading_city',
    'unloading_country',
    'unloading_city'
];

foreach ($helyszinMezok as $mezo) {
    if (mb_strlen($adatok[$mezo]) > 100) {
        valasz('A(z) ' . $mezo . ' mező legfeljebb 100 karakter lehet.');
    }
}

// Dátumok ellenőrzése
$felrakas = DateTime::createFromFormat('!Y-m-d', $adatok['loading_date']);
$lerakas = DateTime::createFromFormat('!Y-m-d', $adatok['unloading_date']);

if (!$felrakas || $felrakas->format('Y-m-d') !== $adatok['loading_date']) {
    valasz('Érvénytelen felrakási dátum.');
}

if (!$lerakas || $lerakas->format('Y-m-d') !== $adatok['unloading_date']) {
    valasz('Érvénytelen lerakási dátum.');
}

if ($lerakas < $felrakas) {
    valasz('A lerakás dátuma nem lehet korábbi a felrakás dátumánál.');
}

// Adatok mentése az adatbázisba
try {

    require_once __DIR__ . '/config.php';

    $sql = "INSERT INTO cargo_offers (
        user_id,
        cargo_type,
        weight_kg,
        volume_info,
        loading_country,
        loading_city,
        unloading_country,
        unloading_city,
        loading_date,
        unloading_date,
        target_price
    ) VALUES (
        :user_id,
        :cargo_type,
        :weight_kg,
        :volume_info,
        :loading_country,
        :loading_city,
        :unloading_country,
        :unloading_city,
        :loading_date,
        :unloading_date,
        :target_price
    )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':user_id' => $userId,
        ':cargo_type' => $adatok['cargo_type'],
        ':weight_kg' => $adatok['weight_kg'],
        ':volume_info' => $adatok['volume_info'],
        ':loading_country' => $adatok['loading_country'],
        ':loading_city' => $adatok['loading_city'],
        ':unloading_country' => $adatok['unloading_country'],
        ':unloading_city' => $adatok['unloading_city'],
        ':loading_date' => $adatok['loading_date'],
        ':unloading_date' => $adatok['unloading_date'],
        ':target_price' => $adatok['target_price']
    ]);

    // Sikeres mentés után átirányítás a főoldalra
    header('Location: index_bootstrap.html');
    exit;

} catch (PDOException $e) {

    error_log('Fuvarfeladás mentési hiba: ' . $e->getMessage());

    // SQLSTATE és MySQL hibakód
    $sqlState = (string)$e->getCode();
    $mysqlCode = $e->errorInfo[1] ?? 'Ismeretlen';

    $hibakod = 'SQLSTATE: ' . $sqlState . ' | MySQL: ' . $mysqlCode;

    valasz(
        'A fuvarhirdetés mentése nem sikerült. Kérjük, próbálja újra később.',
        false,
        500,
        $hibakod
    );

} catch (Throwable $e) {

    error_log('Fuvarfeladás feldolgozási hiba: ' . $e->getMessage());

    valasz(
        'Váratlan hiba történt a fuvarhirdetés feldolgozása során.',
        false,
        500,
        (string)$e->getCode()
    );
}
