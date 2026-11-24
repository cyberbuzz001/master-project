import { runDailyLedgerReconciliation } from '../utils/cronJobs';
import { query } from '../db/schema';
import { VirtualWalletLedger } from '../trading/VirtualWalletLedger';
import { createAdminNotification } from '../utils/adminNotifications';

jest.mock('../db/schema', () => ({
  query: jest.fn(),
  queryOne: jest.fn(),
  execute: jest.fn()
}));

jest.mock('../trading/VirtualWalletLedger', () => ({
  VirtualWalletLedger: {
    recomputeUsedMarginForUser: jest.fn()
  }
}));

jest.mock('../utils/adminNotifications', () => ({
  createAdminNotification: jest.fn().mockResolvedValue(undefined)
}));

jest.mock('../utils/telegramAlert', () => ({
  sendTelegramAlert: jest.fn().mockResolvedValue(true)
}));

describe('EOD Daily Ledger & Margin Invariance Audit', () => {
  beforeEach(() => {
    jest.clearAllMocks();
  });

  test('reports clean when cash_balance matches ledger and margin matches recompute', async () => {
    (query as jest.Mock).mockResolvedValueOnce([
      {
        user_id: 'user_1',
        cash_balance: '50000.00',
        used_margin: '12000.00',
        username: 'trader_one',
        email: 'one@example.com',
        ledger_balance: '50000.00',
        latest_ledger_id: 'led_1',
        latest_ledger_at: new Date()
      }
    ]);

    (VirtualWalletLedger.recomputeUsedMarginForUser as jest.Mock).mockResolvedValueOnce(12000.00);

    const result = await runDailyLedgerReconciliation();

    expect(result.totalChecked).toBe(1);
    expect(result.cleanCount).toBe(1);
    expect(result.driftCount).toBe(0);
    expect(result.drifts.length).toBe(0);
    expect(createAdminNotification).not.toHaveBeenCalled();
  });

  test('detects cash balance drift and emits LEDGER_INVARIANCE_DRIFT notification', async () => {
    (query as jest.Mock).mockResolvedValueOnce([
      {
        user_id: 'user_corrupt',
        cash_balance: '100000.00',
        used_margin: '0.00',
        username: 'tampered_user',
        email: 'tampered@example.com',
        ledger_balance: '85000.00', // ₹15,000 drift!
        latest_ledger_id: 'led_corrupt',
        latest_ledger_at: new Date()
      }
    ]);

    (VirtualWalletLedger.recomputeUsedMarginForUser as jest.Mock).mockResolvedValueOnce(0.00);

    const result = await runDailyLedgerReconciliation();

    expect(result.totalChecked).toBe(1);
    expect(result.cleanCount).toBe(0);
    expect(result.driftCount).toBe(1);
    expect(result.drifts[0].isCashDrift).toBe(true);
    expect(result.drifts[0].cashDiff).toBe(15000);

    expect(createAdminNotification).toHaveBeenCalledTimes(1);
    expect(createAdminNotification).toHaveBeenCalledWith(
      'LEDGER_INVARIANCE_DRIFT',
      'user_corrupt',
      expect.objectContaining({
        username: 'tampered_user',
        cashBalance: 100000,
        ledgerBalance: 85000,
        cashDiff: 15000
      })
    );
  });

  test('detects used margin drift and alerts when reservations are leaked', async () => {
    (query as jest.Mock).mockResolvedValueOnce([
      {
        user_id: 'user_margin_leak',
        cash_balance: '25000.00',
        used_margin: '10000.00', // Stale reservation leaked in wallet
        username: 'leaked_margin_user',
        email: 'leak@example.com',
        ledger_balance: '25000.00',
        latest_ledger_id: 'led_ok',
        latest_ledger_at: new Date()
      }
    ]);

    // Live calculation shows no open positions and no pending orders => 0 margin
    (VirtualWalletLedger.recomputeUsedMarginForUser as jest.Mock).mockResolvedValueOnce(0.00);

    const result = await runDailyLedgerReconciliation();

    expect(result.totalChecked).toBe(1);
    expect(result.cleanCount).toBe(0);
    expect(result.driftCount).toBe(1);
    expect(result.drifts[0].isMarginDrift).toBe(true);
    expect(result.drifts[0].marginDiff).toBe(10000);

    expect(createAdminNotification).toHaveBeenCalledWith(
      'LEDGER_INVARIANCE_DRIFT',
      'user_margin_leak',
      expect.objectContaining({
        usedMargin: 10000,
        recomputedMargin: 0,
        marginDiff: 10000
      })
    );
  });
});
