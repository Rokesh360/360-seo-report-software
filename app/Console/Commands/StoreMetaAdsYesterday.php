<?php

namespace App\Console\Commands;

use App\Services\LowBudgetWhatsAppAlertService;
use App\Services\MetaCatalogService;
use Illuminate\Console\Command;
use Throwable;

class StoreMetaAdsYesterday extends Command
{
    protected $signature = 'meta-ads:store-yesterday';

    protected $description = "Fetch and store yesterday's Meta Ads campaign statistics";

    public function handle(
        MetaCatalogService $service,
        LowBudgetWhatsAppAlertService $lowBudgetWhatsAppAlertService
    ): int {

        try {
            $count = $service->storeYesterday();

            $this->info(
                "Saved {$count} campaign(s) for "
                . now()->subDay()->toDateString() . '.'
            );

        } catch (Throwable $e) {

            report($e);

            $this->error('Meta Ads sync failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        try {

            if (trim((string) config('services.whatsapp.alert_numbers')) === '') {

                $this->warn(
                    'No WhatsApp alerts sent. Configure WHATSAPP_ALERT_NUMBERS.'
                );

            } else {

                $messagesSent = $lowBudgetWhatsAppAlertService->sendNewAlerts();

                $this->info(
                    "Successfully submitted {$messagesSent} WhatsApp message(s)."
                );
            }

        } catch (Throwable $e) {

            report($e);

            $this->error(
                'WhatsApp notification processing failed: ' . $e->getMessage()
            );
        }

        return self::SUCCESS;
    }
}
