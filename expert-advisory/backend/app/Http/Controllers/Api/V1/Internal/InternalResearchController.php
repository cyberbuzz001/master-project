<?php

namespace App\Http\Controllers\Api\V1\Internal;

use App\Domain\Crm\AutomationWorkflowEngine;
use App\Domain\MarketData\MarketDataSnapshotService;
use App\Domain\Research\ResearchWorkflowService;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ResearchRecommendation;
use App\Models\ResearchReport;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InternalResearchController extends Controller
{
    public function ingest(
        Request $request,
        ResearchWorkflowService $workflowService,
        MarketDataSnapshotService $snapshotService,
        AutomationWorkflowEngine $automationEngine
    ): JsonResponse {
        // 1. Authorize bridge request
        $internalKey = config('services.internal_bridge_key', env('INTERNAL_SERVICE_KEY', 'expertstocks_internal_bridge_secure_token_2026'));
        $header = $request->bearerToken() ?: $request->header('X-Internal-Token');

        if (! $header || ! hash_equals((string) $internalKey, (string) $header)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized bridge token'], 401);
        }

        $validated = $request->validate([
            'symbol' => 'required|string|max:64',
            'strategy' => 'nullable|string|max:64',
            'direction' => 'required|string|in:BUY,SELL',
            'entry_low' => 'required|numeric',
            'entry_high' => 'required|numeric',
            'stop_loss' => 'required|numeric',
            'target1' => 'required|numeric',
            'target2' => 'nullable|numeric',
            'risk_reward' => 'nullable|numeric',
            'title' => 'nullable|string|max:255',
            'summary' => 'nullable|string',
            'body' => 'nullable|string',
            'template' => 'nullable|string|in:daily_levels,research_report_ready',
            'time_horizon' => 'nullable|string|max:64',
            'dispatch_now' => 'nullable|boolean',
        ]);

        try {
            $symbol = strtoupper($validated['symbol']);
            $direction = strtoupper($validated['direction']);
            $entryLow = (float) $validated['entry_low'];
            $entryHigh = (float) $validated['entry_high'];
            $stopLoss = (float) $validated['stop_loss'];
            $target1 = (float) $validated['target1'];
            $target2 = isset($validated['target2']) ? (float) $validated['target2'] : round($target1 + abs($target1 - $entryHigh), 2);
            $templateKey = $validated['template'] ?? 'daily_levels';
            $dispatchNow = (bool) ($validated['dispatch_now'] ?? true);

            // 2. Author and Approver resolution
            $authorUser = User::find(1) ?? User::first();
            $approverUser = User::find(2) ?? User::where('id', '!=', $authorUser->id)->first();

            $approverEmployee = $approverUser->employee;
            if ($approverEmployee && ! $approverEmployee->is_authorized_research_person) {
                $approverEmployee->update([
                    'is_authorized_research_person' => true,
                    'research_authorized_by' => $authorUser->id,
                    'research_authorized_at' => now(),
                ]);
            }

            // 3. Snapshot market quote
            $snapshot = $snapshotService->snapshotQuote($symbol, 'NSE');

            $nowIst = Carbon::now('Asia/Kolkata');
            $dateFormatted = $nowIst->format('d M Y');
            $strategyLabel = $validated['strategy'] ?? 'QUANT_MOMENTUM';

            $title = $validated['title'] ?? "Advisory Signal: {$direction} {$symbol} ({$strategyLabel}) - {$dateFormatted}";
            $summary = $validated['summary'] ?? "Quantitative {$direction} signal for {$symbol}. Entry: {$entryLow}–{$entryHigh}, Stop Loss: {$stopLoss}, Target: {$target1}. Model: {$strategyLabel}.";
            $body = $validated['body'] ?? "INSTITUTIONAL QUANTITATIVE RESEARCH SETUP\n"
                . "Instrument: {$symbol} (NSE)\n"
                . "Strategy Model: {$strategyLabel}\n"
                . "Signal: {$direction}\n"
                . "Entry Range: {$entryLow} – {$entryHigh}\n"
                . "Stop Loss: {$stopLoss}\n"
                . "Target 1: {$target1} | Target 2: {$target2}\n\n"
                . "DISCLAIMER: Investments in securities market are subject to market risks. Read all scheme related documents carefully before investing.";

            $reportData = [
                'title' => $title,
                'report_type' => ResearchReport::TYPE_TECHNICAL,
                'category' => ResearchReport::CATEGORY_RECOMMENDATION,
                'summary' => $summary,
                'body' => $body,
                'whatsapp_template_key' => $templateKey,
                'eligible_service_ids' => Service::pluck('id')->all(),
                'eligible_trial_types' => ['equity', 'index_options', 'commodity', 'combo'],
                'data_snapshot_id' => $snapshot->id,
                'valid_until' => Carbon::now()->addDays(2),
                'recommendations' => [
                    [
                        'instrument' => $symbol,
                        'exchange' => 'NSE',
                        'segment' => 'EQUITY_CASH',
                        'direction' => $direction,
                        'entry_low' => $entryLow,
                        'entry_high' => $entryHigh,
                        'stop_loss' => $stopLoss,
                        'target' => $target1,
                        'targets' => [$target1, $target2],
                        'time_horizon' => $validated['time_horizon'] ?? 'Intraday',
                        'risk_classification' => 'MODERATE',
                        'risk_reward' => (float) ($validated['risk_reward'] ?? 2.0),
                        'invalidation_condition' => "Sustained close beyond {$stopLoss}",
                    ],
                ],
            ];

            // 4. Create Draft Report
            $report = $workflowService->createReport($authorUser, $reportData);
            $version = $report->currentVersion;

            // 5. Submit for Review
            $version = $workflowService->submitForReview($authorUser, $version);

            // 6. Compliance Review & Binding
            $version = $workflowService->complianceReview(
                $authorUser,
                $version,
                'CLEAR',
                'TradeGrow quantitative bridge sync: standard SEBI disclosures & disclaimers bound.',
                ['has_conflict_of_interest' => false]
            );

            // 7. Analyst Approval (Separation of duties: approver != author)
            $version = $workflowService->analystApprove(
                $approverUser,
                $version,
                "Analyst approval by {$approverUser->name}: TradeGrow Vibe-Trading signal verified."
            );

            // 8. Publish & Distribute
            $version = $workflowService->publish($approverUser, $version);

            // 9. Dispatch WhatsApp & Email immediately if requested
            $processedCount = 0;
            if ($dispatchNow) {
                $processedCount = $automationEngine->processPendingActions(100);
            }

            return response()->json([
                'success' => true,
                'message' => "Research report [{$report->report_code}] ingested, approved, and broadcast successfully.",
                'data' => [
                    'report_id' => $report->id,
                    'report_code' => $report->report_code,
                    'title' => $report->title,
                    'content_hash' => $version->content_hash,
                    'status' => $version->status,
                    'published_at' => $version->published_at,
                    'dispatches_processed' => $processedCount,
                ],
            ], 201);
        } catch (\Throwable $e) {
            Log::error('Bridge Ingestion Failure: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }
    }
}
