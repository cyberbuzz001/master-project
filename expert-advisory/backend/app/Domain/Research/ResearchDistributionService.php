<?php

namespace App\Domain\Research;

use App\Domain\Crm\AutomationWorkflowEngine;
use App\Models\Client;
use App\Models\FreeTrial;
use App\Models\Lead;
use App\Models\ResearchDistribution;
use App\Models\ResearchVersion;
use Illuminate\Database\QueryException;

class ResearchDistributionService
{
    public function __construct(private ResearchAccessService $access) {}

    public function distribute(ResearchVersion $version): array
    {
        $distributed = 0;
        $skipped = 0;
        $version->loadMissing(['recommendations', 'report']);
        $scheduledLeadIds = collect();

        // 1. Distribute to all eligible clients (active subscribers or trial clients)
        foreach (Client::query()->lazyById(200) as $client) {
            $reason = $this->access->denialReason($client, $version);
            $entry = ResearchDistribution::firstOrCreate([
                'research_version_id' => $version->id, 'client_id' => $client->id, 'channel' => ResearchDistribution::CHANNEL_PORTAL,
            ], ['sent_at' => $reason ? null : now(), 'delivery_status' => $reason ? ResearchDistribution::STATUS_SKIPPED_SUITABILITY : ResearchDistribution::STATUS_DELIVERED, 'skip_reason' => $reason]);

            if (! $reason) {
                // Ensure client has a linked Lead so automation engine can schedule WhatsApp outreach
                $lead = $client->lead;
                if (! $lead && $client->mobile) {
                    $lead = Lead::where('mobile', $client->mobile)->first();
                    if (! $lead) {
                        try {
                            $lead = Lead::create([
                                'full_name' => $client->full_name,
                                'mobile' => $client->mobile,
                                'email' => $client->email,
                                'status' => 'CONVERTED',
                                'communication_state' => 'ELIGIBLE_WHATSAPP',
                                'country' => 'India',
                            ]);
                        } catch (QueryException $e) {
                            $lead = Lead::where('mobile', $client->mobile)->first();
                        }
                    }
                    if ($lead) {
                        $client->updateQuietly(['lead_id' => $lead->id]);
                    }
                }

                if ($lead) {
                    app(AutomationWorkflowEngine::class)->scheduleAction($lead, null, 'send_research_notification', [
                        'research_version_id' => $version->id,
                        'client_id' => $client->id,
                    ]);
                    $scheduledLeadIds->put($lead->id, true);
                }
            }

            if ($entry->wasRecentlyCreated) {
                if ($reason) {
                    $skipped++;
                } else {
                    $distributed++;
                }
            }
        }

        // 2. Deliver directly via WhatsApp to any active Free Trial leads not yet in clients table
        $today = now('Asia/Kolkata')->toDateString();
        $trialQuery = FreeTrial::query()
            ->where('status', 'active')
            ->whereNotNull('approved_at')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);

        if (! empty($version->eligible_trial_types)) {
            $trialQuery->whereIn('trial_type', $version->eligible_trial_types);
        }

        foreach ($trialQuery->with('lead')->lazyById(100) as $trial) {
            $lead = $trial->lead;
            if (! $lead || $scheduledLeadIds->has($lead->id)) {
                continue;
            }

            app(AutomationWorkflowEngine::class)->scheduleAction($lead, null, 'send_research_notification', [
                'research_version_id' => $version->id,
                'client_id' => $trial->client_id,
                'trial_id' => $trial->id,
            ]);

            $scheduledLeadIds->put($lead->id, true);
            $distributed++;
        }

        return ['distributed' => $distributed, 'skipped' => $skipped];
    }
}
