<?php
declare(strict_types=1);

function load_env_file(string $file): void
{
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
    }
}

load_env_file(dirname(__DIR__) . '/.env');
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Africa/Kigali');

function db(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) return $connection;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli(
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        getenv('DB_NAME') ?: 'etrade',
        (int)(getenv('DB_PORT') ?: 3306)
    );
    $connection->set_charset('utf8mb4');
    return $connection;
}

function pdo_db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) return $connection;
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = (int)(getenv('DB_PORT') ?: 3306);
    $database = getenv('DB_NAME') ?: 'etrade';
    $connection = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    return $connection;
}

function pdo_execute(string $sql, array $values = []): PDOStatement
{
    $statement = pdo_db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function json_response(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(int $status, string $code, string $message, array $details = []): never
{
    json_response($status, ['error' => ['code' => $code, 'message' => $message, 'details' => (object)$details]]);
}

function request_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') return [];
    try { $value = json_decode($raw, true, 512, JSON_THROW_ON_ERROR); }
    catch (JsonException) { fail(400, 'invalid_json', 'Request body must contain valid JSON.'); }
    if (!is_array($value)) fail(400, 'invalid_json', 'Request body must be a JSON object.');
    return $value;
}

function required_string(array $data, string $key, int $max, bool $allowEmpty = false): string
{
    $value = $data[$key] ?? null;
    if (!is_string($value) || (!$allowEmpty && trim($value) === '') || strlen($value) > $max) {
        fail(422, 'validation_error', "Field '$key' must be a string of at most $max characters.");
    }
    return trim($value);
}

function positive_int(mixed $value, string $field, bool $allowZero = false): int
{
    $min = $allowZero ? 0 : 1;
    if (!(is_int($value) || (is_string($value) && ctype_digit($value))) || (int)$value < $min) {
        fail(422, 'validation_error', "Field '$field' must be an integer greater than or equal to $min.");
    }
    return (int)$value;
}

function money(mixed $value, string $field, bool $allowZero = true): string
{
    if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < ($allowZero ? 0 : 0.01) || (float)$value > 9999999999.99) {
        fail(422, 'validation_error', "Field '$field' must be a valid positive monetary amount.");
    }
    return number_format((float)$value, 2, '.', '');
}

function execute(string $sql, string $types = '', array $values = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $arguments = [$types];
        foreach ($values as $index => $_) $arguments[] = &$values[$index];
        call_user_func_array([$stmt, 'bind_param'], $arguments);
    }
    $stmt->execute();
    return $stmt;
}

function rows(mysqli_stmt $stmt): array
{
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function one(mysqli_stmt $stmt): ?array
{
    $row = $stmt->get_result()->fetch_assoc();
    return $row === null ? null : $row;
}

function current_user(): array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,})$/i', $header, $matches)) fail(401, 'unauthorized', 'A valid bearer token is required.');
    $hash = hash('sha256', $matches[1]);
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $user = one(execute('SELECT u.id,u.name,u.email FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.token_hash=? AND s.expires_at>?', 'ss', [$hash, $now]));
    if ($user === null) fail(401, 'unauthorized', 'The bearer token is invalid or expired.');
    return $user;
}

function route_id(string $path, string $pattern): ?int
{
    return preg_match($pattern, $path, $matches) ? (int)$matches[1] : null;
}

function owner_record(string $table, int $id, int $userId): array
{
    if (!in_array($table, ['products', 'expenses'], true)) throw new LogicException('Unsupported table.');
    $record = one(execute("SELECT * FROM $table WHERE id=? AND user_id=?", 'ii', [$id, $userId]));
    if ($record === null) fail(404, 'not_found', 'The requested record was not found.');
    return $record;
}

function handle_request(): never
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($path === '/' && $method === 'GET') json_response(200, ['service' => 'E-TRADE API', 'version' => '1.0.0', 'docs' => '/docs']);
    if ($path === '/docs' && $method === 'GET') {
        header('Content-Type: application/yaml; charset=utf-8');
        readfile(dirname(__DIR__) . '/openapi.yaml');
        exit;
    }
    try {
        route_api($method, $path);
    } catch (mysqli_sql_exception $exception) {
        if (getenv('APP_ENV') === 'development') error_log($exception->getMessage());
        if ((int)$exception->getCode() === 1062) fail(409, 'duplicate_record', 'A record with one of these unique values already exists.');
        fail(500, 'database_error', 'The request could not be completed.');
    } catch (PDOException $exception) {
        if (getenv('APP_ENV') === 'development') error_log($exception->getMessage());
        $driverCode = (int)($exception->errorInfo[1] ?? 0);
        if ($driverCode === 1062) fail(409, 'duplicate_record', 'A record with one of these unique values already exists.');
        if ($driverCode === 1451) fail(409, 'record_in_use', 'The record cannot be deleted while other records refer to it.');
        fail(500, 'database_error', 'The request could not be completed.');
    } catch (Throwable $exception) {
        if (getenv('APP_ENV') === 'development') error_log((string)$exception);
        fail(500, 'internal_error', 'The request could not be completed.');
    }
}
