<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/conn.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

function storeHubRespond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

function storeHubEnv(string $name): string
{
    $environmentValue = getenv($name);
    if ($environmentValue !== false) {
        return $environmentValue;
    }

    static $fileValues = null;
    if ($fileValues === null) {
        $filePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        $fileValues = [];

        if (is_file($filePath)) {
            $contents = file_get_contents($filePath);
            if ($contents === false) {
                throw new RuntimeException('Unable to read the local .env file.');
            }

            foreach (preg_split('/\r\n|\r|\n/', $contents) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }

                $separator = strpos($line, '=');
                if ($separator === false) {
                    continue;
                }

                $key = trim(substr($line, 0, $separator));
                $value = trim(substr($line, $separator + 1));
                if (
                    strlen($value) >= 2 &&
                    (($value[0] === '"' && substr($value, -1) === '"') ||
                     ($value[0] === "'" && substr($value, -1) === "'"))
                ) {
                    $value = substr($value, 1, -1);
                }
                $fileValues[$key] = $value;
            }
        }
    }

    return (string) ($fileValues[$name] ?? '');
}

function storeHubGet(array $config, string $path, array $query = []): array
{
    $url = rtrim($config['base_url'], '/') . $path;
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }

    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $config['username'] . ':' . $config['password'],
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 45,
    ]);
    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_error($handle);
    curl_close($handle);

    if ($body === false) {
        throw new RuntimeException('StoreHub connection failed: ' . $error);
    }
    if ($status === 401 || $status === 403) {
        throw new RuntimeException('StoreHub rejected the configured credentials.');
    }
    if ($status === 429) {
        throw new RuntimeException('StoreHub rate limit reached. Try again later.');
    }
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException("StoreHub returned HTTP $status for $path.");
    }

    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new RuntimeException('StoreHub returned invalid JSON.');
    }
    return $data;
}

function storeHubGetProducts(array $config, array $productIds): array
{
    $products = [];
    $baseUrl = rtrim($config['base_url'], '/');

    foreach (array_chunk($productIds, 8) as $batch) {
        $multi = curl_multi_init();
        $handles = [];

        foreach ($batch as $productId) {
            $path = '/products/' . rawurlencode((string) $productId);
            $handle = curl_init($baseUrl . $path);
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
                CURLOPT_USERPWD => $config['username'] . ':' . $config['password'],
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 45,
            ]);
            curl_multi_add_handle($multi, $handle);
            $handles[(string) $productId] = [$handle, $path];
        }

        do {
            $multiStatus = curl_multi_exec($multi, $running);
            if ($multiStatus !== CURLM_OK) {
                throw new RuntimeException('StoreHub product request failed: ' . curl_multi_strerror($multiStatus));
            }
            if ($running > 0 && curl_multi_select($multi, 1.0) === -1) {
                usleep(10000);
            }
        } while ($running > 0);

        foreach ($handles as $productId => [$handle, $path]) {
            $body = curl_multi_getcontent($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $error = curl_error($handle);
            curl_multi_remove_handle($multi, $handle);
            curl_close($handle);

            if ($body === false) {
                curl_multi_close($multi);
                throw new RuntimeException("StoreHub connection failed for $path: $error");
            }
            if ($status === 401 || $status === 403) {
                curl_multi_close($multi);
                throw new RuntimeException('StoreHub rejected the configured credentials.');
            }
            if ($status === 429) {
                curl_multi_close($multi);
                throw new RuntimeException('StoreHub rate limit reached. Try again later.');
            }
            if ($status < 200 || $status >= 300) {
                curl_multi_close($multi);
                throw new RuntimeException("StoreHub returned HTTP $status for $path.");
            }

            $product = json_decode($body, true);
            if (!is_array($product)) {
                curl_multi_close($multi);
                throw new RuntimeException("StoreHub returned invalid JSON for $path.");
            }
            $products[$productId] = $product;
        }
        curl_multi_close($multi);
    }

    return $products;
}

function storeHubProductDepartment(array $product): string
{
    $tags = array_map(
        static fn($tag): string => is_array($tag)
            ? (string) ($tag['name'] ?? '')
            : (string) $tag,
        (array) ($product['tags'] ?? [])
    );
    $text = implode(' ', [
        (string) ($product['category'] ?? ''),
        (string) ($product['categoryName'] ?? ''),
        implode(' ', $tags),
    ]);

    return preg_match(
        '/kitchen|food|meal|appetizer|starter|main|rice|pasta|pizza|burger|sandwich|salad|soup|dessert|snack|side|breakfast|promo|bundle|set meal|combo/i',
        $text
    ) === 1 ? 'Kitchen' : 'Bar';
}

function storeHubUnitInBase(string $unit): ?array
{
    $unit = strtolower(str_replace([' ', '.'], '', trim($unit)));
    $units = [
        'g' => ['mass', 1.0], 'gram' => ['mass', 1.0], 'grams' => ['mass', 1.0],
        'kg' => ['mass', 1000.0], 'kilogram' => ['mass', 1000.0], 'kilograms' => ['mass', 1000.0],
        'mg' => ['mass', 0.001], 'milligram' => ['mass', 0.001], 'milligrams' => ['mass', 0.001],
        'oz' => ['mass', 28.349523125], 'ounce' => ['mass', 28.349523125], 'ounces' => ['mass', 28.349523125],
        'lb' => ['mass', 453.59237], 'lbs' => ['mass', 453.59237], 'pound' => ['mass', 453.59237], 'pounds' => ['mass', 453.59237],
        'ml' => ['volume', 1.0], 'milliliter' => ['volume', 1.0], 'milliliters' => ['volume', 1.0],
        'l' => ['volume', 1000.0], 'liter' => ['volume', 1000.0], 'liters' => ['volume', 1000.0],
        'cl' => ['volume', 10.0], 'tsp' => ['volume', 4.92892159375], 'teaspoon' => ['volume', 4.92892159375],
        'teaspoons' => ['volume', 4.92892159375], 'tbsp' => ['volume', 14.78676478125],
        'tablespoon' => ['volume', 14.78676478125], 'tablespoons' => ['volume', 14.78676478125],
        'cup' => ['volume', 236.5882365], 'cups' => ['volume', 236.5882365],
        'pc' => ['count', 1.0], 'pcs' => ['count', 1.0], 'piece' => ['count', 1.0],
        'pieces' => ['count', 1.0], 'each' => ['count', 1.0], 'ea' => ['count', 1.0],
        'unit' => ['count', 1.0], 'units' => ['count', 1.0],
        'clove' => ['clove', 1.0], 'cloves' => ['clove', 1.0],
    ];

    if (!isset($units[$unit])) {
        return null;
    }
    return ['dimension' => $units[$unit][0], 'factor' => $units[$unit][1]];
}

function storeHubConvertQuantity(float $quantity, string $fromUnit, string $toUnit): ?float
{
    $from = storeHubUnitInBase($fromUnit);
    $to = storeHubUnitInBase($toUnit);
    if ($from === null || $to === null || $from['dimension'] !== $to['dimension']) {
        return null;
    }
    return $quantity * $from['factor'] / $to['factor'];
}

function storeHubParseDate(string $value, DateTimeZone $timezone): DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Date must be a valid YYYY-MM-DD value.');
    }
    return $date;
}

/**
 * Sends the "sync successful" notification.
 * Returns false when mail is not configured, true when sent.
 * Throws on SMTP failure; the caller decides how to handle it.
 */
function storeHubSendSuccessEmail(array $summary): bool
{
    $to = trim(storeHubEnv('MAIL_TO'));
    $host = trim(storeHubEnv('MAIL_HOST'));
    if ($to === '' || $host === '') {
        return false;
    }

    $username = storeHubEnv('MAIL_USERNAME');
    $from = trim(storeHubEnv('MAIL_FROM')) ?: $username;

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = storeHubEnv('MAIL_PASSWORD');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) (storeHubEnv('MAIL_PORT') ?: 587);
    $mail->Timeout = 15;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($from, 'Inventory Sync');
    $mail->addAddress($to);

    $mail->Subject = 'StoreHub sync successful: ' . $summary['date'];

    $lines = [
        'StoreHub sync completed successfully.',
        '',
        'Date: ' . $summary['date'],
        'Menu products synced: ' . $summary['menuProducts'],
        'New menu items inserted: ' . $summary['menuInserted'],
        'Ingredients deducted: ' . $summary['ingredientsDeducted'],
        'Skipped transactions: ' . $summary['skipped'],
    ];
    foreach ($summary['byDepartment'] as $department => $count) {
        $lines[] = "$department items: $count";
    }
    if ($summary['unitWarnings'] !== []) {
        $lines[] = '';
        $lines[] = 'Unit warnings (' . count($summary['unitWarnings']) . '):';
        foreach ($summary['unitWarnings'] as $warning) {
            $lines[] = '- ' . $warning;
        }
    }
    $mail->Body = implode("\n", $lines);

    $mail->send();
    return true;
}

// Scheduled runs (Hostinger cron) authenticate with a secret header instead of a login session.
$cronSecret = storeHubEnv('CRON_SECRET');
$providedCronToken = (string) ($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
$isCron = $cronSecret !== '' && $providedCronToken !== '' && hash_equals($cronSecret, $providedCronToken);

if (!$isCron && auth() === null) {
    storeHubRespond(401, ['success' => false, 'message' => 'Authentication required.']);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    storeHubRespond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$timezone = new DateTimeZone('Asia/Manila');
$date = (string) ($_GET['date'] ?? (new DateTimeImmutable('now', $timezone))->format('Y-m-d'));

try {
    storeHubParseDate($date, $timezone);
    $pdo = db();

    if ($method === 'GET') {
        $status = $pdo->prepare('SELECT synced_at FROM storehub_sync_runs WHERE sync_date = :date');
        $status->execute([':date' => $date]);
        $syncedAt = $status->fetchColumn();
        storeHubRespond(200, [
            'success' => true,
            'data' => [
                'date' => $date,
                'synced' => $syncedAt !== false,
                'syncedAt' => $syncedAt !== false ? $syncedAt : null,
            ],
        ]);
    }

    $payload = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        storeHubRespond(400, ['success' => false, 'message' => 'Request body must be valid JSON.']);
    }
    // At 12:00 AM the business day that just ended is "yesterday" in Manila time.
    $defaultDate = $isCron
        ? (new DateTimeImmutable('yesterday', $timezone))->format('Y-m-d')
        : $date;
    $date = (string) ($payload['date'] ?? $defaultDate);
    storeHubParseDate($date, $timezone);

    $csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$isCron && !hash_equals((string) ($_SESSION['csrf'] ?? ''), $csrf)) {
        storeHubRespond(403, ['success' => false, 'message' => 'Invalid CSRF token.']);
    }

    $config = [
        'base_url' => trim(storeHubEnv('STOREHUB_BASE_URL')),
        'username' => storeHubEnv('STOREHUB_USERNAME'),
        'password' => storeHubEnv('STOREHUB_PASSWORD'),
    ];
    if ($config['base_url'] === '' || $config['username'] === '' || $config['password'] === '') {
        throw new RuntimeException('Configure STOREHUB_BASE_URL, STOREHUB_USERNAME, and STOREHUB_PASSWORD on the server.');
    }

    $syncDate = storeHubParseDate($date, $timezone);
    $transactionsResponse = storeHubGet($config, '/transactions', [
        'from' => $syncDate->modify('-1 day')->format('Y-m-d'),
        'to' => $syncDate->modify('+1 day')->format('Y-m-d'),
    ]);
    $transactions = isset($transactionsResponse['transactions']) && is_array($transactionsResponse['transactions'])
        ? $transactionsResponse['transactions']
        : $transactionsResponse;

    $sold = [];
    $skipped = 0;
    $utc = new DateTimeZone('UTC');
    foreach ($transactions as $transaction) {
        if (!is_array($transaction) || empty($transaction['transactionTime']) || !empty($transaction['isCancelled'])) {
            continue;
        }

        try {
            $transactionTime = new DateTimeImmutable((string) $transaction['transactionTime'], $utc);
        } catch (Exception $exception) {
            $skipped++;
            continue;
        }
        if ($transactionTime->setTimezone($utc)->format('Y-m-d') !== $date) {
            $skipped++;
            continue;
        }

        $sign = strcasecmp((string) ($transaction['transactionType'] ?? ''), 'Return') === 0 ? -1 : 1;
        foreach ((array) ($transaction['items'] ?? []) as $item) {
            $productId = (string) ($item['productId'] ?? '');
            if ($productId === '') {
                continue;
            }
            $sold[$productId]['quantity'] = ($sold[$productId]['quantity'] ?? 0.0)
                + $sign * (float) ($item['quantity'] ?? 0);
            $itemName = trim((string) ($item['name'] ?? ''));
            if ($itemName !== '') {
                $sold[$productId]['name'] = $itemName;
            }
        }
    }

    $productDetails = storeHubGetProducts($config, array_keys($sold));
    $pdo->beginTransaction();

    $lockSyncRun = $pdo->prepare(
        'INSERT INTO storehub_sync_runs (sync_date, synced_at)
         VALUES (:date, NOW())
         ON DUPLICATE KEY UPDATE sync_date = VALUES(sync_date)'
    );
    $lockSyncRun->execute([':date' => $date]);
    $lockSyncRunRow = $pdo->prepare(
        'SELECT sync_date FROM storehub_sync_runs WHERE sync_date = :date FOR UPDATE'
    );
    $lockSyncRunRow->execute([':date' => $date]);
    $lockSyncRunRow->fetchColumn();

    $insertMenu = $pdo->prepare(
        'INSERT INTO menu (product_id, menu_name, category, selling_price, description, is_active, menu_date)
         VALUES (:product_id, :menu_name, :category, :selling_price, :description, 1, :menu_date)
         ON DUPLICATE KEY UPDATE product_id = VALUES(product_id)'
    );
    $findMenu = $pdo->prepare('SELECT menu_id FROM menu WHERE product_id = :product_id LIMIT 1');
    $menuIds = [];
    $menuInserted = 0;
    $byDepartment = [];

    foreach ($sold as $productId => $sales) {
        $product = $productDetails[$productId] ?? null;
        if (!is_array($product)) {
            continue;
        }
        $category = storeHubProductDepartment($product);
        $name = trim((string) ($product['name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($sales['name'] ?? '')) ?: 'Unnamed';
        }

        $insertMenu->execute([
            ':product_id' => $productId,
            ':menu_name' => mb_substr($name, 0, 150),
            ':category' => $category,
            ':selling_price' => (float) ($product['unitPrice'] ?? $product['price'] ?? 0),
            ':description' => isset($product['description']) ? (string) $product['description'] : null,
            ':menu_date' => $date,
        ]);
        if ($insertMenu->rowCount() > 0) {
            $menuInserted++;
        }
        $findMenu->execute([':product_id' => $productId]);
        $menuId = $findMenu->fetchColumn();
        if ($menuId !== false) {
            $menuIds[$productId] = (int) $menuId;
        }
        $byDepartment[$category] = ($byDepartment[$category] ?? 0) + 1;
    }

    $ingredientUsage = [];
    $unitWarnings = [];
    if ($menuIds !== []) {
        $placeholders = implode(',', array_fill(0, count($menuIds), '?'));
        $recipes = $pdo->prepare(
            "SELECT m.product_id, m.menu_name, mi.quantity_used, mi.unit AS recipe_unit,
                    i.inventory_id, i.item_description, i.quantity AS content_per_item,
                    i.unit AS stock_unit
             FROM menu_ingredients mi
             INNER JOIN menu m ON m.menu_id = mi.menu_id
             INNER JOIN inventory i ON i.inventory_id = mi.inventory_id
             WHERE m.product_id IN ($placeholders)"
        );
        $recipes->execute(array_keys($menuIds));

        foreach ($recipes->fetchAll() as $recipe) {
            $productId = (string) $recipe['product_id'];
            $quantitySold = max(0.0, (float) ($sold[$productId]['quantity'] ?? 0));
            if ($quantitySold <= 0) {
                continue;
            }

            $contentPerItem = (float) $recipe['content_per_item'];
            $perItemUsed = storeHubConvertQuantity(
                (float) $recipe['quantity_used'],
                (string) $recipe['recipe_unit'],
                (string) $recipe['stock_unit']
            );
            if ($perItemUsed === null || $contentPerItem <= 0) {
                $unitWarnings[] = sprintf(
                    '%s: %s (%s per recipe) cannot be converted to %s or has no content quantity.',
                    $recipe['menu_name'],
                    $recipe['item_description'],
                    $recipe['recipe_unit'],
                    $recipe['stock_unit']
                );
                continue;
            }

            $inventoryId = (int) $recipe['inventory_id'];
            $packageUsage = ($perItemUsed * $quantitySold) / $contentPerItem;
            $ingredientUsage[$inventoryId] = ($ingredientUsage[$inventoryId] ?? 0.0) + $packageUsage;
        }
    }

    $previous = $pdo->prepare(
        'SELECT inventory_id, quantity_used
         FROM storehub_inventory_sync_usage
         WHERE sync_date = :sync_date'
    );
    $previous->execute([':sync_date' => $date]);
    foreach ($previous->fetchAll() as $row) {
        $inventoryId = (int) $row['inventory_id'];
        $ingredientUsage[$inventoryId] = $ingredientUsage[$inventoryId] ?? 0.0;
    }

    $lockInventory = $pdo->prepare(
        'SELECT stock FROM inventory WHERE inventory_id = :inventory_id FOR UPDATE'
    );
    $updateInventory = $pdo->prepare(
        'UPDATE inventory SET stock = :stock, updated_at = NOW() WHERE inventory_id = :inventory_id'
    );
    $previousUsage = $pdo->prepare(
        'SELECT quantity_used FROM storehub_inventory_sync_usage
         WHERE sync_date = :sync_date AND inventory_id = :inventory_id'
    );
    $saveUsage = $pdo->prepare(
        'INSERT INTO storehub_inventory_sync_usage (sync_date, inventory_id, quantity_used)
         VALUES (:sync_date, :inventory_id, :quantity_used)
         ON DUPLICATE KEY UPDATE quantity_used = VALUES(quantity_used)'
    );

    ksort($ingredientUsage);
    foreach ($ingredientUsage as $inventoryId => $packageUsage) {
        $packageUsage = round($packageUsage, 6);
        $previousUsage->execute([':sync_date' => $date, ':inventory_id' => $inventoryId]);
        $previousPackageUsage = (float) ($previousUsage->fetchColumn() ?: 0);
        $difference = round($packageUsage - $previousPackageUsage, 6);

        $lockInventory->execute([':inventory_id' => $inventoryId]);
        $stock = $lockInventory->fetchColumn();
        if ($stock === false || $stock === null) {
            throw new RuntimeException("Inventory item $inventoryId has no stock count. Set its stock before syncing.");
        }
        if ($difference !== 0.0) {
            $updateInventory->execute([
                ':stock' => round((float) $stock - $difference, 6),
                ':inventory_id' => $inventoryId,
            ]);
        }
        $saveUsage->execute([
            ':sync_date' => $date,
            ':inventory_id' => $inventoryId,
            ':quantity_used' => $packageUsage,
        ]);
    }

    $saveRun = $pdo->prepare(
        'INSERT INTO storehub_sync_runs (sync_date, synced_at, bar_items, menu_items, ingredients_deducted)
         VALUES (:date, NOW(), :bar_items, :menu_items, :ingredients_deducted)
         ON DUPLICATE KEY UPDATE
            synced_at = VALUES(synced_at),
            bar_items = VALUES(bar_items),
            menu_items = VALUES(menu_items),
            ingredients_deducted = VALUES(ingredients_deducted)'
    );
    $saveRun->execute([
        ':date' => $date,
        ':bar_items' => $byDepartment['Bar'] ?? 0,
        ':menu_items' => count($menuIds),
        ':ingredients_deducted' => count($ingredientUsage),
    ]);
    $pdo->commit();

    $result = [
        'date' => $date,
        'menuInserted' => $menuInserted,
        'menuProducts' => count($menuIds),
        'ingredientsDeducted' => count($ingredientUsage),
        'unitWarnings' => $unitWarnings,
        'skipped' => $skipped,
        'byDepartment' => $byDepartment,
    ];

    // Email only after the commit succeeds. A mail failure must never turn a
    // successful sync into an error response, so it is caught and logged.
    $emailSent = false;
    $emailError = null;
    try {
        $emailSent = storeHubSendSuccessEmail($result);
        if (!$emailSent) {
            $emailError = 'Mail is not configured (MAIL_HOST or MAIL_TO is empty).';
        }
    } catch (Throwable $mailError) {
        $emailError = $mailError->getMessage();
        error_log('[storehub_sync] email failed: ' . $emailError);
    }
    $result['emailSent'] = $emailSent;
    $result['emailError'] = $emailError;

    storeHubRespond(200, ['success' => true, 'data' => $result]);
} catch (InvalidArgumentException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    storeHubRespond(400, ['success' => false, 'message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[storehub_sync] ' . $exception->getMessage());
    storeHubRespond(502, ['success' => false, 'message' => $exception->getMessage()]);
}