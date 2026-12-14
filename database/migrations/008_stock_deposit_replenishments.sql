-- Associate an incoming replenishment with its original stock record.
ALTER TABLE stock ADD COLUMN IF NOT EXISTS parent_stock_id INT NULL,
    ADD INDEX IF NOT EXISTS idx_stock_parent (parent_stock_id);
