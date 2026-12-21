<?php
declare(strict_types=1);

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/conn.php';

if (auth() === null) {
    header('Location: ' . url('/'));
    exit;
}

$department = (string) ($_POST['department'] ?? '');
$pagePath = $department === 'Bar'
    ? '/frontend/InventoryManagement/BarInventory.php'
    : '/frontend/InventoryManagement/KitchenInventory.php';
$redirectUrl = url($pagePath);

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

$inventoryId = filter_var($_POST['inventory_id'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_FLOAT);

if ($inventoryId === false) {
    $_SESSION['flash_error'] = 'Invalid inventory item.';
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

if ($stock === false || !is_finite((float) $stock) || (float) $stock < 0) {
    $_SESSION['flash_error'] = 'Stock must be a non-negative number of items.';
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

try {
    $pdo = db();
    $departmentPattern = $department . ' %';
    $check = $pdo->prepare("
        SELECT inventory_id
        FROM inventory
        WHERE inventory_id = :inventory_id
          AND (department = :department OR department LIKE :department_pattern)
        LIMIT 1
    ");
    $check->execute([
        ':inventory_id' => $inventoryId,
        ':department' => $department,
        ':department_pattern' => $departmentPattern,
    ]);

    if (!$check->fetch()) {
        $_SESSION['flash_error'] = 'Inventory item not found in this department.';
        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    $update = $pdo->prepare("
        UPDATE inventory
        SET stock = :stock, updated_at = NOW()
        WHERE inventory_id = :inventory_id
    ");
    $update->execute([
        ':stock' => $stock,
        ':inventory_id' => $inventoryId,
    ]);

    $_SESSION['flash_success'] = 'Inventory stock updated.';
} catch (PDOException $e) {
    error_log('Failed to update inventory stock: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Failed to update inventory stock.';
}

header('Location: ' . $redirectUrl, true, 303);
exit;
