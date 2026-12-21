(function () {
  const modal = document.getElementById("inventoryModal");
  const form = document.getElementById("inventoryForm");
  const deleteModal = document.getElementById("inventoryDeleteModal");

  window.openInventoryModal = function (action, item) {
    if (!modal || !form) return;

    form.reset();
    document.getElementById("inventory_action").value = action === "update" ? "update" : "create";
    document.getElementById("inventory_id").value = "";
    document.getElementById("inventoryModalTitle").textContent =
      action === "update" ? "Edit Inventory Item" : "Add Inventory Item";
    document.getElementById("inventorySubmitBtn").textContent =
      action === "update" ? "Update Item" : "Save Item";

    if (action === "update" && item) {
      document.getElementById("inventory_id").value = item.inventory_id ?? "";
      document.getElementById("item_description").value = item.item_description ?? "";
      document.getElementById("sku").value = item.sku ?? "";
      document.getElementById("department").value = item.department ?? "";
      document.getElementById("quantity").value = item.quantity ?? 0;
      document.getElementById("unit").value = item.unit ?? "pcs";
      document.getElementById("beginning").value = item.beginning ?? 0;
      document.getElementById("purchases").value = item.purchases ?? 0;
      document.getElementById("sold_used").value = item.sold_used ?? 0;
      document.getElementById("ending").value = item.ending ?? "";
      document.getElementById("min_stock").value = item.min_stock ?? 5;
      document.getElementById("max_stock").value = item.max_stock ?? 50;
      document.getElementById("cost_per_unit").value = item.cost_per_unit ?? 0;
      document.getElementById("supplier").value = item.supplier ?? "";
      document.getElementById("inventory_date").value = item.inventory_date ?? "";
      document.getElementById("last_restocked").value = item.last_restocked ?? "";
      document.getElementById("counted_by").value = item.counted_by ?? "";
      document.getElementById("type").value = item.type ?? "Inventory";
      document.getElementById("remarks").value = item.remarks ?? "";
    } else {
      document.getElementById("inventory_date").value = new Date().toISOString().slice(0, 10);
    }

    modal.classList.remove("hidden");
    modal.classList.add("flex");
    document.getElementById("item_description")?.focus();
  };

  window.closeInventoryModal = function () {
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  };

  window.openInventoryDeleteModal = function (item) {
    if (!deleteModal || !item) return;
    document.getElementById("delete_inventory_id").value = item.inventory_id ?? "";
    document.getElementById("deleteInventoryName").textContent =
      item.item_description ? '"' + item.item_description + '"' : "this item";
    deleteModal.classList.remove("hidden");
    deleteModal.classList.add("flex");
  };

  window.closeInventoryDeleteModal = function () {
    if (!deleteModal) return;
    deleteModal.classList.add("hidden");
    deleteModal.classList.remove("flex");
  };

  modal?.addEventListener("click", (event) => {
    if (event.target === modal) closeInventoryModal();
  });
  deleteModal?.addEventListener("click", (event) => {
    if (event.target === deleteModal) closeInventoryDeleteModal();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    if (modal && !modal.classList.contains("hidden")) closeInventoryModal();
    if (deleteModal && !deleteModal.classList.contains("hidden")) closeInventoryDeleteModal();
  });
})();
