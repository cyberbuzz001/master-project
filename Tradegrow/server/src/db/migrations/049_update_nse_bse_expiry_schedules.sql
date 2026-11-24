-- ============================================================
-- Migration 049: Align NSE & BSE Derivatives Expiry Schedules
-- Authoritative Schedules:
-- BSE:
--   - Index Weekly Contracts (SENSEX): Thursday (weekday 4)
--   - Index Monthly & Long-Dated (SENSEX, BANKEX, SENSEX50): Last Thursday of expiry month (weekday 4)
-- NSE:
--   - Index Weekly & Monthly (NIFTY, BANKNIFTY, FINNIFTY, MIDCPNIFTY, NIFTYNXT50): Tuesday (weekday 2)
--   - Stock Derivatives (Monthly Contracts): Last Tuesday of expiry month (weekday 2)
-- ============================================================

-- Update BSE index calendars to Thursday (weekday 4)
UPDATE expiry_calendars 
SET expiry_weekday = 4, updated_at = NOW() 
WHERE index_name IN ('SENSEX', 'BANKEX', 'SENSEX50');

-- Update NSE index calendars to Tuesday (weekday 2)
UPDATE expiry_calendars 
SET expiry_weekday = 2, updated_at = NOW() 
WHERE index_name IN ('NIFTY', 'BANKNIFTY', 'FINNIFTY', 'MIDCPNIFTY', 'NIFTYNXT50');

-- Seed missing BSE / NSE benchmark derivative configurations if not existing
INSERT INTO expiry_calendars (
  id, index_name, exchange, underlying_symbol, trading_symbol_prefix, 
  weekly_expiry_supported, monthly_expiry_supported, expiry_weekday, 
  holiday_adjustment_rule, active
)
VALUES 
  ('cal_sensex50', 'SENSEX50', 'BSE', 'SENSEX50', 'SENSEX50', FALSE, TRUE, 4, 'PREVIOUS_TRADING_DAY', TRUE),
  ('cal_niftynxt50', 'NIFTYNXT50', 'NSE', 'NIFTYNXT50', 'NIFTYNXT50', TRUE, TRUE, 2, 'PREVIOUS_TRADING_DAY', TRUE)
ON CONFLICT (id) DO UPDATE 
SET expiry_weekday = EXCLUDED.expiry_weekday, updated_at = NOW();
