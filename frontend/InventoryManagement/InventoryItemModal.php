<div id="inventoryAddModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="inventoryAddModalTitle">
    <div class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h2 id="inventoryAddModalTitle" class="text-lg font-bold text-slate-900">Add <?= e($inventoryDepartment) ?> Inventory</h2>
                <p class="mt-0.5 text-sm text-slate-500">Enter stock details for the <?= e(strtolower($inventoryDepartment)) ?> department.</p>
            </div>
            <button type="button" onclick="closeInventoryAddModal()" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Close dialog">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="../../backend/InventoryManagement/InventoryItemCreate.php" class="flex min-h-0 flex-1 flex-col">
            <input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
            <input type="hidden" name="department" value="<?= e($inventoryDepartment) ?>">

            <div class="min-h-0 flex-1 overflow-y-auto p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="item_description" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Item Name <span class="text-red-500">*</span></label>
                    <input type="text" id="item_description" name="item_description" maxlength="255" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div>
                    <label for="type" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Type</label>
                    <input type="text" id="type" name="type" value="Inventory" readonly class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-500 outline-none">
                </div>
                <div>
                    <label for="quantity" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Content per Item <span class="text-red-500">*</span></label>
                    <input type="number" id="quantity" name="quantity" min="0" step="0.01" value="0" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div>
                    <label for="stock" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Stock (Package Equivalents) <span class="text-red-500">*</span></label>
                    <input type="number" id="stock" name="stock" min="0" step="0.000001" value="0" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div>
                    <label for="unit" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Content Unit <span class="text-red-500">*</span></label>
                    <select id="unit" name="unit" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                        <option value="pcs" selected>Pieces (pcs)</option>
                        <option value="kg">Kilograms (kg)</option>
                        <option value="g">Grams (g)</option>
                        <option value="L">Liters (L)</option>
                        <option value="ml">Milliliters (ml)</option>
                        <option value="bottle">Bottle</option>
                        <option value="can">Can</option>
                        <option value="pack">Pack</option>
                        <option value="box">Box</option>
                        <option value="bag">Bag</option>
                        <option value="case">Case</option>
                        <option value="bunch">Bunch</option>
                    </select>
                </div>
                <div>
                    <label for="min_stock" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Minimum Stock</label>
                    <input type="number" id="min_stock" name="min_stock" min="0" step="0.01" value="5" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div>
                    <label for="max_stock" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Maximum Stock</label>
                    <input type="number" id="max_stock" name="max_stock" min="0" step="0.01" value="50" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div>
                    <label for="cost_per_unit" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Cost per Unit</label>
                    <input type="number" id="cost_per_unit" name="cost_per_unit" min="0" step="0.01" value="0" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div>
                    <label for="inventory_date" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Inventory Date</label>
                    <input type="date" id="inventory_date" name="inventory_date" value="<?= e(date('Y-m-d')) ?>" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div class="sm:col-span-2">
                    <label for="counted_by" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Counted By</label>
                    <input type="text" id="counted_by" name="counted_by" maxlength="150" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10">
                </div>
                <div class="sm:col-span-2">
                    <label for="remarks" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="2" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-navy-700 focus:ring-2 focus:ring-navy-700/10"></textarea>
                </div>
            </div>
            </div>

            <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-200 bg-white px-6 py-4">
                <button type="button" onclick="closeInventoryAddModal()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-800 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Inventory
                </button>
            </div>
        </form>
    </div>
</div>

<div id="inventoryQuantityModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="inventoryQuantityModalTitle">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h2 id="inventoryQuantityModalTitle" class="text-lg font-bold text-slate-900">Update Stock</h2>
                <p id="inventoryQuantityItemName" class="mt-0.5 text-sm text-slate-500"></p>
            </div>
            <button type="button" onclick="closeInventoryQuantityModal()" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Close dialog">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="../../backend/InventoryManagement/InventoryItemUpdateQuantity.php" class="space-y-5 p-6">
            <input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
            <input type="hidden" name="department" value="<?= e($inventoryDepartment) ?>">
            <input type="hidden" name="inventory_id" id="update_inventory_id" value="">
            <div>
                <label for="update_stock" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Stock (Package Equivalents)</label>
                <div class="mt-1.5 flex items-center gap-2">
                    <input type="number" id="update_stock" name="stock" min="0" step="0.000001" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-blue-700 focus:ring-2 focus:ring-blue-700/10">
                    <span class="min-w-12 text-sm text-slate-500">items</span>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                <button type="button" onclick="closeInventoryQuantityModal()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-800 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Stock
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('inventoryAddModal');
    const quantityModal = document.getElementById('inventoryQuantityModal');
    window.openInventoryAddModal = function () {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.getElementById('item_description')?.focus();
    };
    window.closeInventoryAddModal = function () {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };
    window.openInventoryQuantityModal = function (item) {
        if (!quantityModal || !item) return;
        document.getElementById('update_inventory_id').value = item.inventory_id;
        document.getElementById('inventoryQuantityItemName').textContent = item.item_description;
        document.getElementById('update_stock').value = item.stock ?? '';
        quantityModal.classList.remove('hidden');
        quantityModal.classList.add('flex');
        document.getElementById('update_stock').focus();
    };
    window.closeInventoryQuantityModal = function () {
        if (!quantityModal) return;
        quantityModal.classList.add('hidden');
        quantityModal.classList.remove('flex');
    };
    modal?.addEventListener('click', function (event) {
        if (event.target === modal) closeInventoryAddModal();
    });
    quantityModal?.addEventListener('click', function (event) {
        if (event.target === quantityModal) closeInventoryQuantityModal();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeInventoryAddModal();
        }
        if (event.key === 'Escape' && quantityModal && !quantityModal.classList.contains('hidden')) {
            closeInventoryQuantityModal();
        }
    });
})();
</script>
