-- Migration 050: High-Performance Composite Indexes for High-Concurrency Production

-- 1. Composite indexes for user order history & active order pipeline
CREATE INDEX IF NOT EXISTS idx_orders_user_created_desc ON orders (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_orders_user_status_created ON orders (user_id, status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_orders_user_symbol_status ON orders (user_id, symbol, status);

-- 2. Partial index for fast pending/executing order scans in ExecutionEngine
CREATE INDEX IF NOT EXISTS idx_orders_active_pipeline ON orders (status, created_at ASC)
  WHERE status IN ('ACCEPTED', 'PENDING', 'EXECUTING', 'PARTIALLY_FILLED');

-- 3. Composite index for user ledger statements & transaction history
CREATE INDEX IF NOT EXISTS idx_wallet_ledger_user_created_desc ON wallet_ledger (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_wallet_ledger_ref_lookup ON wallet_ledger (reference_id);

-- 4. Composite index for fast open position scans per user
CREATE INDEX IF NOT EXISTS idx_positions_user_open_qty ON positions (user_id, symbol, product_type)
  WHERE net_qty != 0;

-- 5. Fast audit log queries by actor and timestamp
CREATE INDEX IF NOT EXISTS idx_audit_logs_actor_timestamp ON audit_logs (actor_id, timestamp DESC);
