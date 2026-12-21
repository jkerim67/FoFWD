<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once __DIR__ . '/../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../backend/middleware/RoleMiddleware.php';

$config = require __DIR__ . '/../backend/config/config.php';
$logDir = __DIR__ . '/../backend/logs';
@mkdir($logDir, 0777, true);
function writeLog(string $file, string $message): void
{
    global $logDir;
    file_put_contents("$logDir/$file", '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
}

$dsn = "mysql:host={$config['db']['host']};port={$config['db']['port']};dbname={$config['db']['name']};charset=utf8mb4";
$db = null;
try {
    $db = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $error) {
    writeLog('error.log', 'Database connection failed: ' . $error->getMessage());
}

Flight::set('flight.content_type', 'application/json');
Flight::map('authenticate', function () use ($db, $config) {
    $payload = AuthMiddleware::authenticate($config);
    if (!$payload) {
        writeLog('error.log', '401 missing or invalid token');
        Flight::halt(401, json_encode(['error' => 'Authentication required.']));
    }
    Flight::set('user', $payload);
    return $payload;
});
Flight::map('authorize', function (array $roles) {
    $user = Flight::get('user');
    if (!$user || !RoleMiddleware::isAuthorized($user, $roles)) {
        writeLog('error.log', '403 insufficient role');
        Flight::halt(403, json_encode(['error' => 'Insufficient permissions for this operation.']));
    }
});

Flight::before('start', function () {
    writeLog('info.log', $_SERVER['REQUEST_METHOD'] . ' ' . ($_SERVER['REQUEST_URI'] ?? '') . ' ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
});
Flight::map('error', function (Throwable $error) {
    writeLog('error.log', get_class($error) . ': ' . $error->getMessage());
    Flight::halt(500, json_encode(['error' => 'Internal server error.']));
});

Flight::route('GET /api/health', function () {
    Flight::json(['status' => 'ok']);
});

Flight::route('POST /api/auth/login', function () use ($db, $config) {
    $jsonBody = json_decode(file_get_contents('php://input'), true);
    $body = is_array($jsonBody) ? $jsonBody : Flight::request()->data->getData();
    writeLog('info.log', 'login type=' . Flight::request()->type . ' body=' . Flight::request()->getBody() . ' keys=' . implode(',', array_keys($body)));
    $stmt = $db->prepare('SELECT * FROM users WHERE email = :email');
    $stmt->execute(['email' => (string) ($body['email'] ?? '')]);
    $user = $stmt->fetch();
    if (!$user || !password_verify((string) ($body['password'] ?? ''), $user['password'])) {
        writeLog('error.log', 'failed login ' . (string) ($body['email'] ?? ''));
        Flight::halt(401, json_encode(['error' => 'Invalid login credentials.']));
    }
    $now = time();
    $token = JWT::encode([
        'iss' => $config['jwt_issuer'],
        'iat' => $now,
        'exp' => $now + 3600,
        'sub' => (string) $user['id'],
        'role' => $user['role'],
        'name' => $user['name'],
    ], $config['jwt_secret'], 'HS256');
    writeLog('info.log', 'successful login user=' . $user['id'] . ' role=' . $user['role']);
    Flight::json(['token' => $token, 'role' => $user['role'], 'name' => $user['name']]);
});

Flight::route('POST /api/auth/register', function () use ($db) {
    $jsonBody = json_decode(file_get_contents('php://input'), true);
    $body = is_array($jsonBody) ? $jsonBody : Flight::request()->data->getData();
    $name = trim((string) ($body['name'] ?? ''));
    $email = strtolower(trim((string) ($body['email'] ?? '')));
    $password = (string) ($body['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        Flight::halt(400, json_encode(['error' => 'Name, valid email and password of at least 8 characters are required.']));
    }
    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        Flight::halt(409, json_encode(['error' => 'Email is already registered.']));
    }
    $stmt = $db->prepare('INSERT INTO users(name,email,password,role) VALUES (:name,:email,:password,:role)');
    $stmt->execute(['name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_BCRYPT), 'role' => 'user']);
    writeLog('info.log', 'successful registration email=' . $email);
    Flight::json(['id' => (int) $db->lastInsertId()], 201);
});

$entities = [
    'users' => ['name', 'email', 'password', 'role'],
    'services' => ['name', 'description', 'price'],
    'locations' => ['name', 'address', 'city'],
    'orders' => ['user_id', 'service_id', 'location_id', 'date', 'status'],
    'price_lists' => ['name', 'item', 'price'],
];

foreach ($entities as $table => $columns) {
    Flight::route("GET /api/$table", function () use ($db, $table) {
        Flight::authenticate();
        if ($table === 'users') {
            Flight::authorize(['admin']);
        }
        $rows = $db->query("SELECT * FROM `$table` ORDER BY id DESC")->fetchAll();
        if ($table === 'users') {
            $rows = array_map(function (array $row) {
                unset($row['password']);
                return $row;
            }, $rows);
        }
        Flight::json($rows);
    });
    Flight::route("POST /api/$table", function () use ($db, $table, $columns) {
        Flight::authenticate();
        Flight::authorize(['admin']);
        $jsonBody = json_decode(file_get_contents('php://input'), true);
        $data = is_array($jsonBody) ? $jsonBody : Flight::request()->data->getData();
        $allowed = array_values(array_filter($columns, fn($c) => array_key_exists($c, $data)));
        if (!$allowed)         Flight::halt(400, json_encode(['error' => 'Required data is missing.']));
        $fields = implode(', ', array_map(fn($c) => "`$c`", $allowed));
        $params = implode(', ', array_map(fn($c) => ":$c", $allowed));
        $stmt = $db->prepare("INSERT INTO `$table` ($fields) VALUES ($params)");
        $values = [];
        foreach ($allowed as $c) $values[$c] = $data[$c];
        if ($table === 'users' && isset($values['password'])) {
            $values['password'] = password_hash((string) $values['password'], PASSWORD_BCRYPT);
        }
        $stmt->execute($values);
        Flight::json(['id' => (int) $db->lastInsertId()], 201);
    });
    Flight::route("PUT /api/$table/@id", function ($id) use ($db, $table, $columns) {
        $id = (int) $id;
        Flight::authenticate();
        Flight::authorize(['admin']);
        $jsonBody = json_decode(file_get_contents('php://input'), true);
        $data = is_array($jsonBody) ? $jsonBody : Flight::request()->data->getData();
        $allowed = array_values(array_filter($columns, fn($c) => array_key_exists($c, $data)));
        if ($table === 'users' && isset($data['password']) && $data['password'] === '') {
            $allowed = array_values(array_filter($allowed, fn($c) => $c !== 'password'));
        }
        if (!$allowed)         Flight::halt(400, json_encode(['error' => 'Required data is missing.']));
        $sets = implode(', ', array_map(fn($c) => "`$c` = :$c", $allowed));
        $values = ['id' => $id];
        foreach ($allowed as $c) $values[$c] = $data[$c];
        if ($table === 'users' && isset($values['password']) && $values['password'] !== '') {
            $values['password'] = password_hash((string) $values['password'], PASSWORD_BCRYPT);
        }
        $stmt = $db->prepare("UPDATE `$table` SET $sets WHERE id = :id");
        $stmt->execute($values);
        Flight::json(['id' => $id]);
    });
    Flight::route("DELETE /api/$table/@id", function ($id) use ($db, $table) {
        $id = (int) $id;
        Flight::authenticate();
        Flight::authorize(['admin']);
        $stmt = $db->prepare("DELETE FROM `$table` WHERE id = :id");
        $stmt->execute(['id' => $id]);
        Flight::json(['deleted' => $id]);
    });
}

Flight::route('GET /api/external/locations', function () {
    Flight::authenticate();
    $query = trim((string) ($_GET['q'] ?? 'Ljubljana'));
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query(['q' => $query, 'format' => 'json', 'limit' => 5]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => 'PogrebneStoritveSI/1.0']);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response === false || $status >= 400) {
        writeLog('error.log', 'External API failed status=' . $status);
        Flight::halt(502, json_encode(['error' => 'The external location service is currently unavailable.']));
    }
    writeLog('info.log', 'External API Nominatim query=' . $query . ' status=' . $status);
    Flight::json(json_decode($response, true));
});

Flight::route('GET /swagger', function () {
    Flight::redirect('/swagger.html');
});
Flight::route('GET /', function () {
    readfile(__DIR__ . '/index.html');
});

Flight::start();
