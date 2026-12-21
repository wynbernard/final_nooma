<?php
declare(strict_types=1);

require_once __DIR__ . '/../../backend/database/session.php';
require_once __DIR__ . '/../../backend/database/conn.php';

$currentUser = auth();
if ($currentUser === null) {
    header('Location: ' . url('/'));
    exit;
}

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$where = [
    "(department = 'Kitchen' OR department LIKE 'Kitchen %')",
];
$params = [];

if ($search !== '') {
    $where[] = '(item_description LIKE :search_name OR COALESCE(sku, "") LIKE :search_sku OR COALESCE(supplier, "") LIKE :search_supplier)';
    $searchPattern = '%' . $search . '%';
    $params[':search_name'] = $searchPattern;
    $params[':search_sku'] = $searchPattern;
    $params[':search_supplier'] = $searchPattern;
}

if ($statusFilter === 'in') {
    $where[] = 'stock > min_stock';
} elseif ($statusFilter === 'low') {
    $where[] = 'stock > 0 AND stock <= min_stock';
} elseif ($statusFilter === 'out') {
    $where[] = 'stock = 0';
} elseif ($statusFilter === 'unset') {
    $where[] = 'stock IS NULL';
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$itemsStmt = $pdo->prepare("
    SELECT
        inventory_id, type, inventory_date, counted_by, department,
        item_description, quantity, stock, unit, beginning, purchases, sold_used,
        ending, remarks, sku, min_stock, max_stock, cost_per_unit,
        supplier, last_restocked, created_at, updated_at
    FROM inventory
    {$whereSql}
    ORDER BY item_description ASC
");
$itemsStmt->execute($params);
$items = $itemsStmt->fetchAll();

$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_items,
        COALESCE(SUM(stock), 0) AS total_stock,
        COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS out_count,
        COALESCE(SUM(CASE WHEN stock > 0 AND stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_count,
        COALESCE(SUM(stock * cost_per_unit), 0) AS stock_value
    FROM inventory
    WHERE department = 'Kitchen' OR department LIKE 'Kitchen %'
");
$statsStmt->execute();
$stats = $statsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Inventory | NOOMA</title>
    <link rel="icon" type="image/png" href="<?= e(url('/frontend/public/assets/image.png')) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="<?= e(url('/frontend/js/AutoFilter.js')) ?>" defer></script>
</head>
<body class="bg-slate-100 text-slate-800">
<div class="flex min-h-screen">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="flex min-w-0 flex-1 flex-col lg:ml-64">
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <main class="flex-1 p-4 md:p-8">
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Kitchen Inventory</h1>
                    <p class="mt-1 text-sm text-slate-500">Stock records assigned to the Kitchen department.</p>
                </div>
                <button type="button" onclick="openInventoryAddModal()" class="inline-flex items-center justify-center rounded-lg bg-orange-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-800 focus:outline-none focus:ring-2 focus:ring-orange-600 focus:ring-offset-2">
                    <i class="fa-solid fa-plus mr-2"></i>
                    Add Kitchen Inventory
                </button>
            </div>

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Kitchen Items</p>
                    <h2 class="mt-2 text-3xl font-bold text-slate-900"><?= number_format((int) $stats['total_items']) ?></h2>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Low Stock</p>
                    <h2 class="mt-2 text-3xl font-bold text-amber-600"><?= number_format((int) $stats['low_count']) ?></h2>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Out of Stock</p>
                    <h2 class="mt-2 text-3xl font-bold text-red-600"><?= number_format((int) $stats['out_count']) ?></h2>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Stock Value</p>
                    <h2 class="mt-2 text-3xl font-bold text-orange-800">₱<?= number_format((float) $stats['stock_value'], 2) ?></h2>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center">
                    <div>
                        <h2 class="font-semibold text-slate-900">Kitchen Inventory Table</h2>
                        <p id="kitchenInventoryCount" class="mt-1 text-sm text-slate-500"><?= count($items) ?> item(s) found</p>
                    </div>
                    <form
                        method="GET"
                        data-auto-filter
                        data-results-target="kitchenInventoryRows"
                        data-count-target="kitchenInventoryCount"
                        data-filter-status="kitchenInventoryFilterStatus"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700">
                            <option value="">All Stock Status</option>
                            <option value="in" <?= $statusFilter === 'in' ? 'selected' : '' ?>>In Stock</option>
                            <option value="low" <?= $statusFilter === 'low' ? 'selected' : '' ?>>Low Stock</option>
                            <option value="out" <?= $statusFilter === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                            <option value="unset" <?= $statusFilter === 'unset' ? 'selected' : '' ?>>Stock Not Set</option>
                        </select>
                        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search item, SKU, supplier..." class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm sm:w-64">
                        <span id="kitchenInventoryFilterStatus" class="text-xs text-slate-500" role="status" aria-live="polite"></span>
                        <?php if ($search !== '' || $statusFilter !== ''): ?>
                            <a href="KitchenInventory.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="w-full">
                    <table class="w-full table-fixed text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-[10px] uppercase tracking-wide text-slate-500 sm:text-xs">
                            <tr>
                                <th class="w-[40%] break-words px-2 py-3 sm:px-4 md:w-[30%] xl:w-[25%] 2xl:w-[22%]">Item</th>
                                <th class="w-[24%] break-words px-2 py-3 sm:px-4 md:w-[18%] xl:w-[15%] 2xl:w-[14%]">Content / Item</th>
                                <th class="w-[18%] break-words px-2 py-3 sm:px-4 md:w-[18%] xl:w-[15%] 2xl:w-[14%]">Stock (Packages)</th>
                                <th class="w-[18%] break-words px-2 py-3 sm:px-4 md:w-[17%] xl:w-[15%] 2xl:w-[14%]">Status</th>
                                <th class="hidden px-4 py-3 text-right md:table-cell md:w-[17%] xl:w-[15%] 2xl:w-[12%]">Min Stock</th>
                                <th class="hidden px-4 py-3 text-right xl:table-cell xl:w-[15%] 2xl:w-[12%]">Cost / Item</th>
                                <th class="hidden px-4 py-3 2xl:table-cell 2xl:w-[12%]">Updated</th>
                            </tr>
                        </thead>
                        <tbody id="kitchenInventoryRows" class="divide-y divide-slate-100">
                            <?php if ($items !== []): ?>
                                <?php foreach ($items as $item): ?>
                                    <?php
                                    $quantity = (float) $item['quantity'];
                                    $stock = $item['stock'] !== null ? (float) $item['stock'] : null;
                                    $minStock = (float) $item['min_stock'];
                                    $stockStatus = $stock === null ? 'unset' : ($stock <= 0 ? 'out' : ($stock <= $minStock ? 'low' : 'in'));
                                    ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="break-words px-2 py-3 font-semibold text-slate-900 sm:px-4 sm:py-4">
                                            <span class="block"><?= e($item['item_description']) ?></span>
                                            <?php if (!empty($item['sku'])): ?>
                                                <span class="mt-1 block break-all text-[10px] font-normal text-slate-500 sm:text-xs"><?= e($item['sku']) ?></span>
                                            <?php endif; ?>
                                            <button
                                                type="button"
                                                onclick='openInventoryQuantityModal(<?= json_encode([
                                                    "inventory_id" => (int) $item["inventory_id"],
                                                    "item_description" => (string) $item["item_description"],
                                                    "stock" => $stock,
                                                    "unit" => (string) $item["unit"],
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                                                class="mt-2 inline-flex items-center gap-1 rounded-md border border-blue-200 px-2 py-1 text-[10px] font-medium text-blue-700 hover:bg-blue-50 sm:text-xs"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                                Update Stock
                                            </button>
                                        </td>
                                        <td class="break-words px-2 py-3 font-semibold text-slate-900 sm:px-4 sm:py-4">
                                            <?= number_format($quantity, 2) ?>
                                            <span class="block text-[10px] font-normal text-slate-500 sm:inline sm:text-xs"><?= e($item['unit']) ?></span>
                                        </td>
                                        <td class="break-words px-2 py-3 font-semibold text-slate-900 sm:px-4 sm:py-4">
                                            <?= $stock === null ? '<span class="font-normal text-slate-400">Not set</span>' : rtrim(rtrim(number_format($stock, 6, '.', ','), '0'), '.') ?>
                                            <?php if ($stock !== null): ?><span class="block text-[10px] font-normal text-slate-500 sm:text-xs">items</span><?php endif; ?>
                                        </td>
                                        <td class="break-words px-2 py-3 sm:px-4 sm:py-4">
                                            <?php if ($stockStatus === 'unset'): ?>
                                                <span title="Stock count not set" class="inline-block rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600 sm:px-3 sm:text-xs">Not Set</span>
                                            <?php elseif ($stockStatus === 'out'): ?>
                                                <span title="Out of Stock" class="inline-block rounded-full bg-red-100 px-2 py-1 text-[10px] font-semibold text-red-700 sm:px-3 sm:text-xs">Out</span>
                                            <?php elseif ($stockStatus === 'low'): ?>
                                                <span title="Low Stock" class="inline-block rounded-full bg-amber-100 px-2 py-1 text-[10px] font-semibold text-amber-700 sm:px-3 sm:text-xs">Low</span>
                                            <?php else: ?>
                                                <span title="In Stock" class="inline-block rounded-full bg-green-100 px-2 py-1 text-[10px] font-semibold text-green-700 sm:px-3 sm:text-xs">In Stock</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="hidden px-4 py-4 text-right text-slate-600 md:table-cell"><?= number_format($minStock, 0) ?> items</td>
                                        <td class="hidden px-4 py-4 text-right text-slate-600 xl:table-cell">₱<?= number_format((float) $item['cost_per_unit'], 2) ?></td>
                                        <td class="hidden px-4 py-4 text-slate-600 xl:table-cell"><?= e(date('M d, Y', strtotime($item['updated_at']))) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-5 py-12 text-center">
                                        <p class="font-semibold text-slate-700">No Kitchen inventory items found</p>
                                        <p class="mt-1 text-sm text-slate-500">Items with a department starting with “Kitchen” will appear here.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <?php $inventoryDepartment = 'Kitchen'; require __DIR__ . '/InventoryItemModal.php'; ?>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    </div>
</div>
</body>
</html>
