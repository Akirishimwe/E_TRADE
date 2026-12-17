<?php
declare(strict_types=1);

function route_api(string $method, string $path): never
{
    $body = in_array($method, ['POST', 'PUT', 'PATCH'], true) ? request_json() : [];

    if ($path === '/api/auth/register' && $method === 'POST') {
        $name = required_string($body, 'name', 120);
        $email = strtolower(required_string($body, 'email', 190));
        $password = $body['password'] ?? null;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail(422, 'validation_error', 'A valid email address is required.');
        if (!is_string($password) || strlen($password) < 10 || strlen($password) > 200) fail(422, 'validation_error', 'Password must contain 10 to 200 characters.');
        execute('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)', 'sss', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int)db()->insert_id;
        json_response(201, ['data' => issue_token($userId, $name, $email)]);
    }
    if ($path === '/api/auth/login' && $method === 'POST') {
        $email = strtolower(required_string($body, 'email', 190));
        $password = $body['password'] ?? null;
        $user = one(execute('SELECT id,name,email,password_hash FROM users WHERE email=?', 's', [$email]));
        if ($user === null || !is_string($password) || !password_verify($password, $user['password_hash'])) fail(401, 'invalid_credentials', 'Email or password is incorrect.');
        json_response(200, ['data' => issue_token((int)$user['id'], $user['name'], $user['email'])]);
    }

    $user = current_user();
    $userId = (int)$user['id'];

    if ($path === '/api/auth/me' && $method === 'GET') json_response(200, ['data' => $user]);
    if ($path === '/api/auth/logout' && $method === 'POST') {
        $raw = bearer_token();
        execute('DELETE FROM sessions WHERE token_hash=?', 's', [hash('sha256', $raw)]);
        json_response(200, ['data' => ['message' => 'Signed out.']]);
    }

    if ($path === '/api/categories' && $method === 'GET') {
        $search = $_GET['search'] ?? '';
        if (!is_string($search) || strlen($search) > 120) fail(422, 'validation_error', 'Query parameter search must be at most 120 characters.');
        $sql = 'SELECT c.id,c.name,c.description,c.created_at,COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.user_id=c.user_id WHERE c.user_id=?';
        $values = [$userId];
        if (trim($search) !== '') { $sql .= ' AND c.name LIKE ?'; $values[] = '%' . trim($search) . '%'; }
        $sql .= ' GROUP BY c.id,c.name,c.description,c.created_at ORDER BY c.name';
        json_response(200, ['data' => pdo_execute($sql, $values)->fetchAll()]);
    }
    if ($path === '/api/categories' && $method === 'POST') {
        $name = required_string($body, 'name', 120);
        $description = optional_string($body, 'description', 10000);
        if (pdo_execute('SELECT id FROM categories WHERE user_id=? AND name=?', [$userId, $name])->fetch()) {
            fail(409, 'duplicate_category', 'A category with this name already exists.');
        }
        pdo_execute('INSERT INTO categories(user_id,name,description) VALUES(?,?,?)', [$userId, $name, $description]);
        json_response(201, ['data' => category_record((int)pdo_db()->lastInsertId(), $userId)]);
    }
    $categoryId = route_id($path, '#^/api/categories/(\d+)$#');
    if ($categoryId !== null && $method === 'GET') {
        json_response(200, ['data' => category_record($categoryId, $userId)]);
    }
    if ($categoryId !== null && $method === 'PUT') {
        category_record($categoryId, $userId);
        $name = required_string($body, 'name', 120);
        $description = optional_string($body, 'description', 10000);
        if (pdo_execute('SELECT id FROM categories WHERE user_id=? AND name=? AND id<>?', [$userId, $name, $categoryId])->fetch()) {
            fail(409, 'duplicate_category', 'A category with this name already exists.');
        }
        pdo_execute('UPDATE categories SET name=?,description=? WHERE id=? AND user_id=?', [$name, $description, $categoryId, $userId]);
        json_response(200, ['data' => category_record($categoryId, $userId)]);
    }
    if ($categoryId !== null && $method === 'DELETE') {
        $category = category_record($categoryId, $userId);
        if ((int)$category['product_count'] > 0) {
            fail(409, 'category_in_use', 'This category cannot be deleted while products are assigned to it.', ['product_count' => (int)$category['product_count']]);
        }
        pdo_execute('DELETE FROM categories WHERE id=? AND user_id=?', [$categoryId, $userId]);
        http_response_code(204); exit;
    }

    if ($path === '/api/products' && $method === 'GET') {
        $search = $_GET['search'] ?? '';
        if (!is_string($search) || strlen($search) > 160) fail(422, 'validation_error', 'Query parameter search must be at most 160 characters.');
        $categoryFilter = $_GET['category_id'] ?? null;
        if ($categoryFilter !== null && $categoryFilter !== 'none') $categoryFilter = positive_int($categoryFilter, 'category_id');
        $sql = 'SELECT p.id,p.name,p.sku,p.description,p.cost_price,p.selling_price,p.quantity,p.low_stock_threshold,p.is_active,p.created_at,p.updated_at,p.category_id,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id AND c.user_id=p.user_id WHERE p.user_id=? AND p.is_active=1';
        $types = 'i'; $values = [$userId];
        if ($categoryFilter === 'none') $sql .= ' AND p.category_id IS NULL';
        elseif ($categoryFilter !== null) { $sql .= ' AND p.category_id=?'; $types .= 'i'; $values[] = $categoryFilter; }
        if (trim($search) !== '') { $sql .= ' AND (p.name LIKE ? OR p.sku LIKE ?)'; $types .= 'ss'; $values[] = '%' . trim($search) . '%'; $values[] = '%' . trim($search) . '%'; }
        $sql .= ' ORDER BY p.name LIMIT ?'; $types .= 'i'; $values[] = query_limit();
        json_response(200, ['data' => rows(execute($sql, $types, $values))]);
    }
    if ($path === '/api/products' && $method === 'POST') {
        $name = required_string($body, 'name', 160);
        $sku = optional_string($body, 'sku', 80);
        $description = optional_string($body, 'description', 5000);
        $cost = money($body['cost_price'] ?? 0, 'cost_price');
        $price = money($body['selling_price'] ?? null, 'selling_price', false);
        $quantity = positive_int($body['quantity'] ?? 0, 'quantity', true);
        $threshold = positive_int($body['low_stock_threshold'] ?? 5, 'low_stock_threshold', true);
        $category = product_category_id($body['category_id'] ?? null, $userId);
        execute('INSERT INTO products(user_id,name,sku,description,cost_price,selling_price,quantity,low_stock_threshold,category_id) VALUES(?,?,?,?,?,?,?,?,?)', 'isssssiis', [$userId, $name, $sku, $description, $cost, $price, $quantity, $threshold, $category]);
        json_response(201, ['data' => product_record((int)db()->insert_id, $userId)]);
    }

    $productId = route_id($path, '#^/api/products/(\d+)$#');
    if ($productId !== null && $method === 'GET') json_response(200, ['data' => product_record($productId, $userId)]);
    if ($productId !== null && $method === 'PATCH') {
        $current = owner_record('products', $productId, $userId);
        $fields = [];
        $values = [];
        $types = '';
        foreach (['name' => ['s', fn($v) => required_string(['value' => $v], 'value', 160)], 'sku' => ['s', fn($v) => optional_string(['value' => $v], 'value', 80)], 'description' => ['s', fn($v) => optional_string(['value' => $v], 'value', 5000)], 'cost_price' => ['s', fn($v) => money($v, 'cost_price')], 'selling_price' => ['s', fn($v) => money($v, 'selling_price', false)], 'quantity' => ['i', fn($v) => positive_int($v, 'quantity', true)], 'low_stock_threshold' => ['i', fn($v) => positive_int($v, 'low_stock_threshold', true)], 'category_id' => ['s', fn($v) => product_category_id($v, $userId)]] as $key => [$type, $validator]) {
            if (array_key_exists($key, $body)) { $fields[] = "$key=?"; $values[] = $validator($body[$key]); $types .= $type; }
        }
        if ($fields === []) fail(422, 'validation_error', 'Provide at least one product field to update.');
        $values[] = $productId; $values[] = $userId; $types .= 'ii';
        execute('UPDATE products SET ' . implode(',', $fields) . ' WHERE id=? AND user_id=?', $types, $values);
        json_response(200, ['data' => product_record($productId, $userId)]);
    }
    if ($productId !== null && $method === 'DELETE') {
        owner_record('products', $productId, $userId);
        execute('UPDATE products SET is_active=0 WHERE id=? AND user_id=?', 'ii', [$productId, $userId]);
        http_response_code(204); exit;
    }

    if ($path === '/api/sales' && $method === 'GET') {
        $limit = query_limit();
        $sales = rows(execute('SELECT id,payment_method,total_amount,gross_profit,sold_at FROM sales WHERE user_id=? ORDER BY sold_at DESC LIMIT ?', 'ii', [$userId, $limit]));
        json_response(200, ['data' => $sales]);
    }
    if ($path === '/api/sales' && $method === 'POST') create_sale($body, $userId);
    $saleId = route_id($path, '#^/api/sales/(\d+)$#');
    if ($saleId !== null && $method === 'GET') {
        $sale = one(execute('SELECT id,payment_method,total_amount,gross_profit,sold_at FROM sales WHERE id=? AND user_id=?', 'ii', [$saleId, $userId]));
        if ($sale === null) fail(404, 'not_found', 'The requested sale was not found.');
        $sale['items'] = rows(execute('SELECT product_id,product_name,quantity,unit_price,unit_cost,line_total,line_profit FROM sale_items WHERE sale_id=? ORDER BY id', 'i', [$saleId]));
        json_response(200, ['data' => $sale]);
    }

    if ($path === '/api/expenses' && $method === 'GET') {
        json_response(200, ['data' => rows(execute('SELECT id,description,category,amount,spent_at,created_at,updated_at FROM expenses WHERE user_id=? ORDER BY spent_at DESC,id DESC LIMIT ?', 'ii', [$userId, query_limit()]))]);
    }
    if ($path === '/api/expenses' && $method === 'POST') {
        $description = required_string($body, 'description', 240);
        $category = required_string($body, 'category', 100);
        $amount = money($body['amount'] ?? null, 'amount', false);
        $spentAt = valid_date($body['spent_at'] ?? date('Y-m-d'), 'spent_at');
        execute('INSERT INTO expenses(user_id,description,category,amount,spent_at) VALUES(?,?,?,?,?)', 'issss', [$userId, $description, $category, $amount, $spentAt]);
        json_response(201, ['data' => owner_record('expenses', (int)db()->insert_id, $userId)]);
    }
    $expenseId = route_id($path, '#^/api/expenses/(\d+)$#');
    if ($expenseId !== null && $method === 'GET') json_response(200, ['data' => owner_record('expenses', $expenseId, $userId)]);
    if ($expenseId !== null && $method === 'PATCH') {
        owner_record('expenses', $expenseId, $userId);
        $allowed = ['description' => ['s', fn($v) => required_string(['value' => $v], 'value', 240)], 'category' => ['s', fn($v) => required_string(['value' => $v], 'value', 100)], 'amount' => ['s', fn($v) => money($v, 'amount', false)], 'spent_at' => ['s', fn($v) => valid_date($v, 'spent_at')]];
        $fields = []; $values = []; $types = '';
        foreach ($allowed as $key => [$type, $validator]) if (array_key_exists($key, $body)) { $fields[] = "$key=?"; $values[] = $validator($body[$key]); $types .= $type; }
        if ($fields === []) fail(422, 'validation_error', 'Provide at least one expense field to update.');
        $values[] = $expenseId; $values[] = $userId; $types .= 'ii';
        execute('UPDATE expenses SET ' . implode(',', $fields) . ' WHERE id=? AND user_id=?', $types, $values);
        json_response(200, ['data' => owner_record('expenses', $expenseId, $userId)]);
    }
    if ($expenseId !== null && $method === 'DELETE') {
        owner_record('expenses', $expenseId, $userId);
        execute('DELETE FROM expenses WHERE id=? AND user_id=?', 'ii', [$expenseId, $userId]);
        http_response_code(204); exit;
    }

    if ($path === '/api/stock-adjustments' && $method === 'POST') adjust_stock($body, $userId);
    if ($path === '/api/stock-movements' && $method === 'GET') {
        json_response(200, ['data' => rows(execute('SELECT id,product_id,sale_id,quantity_delta,reason,created_at FROM stock_movements WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT ?', 'ii', [$userId, query_limit()]))]);
    }
    if ($path === '/api/reports/summary' && $method === 'GET') report_summary($userId);

    fail(404, 'not_found', 'No route matches this request.');
}

function category_record(int $categoryId, int $userId): array
{
    $category = pdo_execute('SELECT c.id,c.name,c.description,c.created_at,COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.user_id=c.user_id WHERE c.id=? AND c.user_id=? GROUP BY c.id,c.name,c.description,c.created_at', [$categoryId, $userId])->fetch();
    if ($category === false) fail(404, 'not_found', 'The requested category was not found.');
    $category['product_count'] = (int)$category['product_count'];
    return $category;
}

function product_category_id(mixed $value, int $userId): ?int
{
    if ($value === null || $value === '') return null;
    $categoryId = positive_int($value, 'category_id');
    if (pdo_execute('SELECT id FROM categories WHERE id=? AND user_id=?', [$categoryId, $userId])->fetchColumn() === false) {
        fail(422, 'invalid_category', 'The selected category does not exist for this seller.');
    }
    return $categoryId;
}

function product_record(int $productId, int $userId): array
{
    $product = one(execute('SELECT p.id,p.user_id,p.category_id,c.name AS category_name,p.name,p.sku,p.description,p.cost_price,p.selling_price,p.quantity,p.low_stock_threshold,p.is_active,p.created_at,p.updated_at FROM products p LEFT JOIN categories c ON c.id=p.category_id AND c.user_id=p.user_id WHERE p.id=? AND p.user_id=?', 'ii', [$productId, $userId]));
    if ($product === null) fail(404, 'not_found', 'The requested record was not found.');
    return $product;
}

function bearer_token(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,})$/i', $header, $matches)) fail(401, 'unauthorized', 'A valid bearer token is required.');
    return $matches[1];
}

function issue_token(int $userId, string $name, string $email): array
{
    $token = bin2hex(random_bytes(32));
    $hours = max(1, min(720, (int)(getenv('TOKEN_TTL_HOURS') ?: 12)));
    $expires = (new DateTimeImmutable('now'))->modify("+$hours hours")->format('Y-m-d H:i:s');
    execute('INSERT INTO sessions(user_id,token_hash,expires_at) VALUES(?,?,?)', 'iss', [$userId, hash('sha256', $token), $expires]);
    return ['user' => ['id' => $userId, 'name' => $name, 'email' => $email], 'token' => $token, 'token_type' => 'Bearer', 'expires_at' => $expires];
}

function optional_string(array $data, string $key, int $max): ?string
{
    if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') return null;
    return required_string($data, $key, $max, true);
}

function query_limit(): int
{
    $value = $_GET['limit'] ?? '100';
    if (!ctype_digit((string)$value)) fail(422, 'validation_error', 'Query parameter limit must be an integer from 1 to 200.');
    return max(1, min(200, (int)$value));
}

function valid_date(mixed $value, string $field): string
{
    if (!is_string($value)) fail(422, 'validation_error', "Field '$field' must use YYYY-MM-DD format.");
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) fail(422, 'validation_error', "Field '$field' must use YYYY-MM-DD format.");
    return $value;
}

function cents(string $amount): int
{
    $negative = str_starts_with($amount, '-');
    if ($negative) $amount = substr($amount, 1);
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');
    $value = ((int)$whole * 100) + (int)str_pad(substr($fraction, 0, 2), 2, '0');
    return $negative ? -$value : $value;
}

function from_cents(int $amount): string
{
    $sign = $amount < 0 ? '-' : '';
    $absolute = abs($amount);
    return $sign . intdiv($absolute, 100) . '.' . str_pad((string)($absolute % 100), 2, '0', STR_PAD_LEFT);
}

function create_sale(array $body, int $userId): never
{
    $method = $body['payment_method'] ?? null;
    if (!in_array($method, ['cash', 'mobile_money'], true)) fail(422, 'validation_error', 'payment_method must be cash or mobile_money.');
    $items = $body['items'] ?? null;
    if (!is_array($items) || $items === [] || count($items) > 100) fail(422, 'validation_error', 'A sale must contain between 1 and 100 items.');
    $quantities = [];
    foreach ($items as $item) {
        if (!is_array($item)) fail(422, 'validation_error', 'Each sale item must contain product_id and quantity.');
        $id = positive_int($item['product_id'] ?? null, 'product_id');
        $qty = positive_int($item['quantity'] ?? null, 'quantity');
        $quantities[$id] = ($quantities[$id] ?? 0) + $qty;
        if ($quantities[$id] > 1000000) fail(422, 'validation_error', 'Requested quantity is too large.');
    }
    $connection = db();
    $connection->begin_transaction();
    try {
        $lines = []; $totalCents = 0; $profitCents = 0;
        foreach ($quantities as $productId => $quantity) {
            $product = one(execute('SELECT id,name,cost_price,selling_price,quantity FROM products WHERE id=? AND user_id=? AND is_active=1 FOR UPDATE', 'ii', [(int)$productId, $userId]));
            if ($product === null) fail(422, 'invalid_product', 'A selected product is unavailable.');
            if ((int)$product['quantity'] < $quantity) fail(409, 'insufficient_stock', 'There is not enough stock for a selected product.', ['product_id' => (int)$productId, 'available' => (int)$product['quantity'], 'requested' => $quantity]);
            $priceCents = cents($product['selling_price']); $costCents = cents($product['cost_price']);
            $lineTotal = $priceCents * $quantity; $lineProfit = ($priceCents - $costCents) * $quantity;
            $maximumCents = 999999999999;
            if ($lineTotal > $maximumCents - $totalCents || $lineProfit > $maximumCents || $lineProfit < -$maximumCents || $profitCents + $lineProfit > $maximumCents || $profitCents + $lineProfit < -$maximumCents) {
                fail(422, 'validation_error', 'Sale totals exceed the supported monetary range.');
            }
            $totalCents += $lineTotal; $profitCents += $lineProfit;
            $lines[] = ['id' => (int)$productId, 'name' => $product['name'], 'quantity' => $quantity, 'price' => from_cents($priceCents), 'cost' => from_cents($costCents), 'total' => from_cents($lineTotal), 'profit' => from_cents($lineProfit)];
        }
        execute('INSERT INTO sales(user_id,payment_method,total_amount,gross_profit) VALUES(?,?,?,?)', 'isss', [$userId, $method, from_cents($totalCents), from_cents($profitCents)]);
        $saleId = (int)$connection->insert_id;
        foreach ($lines as $line) {
            execute('INSERT INTO sale_items(sale_id,product_id,product_name,quantity,unit_price,unit_cost,line_total,line_profit) VALUES(?,?,?,?,?,?,?,?)', 'iisissss', [$saleId, $line['id'], $line['name'], $line['quantity'], $line['price'], $line['cost'], $line['total'], $line['profit']]);
            execute('UPDATE products SET quantity=quantity-? WHERE id=? AND user_id=?', 'iii', [$line['quantity'], $line['id'], $userId]);
            execute('INSERT INTO stock_movements(user_id,product_id,sale_id,quantity_delta,reason) VALUES(?,?,?,?,?)', 'iiiis', [$userId, $line['id'], $saleId, -$line['quantity'], 'Sale #' . $saleId]);
        }
        $connection->commit();
        json_response(201, ['data' => ['id' => $saleId, 'payment_method' => $method, 'total_amount' => from_cents($totalCents), 'gross_profit' => from_cents($profitCents), 'items' => $lines]]);
    } catch (Throwable $exception) {
        $connection->rollback();
        throw $exception;
    }
}

function adjust_stock(array $body, int $userId): never
{
    $productId = positive_int($body['product_id'] ?? null, 'product_id');
    $delta = $body['quantity_delta'] ?? null;
    if (!is_int($delta) && !(is_string($delta) && preg_match('/^-?\d+$/', $delta))) fail(422, 'validation_error', 'quantity_delta must be a non-zero integer.');
    $delta = (int)$delta;
    if ($delta === 0 || abs($delta) > 1000000) fail(422, 'validation_error', 'quantity_delta must be non-zero and no greater than 1,000,000 in magnitude.');
    $reason = required_string($body, 'reason', 240);
    $connection = db(); $connection->begin_transaction();
    try {
        $product = one(execute('SELECT id,quantity FROM products WHERE id=? AND user_id=? AND is_active=1 FOR UPDATE', 'ii', [$productId, $userId]));
        if ($product === null) fail(404, 'not_found', 'The requested product was not found.');
        $newQuantity = (int)$product['quantity'] + $delta;
        if ($newQuantity < 0) fail(409, 'insufficient_stock', 'An adjustment cannot reduce stock below zero.', ['available' => (int)$product['quantity'], 'adjustment' => $delta]);
        if ($newQuantity > 4294967295) fail(422, 'validation_error', 'The resulting stock quantity exceeds the supported range.');
        execute('UPDATE products SET quantity=? WHERE id=? AND user_id=?', 'iii', [$newQuantity, $productId, $userId]);
        execute('INSERT INTO stock_movements(user_id,product_id,quantity_delta,reason) VALUES(?,?,?,?)', 'iiis', [$userId, $productId, $delta, $reason]);
        $connection->commit();
        json_response(201, ['data' => ['product_id' => $productId, 'quantity' => $newQuantity, 'quantity_delta' => $delta]]);
    } catch (Throwable $exception) { $connection->rollback(); throw $exception; }
}

function report_summary(int $userId): never
{
    $from = valid_date($_GET['from'] ?? date('Y-m-01'), 'from');
    $to = valid_date($_GET['to'] ?? date('Y-m-d'), 'to');
    if ($from > $to) fail(422, 'validation_error', 'from must be on or before to.');
    $until = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
    $sales = one(execute("SELECT COUNT(*) AS sales_count,COALESCE(SUM(total_amount),0) AS revenue,COALESCE(SUM(gross_profit),0) AS gross_profit FROM sales WHERE user_id=? AND sold_at>=? AND sold_at<?", 'iss', [$userId, $from, $until]));
    $expenses = one(execute('SELECT COALESCE(SUM(amount),0) AS expense_total FROM expenses WHERE user_id=? AND spent_at>=? AND spent_at<=?', 'iss', [$userId, $from, $to]));
    $payments = rows(execute("SELECT payment_method,COUNT(*) AS sales_count,COALESCE(SUM(total_amount),0) AS revenue FROM sales WHERE user_id=? AND sold_at>=? AND sold_at<? GROUP BY payment_method", 'iss', [$userId, $from, $until]));
    $inventory = one(execute('SELECT COUNT(*) AS active_products,COALESCE(SUM(quantity),0) AS units_in_stock,COALESCE(SUM(quantity*cost_price),0) AS stock_cost_value,SUM(CASE WHEN quantity<=low_stock_threshold THEN 1 ELSE 0 END) AS low_stock_products FROM products WHERE user_id=? AND is_active=1', 'i', [$userId]));
    $expenseCents = cents((string)$expenses['expense_total']);
    $grossCents = cents((string)$sales['gross_profit']);
    json_response(200, ['data' => ['period' => ['from' => $from, 'to' => $to], 'sales_count' => (int)$sales['sales_count'], 'revenue' => $sales['revenue'], 'gross_profit' => $sales['gross_profit'], 'expenses' => $expenses['expense_total'], 'net_profit' => from_cents($grossCents - $expenseCents), 'payments' => $payments, 'inventory' => $inventory]]);
}
