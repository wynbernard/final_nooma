<?php
declare(strict_types=1);

require_once __DIR__ . '/../../backend/database/session.php';
require_once __DIR__ . '/../../backend/database/conn.php';

$isAjaxRequest = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

$currentUser = auth();
if ($currentUser === null) {
    if ($isAjaxRequest) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Your session expired. Please sign in again.']);
        exit;
    }
    header('Location: ' . url('/'));
    exit;
}

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$redirectUrl = url('/frontend/InventoryManagement/Product.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string) ($_POST['_csrf'] ?? '');
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), $postedToken)) {
        if ($isAjaxRequest) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Your session expired. Please refresh and try again.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Your session expired. Please refresh and try again.';
        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_category') {
        $menuId = filter_var($_POST['menu_id'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $category = trim((string) ($_POST['category'] ?? ''));

        if ($menuId === false || !in_array($category, ['Kitchen', 'Bar'], true)) {
            $_SESSION['flash_error'] = 'Invalid product category.';
        } else {
            $stmt = $pdo->prepare('UPDATE menu SET category = :category, updated_at = NOW() WHERE menu_id = :menu_id');
            $stmt->execute([
                ':category' => $category,
                ':menu_id' => $menuId,
            ]);
            $_SESSION['flash_success'] = 'Product category updated to ' . $category . '.';
        }

        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    if ($action === 'add_ingredient') {
        $menuId = filter_var($_POST['menu_id'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $inventoryId = filter_var($_POST['inventory_id'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $quantityUsed = filter_var($_POST['quantity_used'] ?? '', FILTER_VALIDATE_FLOAT);
        $unit = trim((string) ($_POST['unit'] ?? ''));
        $errorMessage = null;
        $successMessage = '';

        if ($menuId === false || $inventoryId === false || $quantityUsed === false || $quantityUsed <= 0) {
            $errorMessage = 'Select an ingredient and enter a valid quantity.';
        } elseif ($unit === '' || mb_strlen($unit) > 50) {
            $errorMessage = 'Enter a valid unit for the ingredient.';
        } else {
            try {
                $existing = $pdo->prepare("
                    SELECT menu_ingredient_id
                    FROM menu_ingredients
                    WHERE menu_id = :menu_id AND inventory_id = :inventory_id
                    LIMIT 1
                ");
                $existing->execute([
                    ':menu_id' => $menuId,
                    ':inventory_id' => $inventoryId,
                ]);
                $existingIngredient = $existing->fetch();

                if ($existingIngredient) {
                    $save = $pdo->prepare("
                        UPDATE menu_ingredients
                        SET quantity_used = :quantity_used, unit = :unit
                        WHERE menu_ingredient_id = :menu_ingredient_id
                    ");
                    $save->execute([
                        ':quantity_used' => $quantityUsed,
                        ':unit' => $unit,
                        ':menu_ingredient_id' => $existingIngredient['menu_ingredient_id'],
                    ]);
                    $successMessage = 'Ingredient quantity was updated.';
                } else {
                    $save = $pdo->prepare("
                        INSERT INTO menu_ingredients (menu_id, inventory_id, quantity_used, unit)
                        VALUES (:menu_id, :inventory_id, :quantity_used, :unit)
                    ");
                    $save->execute([
                        ':menu_id' => $menuId,
                        ':inventory_id' => $inventoryId,
                        ':quantity_used' => $quantityUsed,
                        ':unit' => $unit,
                    ]);
                    $successMessage = 'Ingredient was added to the product.';
                }
            } catch (PDOException $exception) {
                error_log('Failed to save product ingredient: ' . $exception->getMessage());
                $errorMessage = 'Failed to save the ingredient. Please try again.';
            }
        }

        if ($isAjaxRequest) {
            header('Content-Type: application/json; charset=utf-8');
            if ($errorMessage !== null) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $errorMessage]);
                exit;
            }

            $ingredientsStmt = $pdo->prepare("
                SELECT
                    mi.menu_ingredient_id,
                    mi.menu_id,
                    mi.inventory_id,
                    mi.quantity_used,
                    mi.unit,
                    i.item_description AS ingredient_name
                FROM menu_ingredients mi
                INNER JOIN inventory i ON i.inventory_id = mi.inventory_id
                WHERE mi.menu_id = :menu_id
                ORDER BY i.item_description ASC
            ");
            $ingredientsStmt->execute([':menu_id' => $menuId]);
            echo json_encode([
                'success' => true,
                'message' => $successMessage,
                'ingredients' => $ingredientsStmt->fetchAll(),
            ]);
            exit;
        }

        if ($errorMessage !== null) {
            $_SESSION['flash_error'] = $errorMessage;
        } else {
            $_SESSION['flash_success'] = $successMessage;
        }
        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    if ($action === 'delete_ingredient') {
        $ingredientId = filter_var($_POST['menu_ingredient_id'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($ingredientId === false) {
            $_SESSION['flash_error'] = 'Invalid ingredient record.';
        } else {
            $delete = $pdo->prepare('DELETE FROM menu_ingredients WHERE menu_ingredient_id = :menu_ingredient_id');
            $delete->execute([':menu_ingredient_id' => $ingredientId]);
            $_SESSION['flash_success'] = 'Ingredient was removed from the product.';
        }

        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    $_SESSION['flash_error'] = 'Invalid product action.';
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

$search = trim((string) ($_GET['search'] ?? ''));
$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(menu_name LIKE :search_name OR COALESCE(product_id, "") LIKE :search_product OR COALESCE(description, "") LIKE :search_description)';
    $searchPattern = '%' . $search . '%';
    $params[':search_name'] = $searchPattern;
    $params[':search_product'] = $searchPattern;
    $params[':search_description'] = $searchPattern;
}

if ($categoryFilter !== '') {
    $where[] = 'category = :category';
    $params[':category'] = $categoryFilter;
}

if ($statusFilter === 'active') {
    $where[] = 'is_active = 1';
} elseif ($statusFilter === 'inactive') {
    $where[] = 'is_active = 0';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$productsStmt = $pdo->prepare("
    SELECT
        menu_id,
        product_id,
        menu_name,
        category,
        selling_price,
        description,
        is_active,
        created_at,
        updated_at,
        menu_date
    FROM menu
    {$whereSql}
    ORDER BY menu_name ASC
");
$productsStmt->execute($params);
$products = $productsStmt->fetchAll();

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_products,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_products,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive_products,
        COALESCE(SUM(CASE WHEN is_active = 1 THEN selling_price ELSE 0 END), 0) AS active_catalog_value
    FROM menu
")->fetch();

$inventoryItems = $pdo->query("
    SELECT inventory_id, item_description, department, unit
    FROM inventory
    WHERE item_description IS NOT NULL AND item_description <> ''
    ORDER BY item_description ASC
")->fetchAll();

$ingredientRowsStmt = $pdo->query("
    SELECT
        mi.menu_ingredient_id,
        mi.menu_id,
        mi.inventory_id,
        mi.quantity_used,
        mi.unit,
        i.item_description AS ingredient_name
    FROM menu_ingredients mi
    INNER JOIN inventory i ON i.inventory_id = mi.inventory_id
    ORDER BY i.item_description ASC
");
$ingredientRows = $ingredientRowsStmt->fetchAll();

$ingredientsByProduct = [];
foreach ($ingredientRows as $ingredientRow) {
    $ingredientsByProduct[(int) $ingredientRow['menu_id']][] = $ingredientRow;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | NOOMA</title>
    <link rel="icon" type="image/png" href="<?= e(url('/frontend/public/assets/image.png')) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: { 700: '#17365D', 800: '#102A43', 900: '#0B1F33' }
                    }
                }
            }
        };
    </script>
    <script src="<?= e(url('/frontend/js/AutoFilter.js')) ?>" defer></script>
</head>
<body class="bg-slate-100 text-slate-800">
<div class="flex min-h-screen">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="flex min-w-0 flex-1 flex-col lg:ml-64">
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <main class="flex-1 p-4 md:p-8">
            <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Products</h1>
                    <p class="mt-1 text-sm text-slate-500">View restaurant menu products and pricing.</p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div>
                        <label for="storehub_sync_date" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">StoreHub sync date</label>
                        <input
                            type="date"
                            id="storehub_sync_date"
                            value="<?= e((new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d')) ?>"
                            required
                            class="mt-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-navy-700"
                        >
                    </div>
                    <!-- <button
                        type="button"
                        id="storehub_sync_button"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <i class="fa-solid fa-rotate"></i>
                        <span>Test StoreHub Sync</span>
                    </button> -->
                </div>
            </div>
            <!-- <p class="mb-4 text-sm text-amber-800">
                Testing runs a real sync for the selected date: it adds missing products and deducts mapped ingredient stock.
                Re-running the date will not double-deduct. A notification email is sent after each successful sync.
            </p> -->
            <div id="storehub_sync_result" class="mb-6 hidden rounded-xl border p-4 text-sm" role="status" aria-live="polite">
                <p id="storehub_sync_summary" class="font-semibold"></p>
                <p id="storehub_sync_departments" class="mt-1"></p>
                <p id="storehub_sync_email" class="mt-1"></p>
                <ul id="storehub_sync_warnings" class="mt-2 list-inside list-disc text-amber-800"></ul>
                <button type="button" id="storehub_sync_refresh" class="mt-3 hidden rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-white">
                    Refresh Products
                </button>
            </div>

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Total Products</p>
                    <h2 class="mt-2 text-3xl font-bold text-slate-900"><?= number_format((int) $stats['total_products']) ?></h2>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Active Products</p>
                    <h2 class="mt-2 text-3xl font-bold text-green-600"><?= number_format((int) $stats['active_products']) ?></h2>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Inactive Products</p>
                    <h2 class="mt-2 text-3xl font-bold text-red-600"><?= number_format((int) $stats['inactive_products']) ?></h2>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Active Catalog Value</p>
                    <h2 class="mt-2 text-3xl font-bold text-navy-800">₱<?= number_format((float) $stats['active_catalog_value'], 2) ?></h2>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center">
                    <div>
                        <h2 class="font-semibold text-slate-900">Product Table</h2>
                        <p id="productFilterCount" class="mt-1 text-sm text-slate-500"><?= count($products) ?> product(s) found</p>
                    </div>
                    <form
                        method="GET"
                        data-auto-filter
                        data-results-target="productRows"
                        data-count-target="productFilterCount"
                        data-filter-status="productFilterStatus"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <select name="category" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-navy-700">
                            <option value="">All Categories</option>
                            <option value="Kitchen" <?= $categoryFilter === 'Kitchen' ? 'selected' : '' ?>>Kitchen</option>
                            <option value="Bar" <?= $categoryFilter === 'Bar' ? 'selected' : '' ?>>Bar</option>
                        </select>
                        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-navy-700">
                            <option value="">All Status</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search product or product ID..." class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none focus:border-navy-700 sm:w-64">
                        <span id="productFilterStatus" class="text-xs text-slate-500" role="status" aria-live="polite"></span>
                        <?php if ($search !== '' || $categoryFilter !== '' || $statusFilter !== ''): ?>
                            <a href="Product.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-4">Menu Name</th>
                                <th class="px-5 py-4">Category</th>
                                <th class="px-5 py-4">Selling Price</th>
                                <th class="px-5 py-4">Description</th>
                                <th class="px-5 py-4">Status</th>
                                <th class="px-5 py-4 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productRows" class="divide-y divide-slate-100">
                            <?php if ($products !== []): ?>
                                <?php foreach ($products as $product): ?>
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="px-5 py-4 font-semibold text-slate-900"><?= e($product['menu_name']) ?></td>
                                        <td class="px-5 py-4 text-slate-600"><?= e($product['category'] ?: '—') ?></td>
                                        <td class="px-5 py-4 font-semibold text-slate-700">₱<?= number_format((float) $product['selling_price'], 2) ?></td>
                                        <td class="max-w-xs px-5 py-4 text-slate-600">
                                            <span class="block truncate" title="<?= e($product['description'] ?? '') ?>">
                                                <?= e($product['description'] ?: '—') ?>
                                            </span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <?php if ((int) $product['is_active'] === 1): ?>
                                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>
                                            <?php else: ?>
                                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-5 py-4">
                                            <div class="flex justify-center">
                                                <button
                                                    type="button"
                                                    onclick='openProductIngredientsModal(<?= json_encode($product, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, <?= json_encode($ingredientsByProduct[(int) $product['menu_id']] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                                                    class="inline-flex items-center gap-2 rounded-lg border border-blue-200 px-3 py-2 text-sm font-medium text-blue-700 transition hover:bg-blue-50"
                                                >
                                                    <i class="fa-solid fa-bowl-food"></i>
                                                    Ingredients
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center">
                                        <div class="text-3xl text-slate-400"><i class="fa-solid fa-box-open"></i></div>
                                        <p class="mt-3 font-semibold text-slate-700">No products found</p>
                                        <p class="mt-1 text-sm text-slate-500">Try another search or filter.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <div id="productIngredientsModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="productIngredientsTitle">
            <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h2 id="productIngredientsTitle" class="text-lg font-bold text-slate-900">Product Ingredients</h2>
                        <p id="productIngredientsName" class="mt-0.5 text-sm text-slate-500"></p>
                    </div>
                    <button type="button" onclick="closeProductIngredientsModal()" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close modal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="space-y-5 p-6">
                    <form method="POST" action="<?= e($redirectUrl) ?>" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-[1fr_180px_auto] sm:items-end">
                        <input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
                        <input type="hidden" name="action" value="update_category">
                        <input type="hidden" name="menu_id" id="product_category_menu_id" value="">
                        <div>
                            <label for="product_category" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Product Category</label>
                            <select id="product_category" name="category" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-navy-700">
                                <option value="Kitchen">Kitchen</option>
                                <option value="Bar">Bar</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 sm:justify-self-end">
                            <button type="submit" class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900">Save Category</button>
                        </div>
                    </form>

                    <form id="productIngredientForm" method="POST" action="<?= e($redirectUrl) ?>" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 p-4 md:grid-cols-[2fr_1fr_1fr_auto] md:items-end">
                        <input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
                        <input type="hidden" name="action" value="add_ingredient">
                        <input type="hidden" name="menu_id" id="ingredient_menu_id" value="">
                        <div>
                            <label for="ingredient_inventory_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Ingredient</label>
                            <select id="ingredient_inventory_id" name="inventory_id" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-navy-700">
                                <option value="">Select inventory item</option>
                                <?php foreach ($inventoryItems as $inventoryItem): ?>
                                    <option
                                        value="<?= e((string) $inventoryItem['inventory_id']) ?>"
                                        data-department="<?= e($inventoryItem['department'] ?? '') ?>"
                                        data-unit="<?= e($inventoryItem['unit'] ?? '') ?>"
                                    >
                                        <?= e($inventoryItem['item_description']) ?>
                                        <?php if (!empty($inventoryItem['department'])): ?>
                                            (<?= e($inventoryItem['department']) ?>)
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="ingredient_quantity" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Quantity Used</label>
                            <input type="number" id="ingredient_quantity" name="quantity_used" min="0.001" step="0.001" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700">
                        </div>
                        <div>
                            <label for="ingredient_unit" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Unit</label>
                            <input type="text" id="ingredient_unit" name="unit" maxlength="50" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700">
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900">
                            <i class="fa-solid fa-plus"></i>
                            Add
                        </button>
                    </form>
                    <p id="productIngredientStatus" class="text-sm" role="status" aria-live="polite"></p>

                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Ingredient</th>
                                    <th class="px-4 py-3">Quantity Used</th>
                                    <th class="px-4 py-3">Unit</th>
                                    <th class="px-4 py-3 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="productIngredientsTableBody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function () {
            const modal = document.getElementById('productIngredientsModal');
            const categoryMenuId = document.getElementById('product_category_menu_id');
            const ingredientMenuId = document.getElementById('ingredient_menu_id');
            const categorySelect = document.getElementById('product_category');
            const inventorySelect = document.getElementById('ingredient_inventory_id');
            const quantityInput = document.getElementById('ingredient_quantity');
            const unitInput = document.getElementById('ingredient_unit');
            const ingredientForm = document.getElementById('productIngredientForm');
            const ingredientStatus = document.getElementById('productIngredientStatus');
            const csrf = <?= json_encode((string) ($_SESSION['csrf'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const storeHubSyncButton = document.getElementById('storehub_sync_button');
            const storeHubSyncDate = document.getElementById('storehub_sync_date');
            const storeHubSyncResult = document.getElementById('storehub_sync_result');
            const storeHubSyncSummary = document.getElementById('storehub_sync_summary');
            const storeHubSyncDepartments = document.getElementById('storehub_sync_departments');
            const storeHubSyncEmail = document.getElementById('storehub_sync_email');
            const storeHubSyncWarnings = document.getElementById('storehub_sync_warnings');
            const storeHubSyncRefresh = document.getElementById('storehub_sync_refresh');
            const storeHubSyncEndpoint = <?= json_encode(url('/backend/InventoryManagement/StoreHubSync.php'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

            storeHubSyncButton?.addEventListener('click', async function () {
                if (!storeHubSyncDate.value) {
                    storeHubSyncSummary.textContent = 'Choose a sync date first.';
                    storeHubSyncDepartments.textContent = '';
                    storeHubSyncEmail.textContent = '';
                    storeHubSyncResult.className = 'mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800';
                    storeHubSyncResult.classList.remove('hidden');
                    return;
                }

                if (!window.confirm('This performs a real StoreHub sync, can change menu products and inventory stock, and sends a notification email. Continue?')) {
                    return;
                }

                storeHubSyncButton.disabled = true;
                storeHubSyncButton.querySelector('span').textContent = 'Syncing...';
                storeHubSyncResult.classList.add('hidden');
                storeHubSyncWarnings.textContent = '';
                storeHubSyncEmail.textContent = '';
                storeHubSyncRefresh.classList.add('hidden');

                try {
                    const response = await fetch(storeHubSyncEndpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrf
                        },
                        body: JSON.stringify({ date: storeHubSyncDate.value })
                    });
                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'StoreHub sync failed.');
                    }

                    const data = result.data || {};
                    const departments = Object.entries(data.byDepartment || {})
                        .map(([name, count]) => `${name}: ${count}`)
                        .join(' · ');
                    storeHubSyncSummary.textContent =
                        `Sync complete: ${data.menuInserted || 0} new product(s), ${data.menuProducts || 0} menu product(s) checked, and ${data.ingredientsDeducted || 0} ingredient stock item(s) adjusted.`;
                    storeHubSyncDepartments.textContent = departments ? `Products by department — ${departments}` : '';

                    storeHubSyncEmail.textContent = data.emailSent
                        ? 'Notification email sent.'
                        : 'Notification email was NOT sent: ' + (data.emailError || 'unknown error');
                    storeHubSyncEmail.className = data.emailSent
                        ? 'mt-1 font-medium text-green-800'
                        : 'mt-1 font-medium text-amber-800';

                    (data.unitWarnings || []).forEach((warning) => {
                        const item = document.createElement('li');
                        item.textContent = warning;
                        storeHubSyncWarnings.appendChild(item);
                    });

                    storeHubSyncResult.className = 'mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800';
                    storeHubSyncResult.classList.remove('hidden');
                    storeHubSyncRefresh.classList.toggle('hidden', (data.menuInserted || 0) === 0);
                } catch (error) {
                    storeHubSyncSummary.textContent = error instanceof Error ? error.message : 'StoreHub sync failed.';
                    storeHubSyncDepartments.textContent = '';
                    storeHubSyncEmail.textContent = '';
                    storeHubSyncResult.className = 'mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800';
                    storeHubSyncResult.classList.remove('hidden');
                } finally {
                    storeHubSyncButton.disabled = false;
                    storeHubSyncButton.querySelector('span').textContent = 'Test StoreHub Sync';
                }
            });

            storeHubSyncRefresh?.addEventListener('click', function () {
                window.location.reload();
            });

            ingredientForm?.addEventListener('submit', async function (event) {
                event.preventDefault();
                const submitButton = ingredientForm.querySelector('button[type="submit"]');
                const originalButtonContent = submitButton.innerHTML;
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
                ingredientStatus.textContent = '';
                ingredientStatus.className = 'text-sm text-slate-500';

                try {
                    const ingredientEndpoint = new URL(window.location.href);
                    ingredientEndpoint.search = '';
                    ingredientEndpoint.hash = '';
                    const response = await fetch(ingredientEndpoint.toString(), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new FormData(ingredientForm)
                    });
                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.toLowerCase().includes('application/json')) {
                        throw new Error(response.redirected
                            ? 'Your session may have expired. Refresh the page and sign in again.'
                            : `Unexpected server response (${response.status}). Please refresh and try again.`);
                    }

                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Failed to save the ingredient.');
                    }

                    renderIngredients(result.ingredients || []);
                    inventorySelect.value = '';
                    quantityInput.value = '';
                    unitInput.value = '';
                    ingredientStatus.textContent = result.message;
                    ingredientStatus.className = 'text-sm text-green-700';
                } catch (error) {
                    ingredientStatus.textContent = error instanceof Error
                        ? error.message
                        : 'Failed to save the ingredient. Please try again.';
                    ingredientStatus.className = 'text-sm text-red-700';
                } finally {
                    submitButton.disabled = false;
                    submitButton.innerHTML = originalButtonContent;
                }
            });

            window.openProductIngredientsModal = function (product, ingredients) {
                if (!modal || !product) return;

                const menuId = String(product.menu_id);
                categoryMenuId.value = menuId;
                ingredientMenuId.value = menuId;
                categorySelect.value = product.category === 'Bar' ? 'Bar' : 'Kitchen';
                ingredientStatus.textContent = '';
                document.getElementById('productIngredientsName').textContent =
                    product.menu_name + ' — ' + (product.category || 'Uncategorized');

                inventorySelect.value = '';
                quantityInput.value = '';
                unitInput.value = '';

                const category = categorySelect.value;
                Array.from(inventorySelect.options).forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }
                    const department = (option.dataset.department || '').toLowerCase();
                    const matchesCategory =
                        category === 'Bar'
                            ? department.includes('bar')
                            : department.includes('kitchen');
                    option.hidden = !matchesCategory;
                });

                renderIngredients(ingredients || []);
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            function renderIngredients(ingredients) {
                const tbody = document.getElementById('productIngredientsTableBody');
                tbody.textContent = '';

                if (!ingredients.length) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 4;
                    cell.className = 'px-4 py-8 text-center text-sm text-slate-500';
                    cell.textContent = 'No ingredients added to this product.';
                    row.appendChild(cell);
                    tbody.appendChild(row);
                    return;
                }

                ingredients.forEach((ingredient) => {
                    const row = document.createElement('tr');

                    const nameCell = document.createElement('td');
                    nameCell.className = 'px-4 py-3 font-medium text-slate-900';
                    nameCell.textContent = ingredient.ingredient_name || 'Unknown ingredient';

                    const quantityCell = document.createElement('td');
                    quantityCell.className = 'px-4 py-3 text-slate-600';
                    quantityCell.textContent = Number(ingredient.quantity_used).toLocaleString();

                    const unitCell = document.createElement('td');
                    unitCell.className = 'px-4 py-3 text-slate-600';
                    unitCell.textContent = ingredient.unit || '';

                    const actionCell = document.createElement('td');
                    actionCell.className = 'px-4 py-3 text-center';

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = <?= json_encode($redirectUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_csrf';
                    csrfInput.value = csrf;

                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'delete_ingredient';

                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'menu_ingredient_id';
                    idInput.value = ingredient.menu_ingredient_id;

                    const deleteButton = document.createElement('button');
                    deleteButton.type = 'submit';
                    deleteButton.className = 'rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50';
                    deleteButton.textContent = 'Remove';

                    form.append(csrfInput, actionInput, idInput, deleteButton);
                    actionCell.appendChild(form);

                    row.append(nameCell, quantityCell, unitCell, actionCell);
                    tbody.appendChild(row);
                });
            }

            window.closeProductIngredientsModal = function () {
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            categorySelect?.addEventListener('change', function () {
                const category = categorySelect.value;
                Array.from(inventorySelect.options).forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }
                    const department = (option.dataset.department || '').toLowerCase();
                    option.hidden = !(category === 'Bar'
                        ? department.includes('bar')
                        : department.includes('kitchen'));
                });
                inventorySelect.value = '';
                unitInput.value = '';
            });

            inventorySelect?.addEventListener('change', function () {
                const selected = inventorySelect.selectedOptions[0];
                unitInput.value = selected?.dataset.unit || '';
            });

            modal?.addEventListener('click', function (event) {
                if (event.target === modal) closeProductIngredientsModal();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeProductIngredientsModal();
                }
            });
        })();
        </script>

        <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    </div>
</div>
</body>
</html>