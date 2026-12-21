<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/conn.php';

if (auth() === null) {
    header('Location: ' . url('/'));
    exit;
}

$department = (string) ($_POST['department'] ?? '');
$redirectPath = $department === 'Bar'
    ? '/frontend/InventoryManagement/BarInventory.php'
    : '/frontend/InventoryManagement/KitchenInventory.php';
$redirectUrl = url($redirectPath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['_csrf'] ?? ''))) {
    $_SESSION['flash_error'] = 'Your session expired. Please refresh and try again.';
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

if (!in_array($department, ['Kitchen', 'Bar'], true)) {
    $_SESSION['flash_error'] = 'Invalid inventory department.';
    header('Location: ' . url('/frontend/InventoryManagement/KitchenInventory.php'), true, 303);
    exit;
}

$itemName = trim((string) ($_POST['item_description'] ?? ''));
$sku = trim((string) ($_POST['sku'] ?? ''));
$type = 'Inventory';
$quantityRaw = (string) ($_POST['quantity'] ?? '');
$quantity = filter_var($quantityRaw, FILTER_VALIDATE_FLOAT);
$stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_FLOAT);
$unit = trim((string) ($_POST['unit'] ?? ''));
$minStock = filter_var($_POST['min_stock'] ?? 5, FILTER_VALIDATE_FLOAT);
$maxStock = filter_var($_POST['max_stock'] ?? 50, FILTER_VALIDATE_FLOAT);
$costPerUnit = filter_var($_POST['cost_per_unit'] ?? 0, FILTER_VALIDATE_FLOAT);
$supplier = trim((string) ($_POST['supplier'] ?? ''));
$inventoryDate = trim((string) ($_POST['inventory_date'] ?? ''));
$lastRestocked = trim((string) ($_POST['last_restocked'] ?? ''));
$countedBy = trim((string) ($_POST['counted_by'] ?? ''));
$remarks = trim((string) ($_POST['remarks'] ?? ''));

$validDate = static function (string $date): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
        return false;
    }

    return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
};

$errors = [];
if ($itemName === '' || mb_strlen($itemName) > 255) {
    $errors[] = 'Item name is required and must be 255 characters or fewer.';
}
if ($quantity === false || !is_finite((float) $quantity) || (float) $quantity < 0) {
    $errors[] = 'Content quantity must be a valid non-negative number.';
}
if ($stock === false || !is_finite((float) $stock) || (float) $stock < 0) {
    $errors[] = 'Stock must be a non-negative number of items.';
}
if ($unit === '' || mb_strlen($unit) > 50) {
    $errors[] = 'Unit is required and must be 50 characters or fewer.';
}
if ($minStock === false || !is_finite((float) $minStock) || (float) $minStock < 0) {
    $errors[] = 'Minimum stock must be a valid non-negative number.';
}
if ($maxStock === false || !is_finite((float) $maxStock) || (float) $maxStock < 0) {
    $errors[] = 'Maximum stock must be a valid non-negative number.';
} elseif ($minStock !== false && (float) $maxStock < (float) $minStock) {
    $errors[] = 'Maximum stock must be greater than or equal to minimum stock.';
}
if ($costPerUnit === false || !is_finite((float) $costPerUnit) || (float) $costPerUnit < 0) {
    $errors[] = 'Cost per unit must be a valid non-negative number.';
}
if (!$validDate($inventoryDate)) {
    $errors[] = 'Enter a valid inventory date.';
}
if ($lastRestocked !== '' && !$validDate($lastRestocked)) {
    $errors[] = 'Enter a valid last-restocked date.';
}
if (mb_strlen($sku) > 100 || mb_strlen($supplier) > 255 || mb_strlen($countedBy) > 150) {
    $errors[] = 'One or more text fields exceed the allowed length.';
}

if ($errors !== []) {
    $_SESSION['flash_error'] = implode(' ', $errors);
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

try {
    $pdo = db();
    $stmt = $pdo->prepare("
        INSERT INTO inventory (
            type, inventory_date, counted_by, department, item_description,
            quantity, stock, unit, beginning, purchases, sold_used, ending, remarks,
            sku, min_stock, max_stock, cost_per_unit, supplier, last_restocked
        ) VALUES (
            :type, :inventory_date, :counted_by, :department, :item_description,
            :quantity, :stock, :unit, NULL, 0, 0, NULL, :remarks,
            :sku, :min_stock, :max_stock, :cost_per_unit, :supplier, :last_restocked
        )
    ");
    $stmt->execute([
        ':type' => $type !== '' ? $type : 'Inventory',
        ':inventory_date' => $inventoryDate,
        ':counted_by' => $countedBy,
        ':department' => $department,
        ':item_description' => $itemName,
        ':quantity' => $quantity,
        ':stock' => $stock,
        ':unit' => $unit,
        ':remarks' => $remarks !== '' ? $remarks : null,
        ':sku' => $sku !== '' ? $sku : null,
        ':min_stock' => $minStock,
        ':max_stock' => $maxStock,
        ':cost_per_unit' => $costPerUnit,
        ':supplier' => $supplier,
        ':last_restocked' => $lastRestocked !== '' ? $lastRestocked : null,
    ]);

    $_SESSION['flash_success'] = 'Added "' . $itemName . '" to ' . $department . ' inventory.';
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['flash_error'] = 'An inventory item with that SKU already exists.';
    } else {
        error_log('Failed to add inventory item: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Failed to save the inventory item.';
    }
}

header('Location: ' . $redirectUrl, true, 303);
exit;
