CREATE TABLE storehub_sync_runs (
    sync_date DATE NOT NULL,
    synced_at DATETIME NOT NULL,
    bar_items INT UNSIGNED NOT NULL DEFAULT 0,
    menu_items INT UNSIGNED NOT NULL DEFAULT 0,
    ingredients_deducted INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (sync_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE storehub_inventory_sync_usage (
    sync_date DATE NOT NULL,
    inventory_id INT NOT NULL,
    quantity_used DECIMAL(16,6) NOT NULL DEFAULT 0,
    PRIMARY KEY (sync_date, inventory_id),
    KEY idx_storehub_usage_inventory (inventory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE inventory
    MODIFY COLUMN stock DECIMAL(12,6) NULL DEFAULT NULL;
