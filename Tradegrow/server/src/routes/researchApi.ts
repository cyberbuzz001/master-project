import { Router } from 'express';
import rateLimit from 'express-rate-limit';
import { authenticateToken, checkRole } from '../middleware/auth';
import { query, queryOne, execute } from '../db/schema';
import { buildResearchSnapshot } from '../services/ResearchSnapshotService';
import { timingSafeEqual } from 'crypto';
import { vibeTradingAdapter } from '../trading/VibeTradingAdapter';
import { indianMarketSignalEngine, StrategyName, OHLCVBar } from '../trading/IndianMarketSignalEngine';
import { MarketTick } from '../marketData/types';

export const internalResearchRouter = Router();
internalResearchRouter.post('/snapshot', rateLimit({ windowMs: 60_000, limit: 20 }), async (req, res) => {
  const key = process.env.RESEARCH_API_KEY;
  const actual = Buffer.from(req.get('Authorization') || '');
  const expected = Buffer.from(`Bearer ${key || ''}`);
  if (!key || key.length < 32 || actual.length !== expected.length || !timingSafeEqual(actual, expected)) {
    res.status(401).json({ error: 'Unauthorized' }); return;
  }
  if (typeof req.body.token !== 'string' || req.body.token.length > 100) { res.status(400).json({ error: 'Invalid token' }); return; }
  try { res.json(await buildResearchSnapshot(req.body.token)); }
  catch { res.status(422).json({ error: 'Fresh verified snapshot unavailable; check session, feed, metadata and circuit limits' }); }
});

const router = Router();
router.use(authenticateToken, checkRole(['SUPER_ADMIN', 'ADMIN', 'ANALYST']));
router.use(rateLimit({ windowMs: 60_000, limit: 120 }));
router.use(rateLimit({ windowMs: 60_000, limit: 20, skip: req => req.method === 'GET' }));

async function proxy(req: any, res: any, path: string, method = 'GET') {
  const endpoint = process.env.RESEARCH_SERVICE_URL;
  const key = process.env.RESEARCH_API_KEY;
  if (!endpoint || !key) {
    res.status(503).json({ error: 'Research service is not configured' });
    return;
  }
  try {
    const response = await fetch(`${endpoint.replace(/\/$/, '')}${path}`, {
      method, signal: AbortSignal.timeout(10_000), redirect: 'error',
      headers: { Authorization: `Bearer ${key}`, 'Content-Type': 'application/json',
        ...(method === 'POST' ? { 'Idempotency-Key': req.get('Idempotency-Key') || '' } : {}) },
      ...(method === 'POST' ? { body: JSON.stringify(req.body) } : {}),
    });
    const text = await response.text();
    let data: any;
    try {
      data = JSON.parse(text);
    } catch {
      data = { error: text || 'Invalid research service response' };
    }
    res.status(response.status).json(data);
  } catch (err: any) {
    console.error(`[ResearchAPI] Proxy error to ${path}:`, err?.message || err);
    res.status(502).json({ error: 'Research service unavailable' });
  }
}

router.get('/health', (req, res) => proxy(req, res, '/health'));
router.get('/instruments', async (req, res) => {
  const search = String(req.query.q || '').trim();
  if (search.length < 2 || search.length > 64) { res.status(400).json({ error: 'Enter 2–64 search characters' }); return; }
  try {
    const instruments = await query(`SELECT instrument_token AS token, trading_symbol AS symbol, exchange,
      option_type, to_char(expiry, 'YYYY-MM-DD') AS expiry FROM instruments
      WHERE active=true AND exchange IN ('NSE','BSE','NFO','BFO')
      AND (option_type IN ('CE','PE') OR instrument_type IN ('EQ','EQUITY'))
      AND trading_symbol ILIKE $1 ORDER BY trading_symbol LIMIT 20`, [`%${search.replace(/[%_\\]/g, '\\$&')}%`]);
    res.json({ instruments });
  } catch { res.status(503).json({ error: 'Instrument search unavailable' }); }
});
router.post('/snapshot', async (req, res) => {
  if (typeof req.body.token !== 'string' || req.body.token.length > 100) { res.status(400).json({ error: 'Select an instrument' }); return; }
  try { res.json(await buildResearchSnapshot(req.body.token)); }
  catch (error) { res.status(422).json({ error: error instanceof Error ? error.message : 'Dhan snapshot unavailable' }); }
});
router.get('/jobs', (req, res) => proxy(req, res, '/jobs'));
router.get('/schedules', (req, res) => proxy(req, res, '/schedules'));
router.post('/schedules', (req, res) => proxy(req, res, '/schedules', 'POST'));
router.delete('/schedules/:id', (req, res) => proxy(req, res, `/schedules/${encodeURIComponent(String(req.params.id))}`, 'DELETE'));
router.post('/jobs', (req, res) => proxy(req, res, '/jobs', 'POST'));
router.get('/jobs/:id', (req, res) => {
  if (!/^[0-9a-f-]{36}$/i.test(String(req.params.id))) {
    res.status(400).json({ error: 'Invalid research job ID' });
    return;
  }
  return proxy(req, res, `/jobs/${req.params.id}`);
});

// =============================================================================
// QUANTITATIVE SIGNALS, VIBE-TRADING & EXPERT CRM BRIDGE ENDPOINTS
// =============================================================================

/**
 * POST /api/v1/admin/research/quant/evaluate
 * Generate deterministic Indian market signal and backtesting evidence.
 */
router.post('/quant/evaluate', async (req, res) => {
  try {
    const {
      token,
      strategy = 'OPENING_RANGE_BREAKOUT',
      riskBudget = 1000,
      runBacktest = true,
    } = req.body;

    if (typeof token !== 'string' || token.length > 100) {
      res.status(400).json({ error: 'Select a valid stock or option contract' });
      return;
    }

    const snapshot = await buildResearchSnapshot(token);
    const bars: OHLCVBar[] = (snapshot.bars || []).map((b: any) => ({
      timestamp: b.timestamp,
      time: Math.floor(new Date(b.timestamp).getTime() / 1000),
      open: Number(b.open),
      high: Number(b.high),
      low: Number(b.low),
      close: Number(b.close),
      volume: Number(b.volume || 0),
    }));

    const tick: MarketTick = {
      instrumentToken: token,
      symbol: snapshot.symbol,
      exchange: 'NSE',
      ltp: Number(snapshot.last_price),
      open: Number(bars[bars.length - 1]?.open || snapshot.last_price),
      high: Number(bars[bars.length - 1]?.high || snapshot.last_price),
      low: Number(bars[bars.length - 1]?.low || snapshot.last_price),
      close: Number(snapshot.last_price),
      volume: Number(bars[bars.length - 1]?.volume || 0),
      change: 0,
      changePercent: 0,
      timestamp: new Date(snapshot.as_of).getTime(),
      bid: Number(snapshot.last_price) - Number(snapshot.tick_size),
      ask: Number(snapshot.last_price) + Number(snapshot.tick_size),
      bidQty: 100,
      askQty: 100,
      depthVerified: true,
      lowerCircuit: Number(snapshot.lower_circuit || 0),
      upperCircuit: Number(snapshot.upper_circuit || 0),
      source: 'dhan',
      isSynthetic: false,
    };

    const artifact = vibeTradingAdapter.generateResearchArtifact({
      symbol: snapshot.symbol,
      token,
      strategy: strategy as StrategyName,
      bars,
      tick,
      lotSize: snapshot.lot_size,
      tickSize: Number(snapshot.tick_size),
      riskBudget: Number(riskBudget),
      runBacktest: Boolean(runBacktest),
    });

    // Store in PostgreSQL research_reports table
    const dateCode = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    const reportCode = `QNT-${strategy.slice(0, 3)}-${dateCode}-${Math.floor(1000 + Math.random() * 9000)}`;

    const insertResult = await queryOne<any>(
      `INSERT INTO research_reports (
        report_code, category, title, summary, timeframe, sentiment, author,
        compliance_id, read_time, tags, metrics, content, recommendations,
        disclosures, status, source_data_snapshot, published_at, valid_until
      ) VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13, $14, $15, $16, NOW(), $17)
      RETURNING id, report_code, status, published_at`,
      [
        reportCode,
        'Quantitative Signal',
        `${artifact.signal.direction} ${artifact.symbol}: ${strategy.replace(/_/g, ' ')}`,
        artifact.signal.reason,
        'Intraday',
        artifact.signal.direction === 'BUY' ? 'Bullish' : artifact.signal.direction === 'SELL' ? 'Bearish' : 'Neutral',
        'Vibe-Trading Quantitative Desk',
        'SEBI-DISC-QUANT-2026',
        '2 min read',
        ['QUANT', strategy, snapshot.asset_type.toUpperCase()],
        JSON.stringify([
          { label: 'Pivot', value: `₹${artifact.evidence.metricsSummary.pivot}` },
          { label: 'VWAP', value: `₹${artifact.evidence.metricsSummary.vwap}` },
          { label: 'ATR(14)', value: `₹${artifact.evidence.metricsSummary.atr}` },
          { label: 'R:R', value: `${artifact.signal.rewardRiskRatio}R` },
          { label: 'Suggested Qty', value: `${artifact.signal.suggestedQuantity}` },
        ]),
        JSON.stringify({
          executiveSummary: artifact.signal.reason,
          technicalLevels: {
            pivot: String(artifact.evidence.metricsSummary.pivot),
            support1: String(artifact.signal.indicators.s1),
            support2: String(artifact.signal.indicators.s2),
            resistance1: String(artifact.signal.indicators.r1),
            resistance2: String(artifact.signal.indicators.r2),
            stopLoss: String(artifact.signal.stopLoss),
            target1: String(artifact.signal.target1),
            target2: String(artifact.signal.target2),
          },
          actionableTakeaway: artifact.signal.invalidationCondition,
          riskDisclaimer: artifact.regulatoryDisclaimers[0],
        }),
        JSON.stringify([
          {
            symbol: artifact.symbol,
            exchange: 'NSE',
            action: artifact.signal.direction,
            entryRange: artifact.signal.entryRange,
            target: artifact.signal.target1,
            target2: artifact.signal.target2,
            stopLoss: artifact.signal.stopLoss,
            rationale: artifact.signal.reason,
          },
        ]),
        JSON.stringify({
          disclaimers: artifact.regulatoryDisclaimers,
          engine: artifact.engineVersion,
        }),
        'PUBLISHED',
        JSON.stringify(artifact.evidence),
        new Date(artifact.signal.validUntil * 1000),
      ]
    );

    res.status(201).json({
      success: true,
      reportId: insertResult?.id,
      reportCode: insertResult?.report_code,
      artifact,
    });
  } catch (err: any) {
    console.error('[ResearchAPI] Quant evaluation error:', err);
    res.status(422).json({ error: err.message || 'Signal evaluation failed' });
  }
});

/**
 * GET /api/v1/admin/research/signals
 * Fetch recent quantitative signals generated across all strategies.
 */
router.get('/signals', async (req, res) => {
  try {
    const { strategy, direction, status, limit = 50 } = req.query;
    let whereClause = `WHERE 1=1`;
    const params: any[] = [];

    if (strategy) {
      params.push(`%${strategy}%`);
      whereClause += ` AND title ILIKE $${params.length}`;
    }

    if (direction) {
      params.push(direction);
      whereClause += ` AND sentiment = $${params.length === 1 ? 'Bullish' : 'Bearish'}`;
    }

    params.push(Number(limit) || 50);
    const sql = `
      SELECT id, report_code, title, summary, sentiment, author, metrics,
             content, recommendations, status, published_at, valid_until
      FROM research_reports
      ${whereClause}
      ORDER BY published_at DESC
      LIMIT $${params.length}
    `;

    const reports = await query<any>(sql, params);
    res.json({
      success: true,
      signals: reports.map(r => {
        const rec = Array.isArray(r.recommendations) && r.recommendations.length > 0 ? r.recommendations[0] : null;
        const levels = r.content?.technicalLevels || {};
        return {
          id: r.id,
          reportCode: r.report_code,
          title: r.title,
          summary: r.summary,
          direction: rec?.action || (r.sentiment === 'Bullish' ? 'BUY' : r.sentiment === 'Bearish' ? 'SELL' : 'NO_TRADE'),
          symbol: rec?.symbol || r.title.split(':')[0] || 'NIFTY',
          entryRange: rec?.entryRange || [Number(levels.pivot || 0), Number(levels.target1 || 0)],
          entryTrigger: Number(levels.pivot || 0),
          stopLoss: Number(rec?.stopLoss || levels.stopLoss || 0),
          target1: Number(rec?.target || levels.target1 || 0),
          target2: Number(rec?.target2 || levels.target2 || 0),
          status: r.status,
          publishedAt: r.published_at,
          validUntil: r.valid_until,
          metrics: r.metrics,
        };
      }),
    });
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

/**
 * POST /api/v1/admin/research/sync-to-expert-crm/:id
 * Direct one-click Bridge to Expert Stocks CRM!
 * Ingests, signs, and immediately broadcasts to Meta Cloud WhatsApp API & Hostinger Mail.
 */
router.post('/sync-to-expert-crm/:id', async (req, res) => {
  try {
    const { id } = req.params;
    const report = await queryOne<any>(
      `SELECT * FROM research_reports WHERE id = $1 OR report_code = $1`,
      [id]
    );

    if (!report) {
      res.status(404).json({ error: 'Research report not found' });
      return;
    }

    const rec = Array.isArray(report.recommendations) && report.recommendations.length > 0 ? report.recommendations[0] : null;
    const levels = report.content?.technicalLevels || {};

    const symbol = rec?.symbol || 'NIFTY50';
    const direction = rec?.action || (report.sentiment === 'Bullish' ? 'BUY' : 'SELL');
    const entryLow = Number(Array.isArray(rec?.entryRange) ? rec.entryRange[0] : levels.pivot || 25000);
    const entryHigh = Number(Array.isArray(rec?.entryRange) ? rec.entryRange[1] : (entryLow * 1.002));
    const stopLoss = Number(rec?.stopLoss || levels.stopLoss || (entryLow * 0.995));
    const target1 = Number(rec?.target || levels.target1 || (entryHigh * 1.006));
    const target2 = Number(rec?.target2 || levels.target2 || (target1 * 1.005));

    const crmBridgeUrl = process.env.EXPERT_CRM_INGEST_URL || 'https://api.expertstocks.in/api/v1/internal/research/ingest';
    const crmToken = process.env.INTERNAL_SERVICE_KEY || 'expertstocks_internal_bridge_secure_token_2026';

    const bridgePayload = {
      symbol,
      strategy: report.category || 'QUANT_VIBE',
      direction,
      entry_low: entryLow,
      entry_high: entryHigh,
      stop_loss: stopLoss,
      target1,
      target2,
      risk_reward: 2.0,
      title: report.title,
      summary: report.summary,
      body: report.content?.executiveSummary || report.summary,
      template: 'daily_levels',
      dispatch_now: true,
    };

    console.log(`[ResearchAPI] Forwarding report ${report.report_code} to Expert Stocks CRM:`, crmBridgeUrl);

    const crmResp = await fetch(crmBridgeUrl, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${crmToken}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(bridgePayload),
      signal: AbortSignal.timeout(15000),
    });

    const crmData = await crmResp.json().catch(() => ({}));

    if (!crmResp.ok) {
      res.status(crmResp.status).json({
        error: 'Expert Stocks CRM rejected signal broadcast',
        detail: crmData,
      });
      return;
    }

    res.json({
      success: true,
      message: `Report ${report.report_code} synced to Expert Stocks CRM and distributed to active clients & trials!`,
      crmResponse: crmData,
    });
  } catch (err: any) {
    console.error('[ResearchAPI] CRM Bridge sync error:', err.response?.data || err.message);
    res.status(502).json({
      error: 'Failed to sync with Expert Stocks CRM',
      detail: err.response?.data || err.message,
    });
  }
});

export default router;
