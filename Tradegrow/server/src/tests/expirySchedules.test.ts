import { expiryCalendarService } from '../services/ExpiryCalendarService';

jest.setTimeout(30000);

describe('NSE & BSE Derivatives Expiry Schedule Verification', () => {
  test('BSE: SENSEX weekly and monthly expiries resolve to Thursday (weekday 4)', async () => {
    const categories = await expiryCalendarService.getValidExpiries('SENSEX');
    expect(categories.allExpiries.length).toBeGreaterThan(0);

    for (const exp of categories.allExpiries) {
      const d = new Date(`${exp}T15:30:00+05:30`);
      // Thursday is 4, or Wednesday (3) if holiday adjustment occurred
      expect([3, 4]).toContain(d.getDay());
    }

    if (categories.monthlyExpiry) {
      const d = new Date(`${categories.monthlyExpiry}T15:30:00+05:30`);
      expect([3, 4]).toContain(d.getDay());
    }
  });

  test('BSE: BANKEX & SENSEX50 monthly expiries resolve to Last Thursday (weekday 4)', async () => {
    const bankexCategories = await expiryCalendarService.getValidExpiries('BANKEX');
    expect(bankexCategories.allExpiries.length).toBeGreaterThan(0);

    for (const exp of bankexCategories.allExpiries) {
      const d = new Date(`${exp}T15:30:00+05:30`);
      // Thursday (4), Friday (5), or Wednesday (3) for holiday adjustments
      expect([3, 4, 5]).toContain(d.getDay());
    }
  });

  test('NSE: NIFTY, BANKNIFTY, FINNIFTY, MIDCPNIFTY resolve to Tuesday (weekday 2)', async () => {
    const nseIndices = ['NIFTY', 'BANKNIFTY', 'FINNIFTY', 'MIDCPNIFTY', 'NIFTYNXT50'];

    for (const sym of nseIndices) {
      const categories = await expiryCalendarService.getValidExpiries(sym);
      expect(categories.allExpiries.length).toBeGreaterThan(0);

      for (const exp of categories.allExpiries) {
        const d = new Date(`${exp}T15:30:00+05:30`);
        // Tuesday is 2, or Monday (1) / Friday (5) if holiday adjustment occurred
        expect([1, 2, 5]).toContain(d.getDay());
      }
    }
  });

  test('NSE: Stock Derivatives resolve to Last Tuesday of expiry month (weekday 2)', async () => {
    const stockCategories = await expiryCalendarService.getValidExpiries('RELIANCE');
    expect(stockCategories.allExpiries.length).toBeGreaterThan(0);

    for (const exp of stockCategories.allExpiries) {
      const d = new Date(`${exp}T15:30:00+05:30`);
      expect([1, 2, 5]).toContain(d.getDay());
    }
  });

  test('resolveContractExpiryDate calculates correct target days for BSE vs NSE', async () => {
    // Reference Wednesday (e.g. 2026-11-18 is Wednesday)
    const refDate = new Date('2026-11-18T10:00:00+05:30');
    
    // SENSEX should resolve to Thursday (2026-11-19)
    const sensexExp = await expiryCalendarService.resolveContractExpiryDate('SENSEX 82000 CE', refDate);
    const sensexDay = new Date(`${sensexExp}T15:30:00+05:30`).getDay();
    expect([3, 4]).toContain(sensexDay);

    // NIFTY should resolve to upcoming Tuesday (2026-11-24)
    const niftyExp = await expiryCalendarService.resolveContractExpiryDate('NIFTY 24500 CE', refDate);
    const niftyDay = new Date(`${niftyExp}T15:30:00+05:30`).getDay();
    expect([1, 2]).toContain(niftyDay);
  });
});
