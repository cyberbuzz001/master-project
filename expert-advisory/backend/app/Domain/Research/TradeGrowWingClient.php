<?php

namespace App\Domain\Research;

use App\Domain\MarketData\MarketDataSnapshotService;
use App\Models\ResearchRecommendation;
use App\Models\ResearchReport;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class TradeGrowWingClient
{
    public function __construct(
        private readonly ResearchWorkflowService $workflow,
        private readonly MarketDataSnapshotService $snapshots,
    ) {}

    public function wingStatus(): array
    {
        return $this->request('GET', '/wing/status');
    }

    public function signals(int $limit = 30, ?string $date = null): array
    {
        $query = ['limit' => $limit];
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $query['date'] = $date;
        }

        return $this->request('GET', '/signals', $query);
    }

    public function runAutoScan(int $maxStocks = 3): array
    {
        return $this->request('POST', '/auto-scan', ['maxStocks' => $maxStocks], 35);
    }

    public function runMultiAgent(string $symbol, string $horizon = 'INTRADAY', float $capital = 500000, float $maxRiskPct = 1.0): array
    {
        return $this->request('POST', '/multi-agent', [
            'symbol' => strtoupper(trim($symbol)),
            'horizon' => $horizon,
            'capital' => $capital,
            'maxRiskPct' => $maxRiskPct,
        ], 35);
    }

    public function generateReport(string $reportType = 'INTRADAY'): array
    {
        return $this->request('POST', '/reports/generate', [
            'reportType' => $reportType,
            'persist' => true,
        ], 30);
    }

    public function runBacktest(string $symbol, string $horizon = 'INTRADAY'): array
    {
        $cleanSym = strtoupper(trim($symbol));

        return $this->request('POST', '/backtest/validate', [
            'symbol' => $cleanSym,
            'horizon' => $horizon,
            'exchange' => str_contains($cleanSym, 'SENSEX') ? 'BSE' : 'NSE',
            'compareAll' => true,
        ], 35);
    }

    public function optionChain(string $symbol = 'NIFTY', string $strikeRange = '5'): array
    {
        return $this->request('GET', '/option-chain', [
            'symbol' => strtoupper(trim($symbol)),
            'strikeRange' => $strikeRange,
        ], 20);
    }

    public function paperTrades(int $limit = 25): array
    {
        return $this->request('GET', '/paper-trades', ['limit' => $limit]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function stagePaperTrade(array $payload): array
    {
        return $this->request('POST', '/paper-trades', $payload);
    }

    public function closePaperTrade(int $id): array
    {
        return $this->request('POST', "/paper-trades/{$id}/close");
    }

    /**
     * Imports a signal or multi-agent verdict from TradeGrow into Expert Stocks CRM
     * as a SEBI-governed Draft ResearchReport ready for analyst sign-off and broadcast.
     *
     * @param  array<string, mixed>  $signal
     */
    public function promoteToCrmDraft(User $actor, array $signal): ResearchReport
    {
        $symbol = strtoupper(trim((string) ($signal['symbol'] ?? 'NIFTY50')));
        $direction = strtoupper(trim((string) ($signal['direction'] ?? 'BUY')));
        if (! in_array($direction, ['BUY', 'SELL'], true)) {
            $direction = 'BUY';
        }

        $entryTrigger = (float) ($signal['entryTrigger'] ?? $signal['entry_low'] ?? 0);
        $entryLow = (float) ($signal['entryRange'][0] ?? $entryTrigger);
        $entryHigh = (float) ($signal['entryRange'][1] ?? $entryTrigger);
        $stopLoss = (float) ($signal['stopLoss'] ?? 0);
        $target1 = (float) ($signal['target1'] ?? 0);
        $target2 = (float) ($signal['target2'] ?? round($target1 + abs($target1 - $entryHigh), 2));

        $exchange = str_contains($symbol, 'SENSEX') || str_contains($symbol, 'BANKEX') ? 'BSE' : 'NSE';
        $segment = (str_contains($symbol, 'CE') || str_contains($symbol, 'PE'))
            ? ResearchRecommendation::SEGMENT_INDEX_OPTIONS
            : ResearchRecommendation::SEGMENT_CASH;
        $snapshot = $this->snapshots->snapshotQuote($symbol, $exchange);

        $title = (string) ($signal['title'] ?? "{$direction} {$symbol} (TradeGrow AI Wing)");
        $summary = (string) ($signal['summary'] ?? "Quantitative setup imported from TradeGrow Trading & Research Wing for {$symbol}.");

        $risk = abs($entryHigh - $stopLoss);
        $reward = abs($target1 - $entryHigh);
        $rr = $risk > 0 ? round($reward / $risk, 2) : null;
        $resolvedLow = $entryLow > 0 ? $entryLow : $entryTrigger;
        $resolvedHigh = $entryHigh > 0 ? $entryHigh : $resolvedLow;
        $invalidation = (string) ($signal['exitCondition'] ?? "Strict stop loss at ₹{$stopLoss}");

        return $this->workflow->createReport($actor, [
            'title' => $title,
            'report_type' => ResearchReport::TYPE_TECHNICAL,
            'category' => ResearchReport::CATEGORY_RECOMMENDATION,
            'summary' => $summary,
            'body' => trim($summary."\n\nPattern / Thesis: ".($signal['pattern'] ?? 'Quantitative Multi-Agent & Derivatives Flow')."\nEntry Condition: ".($signal['entryCondition'] ?? 'On trigger confirmation')."\nInvalidation: {$invalidation}"),
            'eligible_service_ids' => Service::query()->pluck('id')->all(),
            'eligible_trial_types' => ['equity', 'index_options', 'commodity', 'combo'],
            'data_snapshot_id' => $snapshot->id,
            'valid_until' => now()->addHours(12),
            'recommendations' => [[
                'instrument' => $symbol,
                'exchange' => $exchange,
                'segment' => $segment,
                'direction' => $direction,
                'entry_low' => $resolvedLow,
                'entry_high' => $resolvedHigh,
                'stop_loss' => $stopLoss,
                'target' => $target1,
                'targets' => $target2 > 0 ? [$target1, $target2] : [$target1],
                'time_horizon' => 'Intraday / Wing Setup',
                'risk_classification' => ResearchRecommendation::RISK_MODERATE,
                'risk_reward' => $rr,
                'invalidation_condition' => $invalidation,
            ]],
        ]);
    }

    /**
     * Stages an automated Morning / Intraday / Closing / Weekly report as a CRM Draft ResearchReport.
     *
     * @param  array<string, mixed>  $report
     */
    public function promoteBrandedReportToCrmDraft(User $actor, array $report): ResearchReport
    {
        $observations = is_array($report['keyObservations'] ?? null) ? $report['keyObservations'] : [];
        $disclosures = is_array($report['disclosures'] ?? null) ? $report['disclosures'] : [];
        $body = implode("\n• ", array_merge(['KEY MARKET OBSERVATIONS:'], $observations));
        if ($disclosures !== []) {
            $body .= "\n\nREGULATORY DISCLOSURES:\n".implode("\n", $disclosures);
        }

        $snapshot = $this->snapshots->snapshotQuote('NIFTY50', 'NSE');

        return $this->workflow->createReport($actor, [
            'title' => (string) ($report['title'] ?? 'Expert Stocks Automated Research Report'),
            'report_type' => ResearchReport::TYPE_MACRO,
            'category' => ResearchReport::CATEGORY_RESEARCH_REPORT,
            'summary' => $observations[0] ?? 'Institutional market briefing staged from Trading & Research Wing.',
            'body' => $body,
            'eligible_service_ids' => Service::query()->pluck('id')->all(),
            'eligible_trial_types' => ['equity', 'index_options', 'commodity', 'combo'],
            'data_snapshot_id' => $snapshot->id,
            'valid_until' => now()->addHours(24),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $payload = [], int $timeoutSec = 15): array
    {
        $baseUrl = rtrim((string) config('services.tradegrow_wing.base_url', 'http://127.0.0.1:5001/internal/research'), '/');
        $token = (string) config('services.tradegrow_wing.token');

        $client = Http::timeout($timeoutSec)
            ->acceptJson()
            ->withToken($token);

        $response = $method === 'POST'
            ? $client->post($baseUrl.$path, $payload)
            : $client->get($baseUrl.$path, $payload);

        if (! $response->successful()) {
            $body = $response->json();
            $msg = is_array($body) ? ($body['error'] ?? $body['message'] ?? $response->body()) : $response->body();
            throw new RuntimeException("TradeGrow Wing error ({$response->status()}): {$msg}");
        }

        return $response->json() ?: [];
    }
}
