<?php

namespace App\Services;

use App\Models\AssignService;
use App\Support\Helpers;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class LowBudgetWhatsAppAlertService
{
    public function __construct(private MetaCatalogService $meta)
    {
    }

    public function sendNewAlerts(): int
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return 0;
        }

        $apiKey = config('services.whatsapp.api_key');
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        $baseUrl = rtrim(
            config('services.whatsapp.api_url', 'https://partnersv1.pinbot.ai/v3'),
            '/'
        );

        if (!is_string($apiKey) || trim($apiKey) === '') {
            throw new InvalidArgumentException(
                'Configure WHATSAPP_API_KEY.'
            );
        }

        if (
            !is_string($phoneNumberId)
            || !ctype_digit(trim($phoneNumberId))
        ) {
            throw new InvalidArgumentException(
                'Configure a valid WHATSAPP_PHONE_NUMBER_ID.'
            );
        }

        $sent = 0;
        $gstRate = (Helpers::gstPercentage() ?? 0) / 100;

        $assignments = AssignService::query()
            ->with('client:id,name')
            ->active()
            ->whereNotNull('campaign_ids')
            ->whereNotNull('from_date')
            ->whereNotNull('to_date')
            ->get();

        foreach ($assignments as $assignment) {

            if (empty($assignment->campaign_ids)) {
                continue;
            }

            $spentExclGst = $this->meta->campaignSpendForDateRange(
                $assignment->campaign_ids,
                $assignment->from_date->toDateString(),
                $assignment->to_date->toDateString()
            );

            $spent = round($spentExclGst * (1 + $gstRate), 2);

            $budget = round((float) $assignment->budget, 2);

            $available = round($budget - $spent, 2);

            // Reset alert status when sufficient budget is available.
            if ($available > Helpers::LOW_BUDGET_LIMIT) {

                if ($assignment->low_budget_alert_sent_at !== null) {
                    $assignment->forceFill([
                        'low_budget_alert_sent_at' => null,
                    ])->save();
                }

                continue;
            }

            // Prevent duplicate alerts.
            if ($assignment->low_budget_alert_sent_at !== null) {
                continue;
            }

            $clientName = $assignment->client?->name ?? 'Unknown client';

            $contactPerson = $assignment->client?->contact_person ?? 'Team';

            $serviceName = $assignment->title
                ?: 'Service #' . $assignment->id;

            $fromDate = $assignment->from_date->format('d-m-Y');
            $toDate = $assignment->to_date->format('d-m-Y');

            // WhatsApp approved template.
            $template = [
                'name' => config(
                    'services.whatsapp.low_budget_template',
                    'campaign_alert'
                ),

                'language' => [
                    'code' => config(
                        'services.whatsapp.template_language',
                        'en'
                    ),
                ],

                'components' => [
                    [
                        'type' => 'body',

                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => (string) $contactPerson,
                            ],
                            [
                                'type' => 'text',
                                'text' => (string) $clientName,
                            ],
                            [
                                'type' => 'text',
                                'text' => (string) $serviceName,
                            ],
                            [
                                'type' => 'text',
                                'text' => $fromDate,
                            ],
                            [
                                'type' => 'text',
                                'text' => $toDate,
                            ],
                            [
                                'type' => 'text',
                                'text' => number_format($budget, 2, '.', ''),
                            ],
                            [
                                'type' => 'text',
                                'text' => number_format($spent, 2, '.', ''),
                            ],
                            [
                                'type' => 'text',
                                'text' => number_format($available, 2, '.', ''),
                            ],
                        ],
                    ],
                ],
            ];

            $url = $baseUrl . '/' . trim($phoneNumberId) . '/messages';

            $successfulRecipients = 0;
            $failedRecipients = [];

            // Send separately to every configured WhatsApp number.
            foreach ($recipients as $recipient) {

                $payload = [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $recipient,
                    'type' => 'template',
                    'template' => $template,
                ];

                try {

                    $response = Http::acceptJson()
                        ->withHeaders([
                            'apikey' => trim($apiKey),
                            'Content-Type' => 'application/json',
                        ])
                        ->timeout(30)
                        ->post($url . '?' . http_build_query([
                            'apikey' => trim($apiKey),
                        ]), $payload);

                    if (!$response->successful()) {

                        $errorMessage = $response->json('message')
                            ?? $response->body();

                        $failedRecipients[] = $recipient;

                        Log::error(
                            'Pinbot WhatsApp message failed',
                            [
                                'assignment' => $assignment->id,
                                'recipient' => $recipient,
                                'status' => $response->status(),
                                'error' => $errorMessage,
                            ]
                        );

                        continue;
                    }

                    $successfulRecipients++;
                    $sent++;

                    Log::info(
                        'Pinbot WhatsApp message sent successfully',
                        [
                            'assignment' => $assignment->id,
                            'recipient' => $recipient,
                            'response' => $response->json(),
                        ]
                    );

                } catch (\Throwable $e) {

                    $failedRecipients[] = $recipient;

                    Log::error(
                        'Pinbot WhatsApp connection/error',
                        [
                            'assignment' => $assignment->id,
                            'recipient' => $recipient,
                            'message' => $e->getMessage(),
                        ]
                    );

                    // Continue sending to remaining recipients.
                    continue;
                }
            }

            // Mark as sent only when every recipient succeeds.
            if (empty($failedRecipients)) {

                $assignment->forceFill([
                    'low_budget_alert_sent_at' => now(),
                ])->save();

                Log::info(
                    'All WhatsApp recipients notified',
                    [
                        'assignment' => $assignment->id,
                        'total_recipients' => count($recipients),
                        'successful' => $successfulRecipients,
                    ]
                );

            } else {

                Log::warning(
                    'Some WhatsApp recipients were not notified',
                    [
                        'assignment' => $assignment->id,
                        'successful' => $successfulRecipients,
                        'failed_recipients' => $failedRecipients,
                    ]
                );
            }
        }

        // Number of successful individual WhatsApp API submissions.
        return $sent;
    }

    /**
     * Get and normalize multiple WhatsApp recipients.
     *
     * @return list<string>
     */
    private function recipients(): array
    {
        $configured = config('services.whatsapp.alert_numbers');

        if (!is_string($configured) || trim($configured) === '') {
            return [];
        }

        $recipients = [];

        foreach (explode(',', $configured) as $number) {

            $number = preg_replace('/\D+/', '', trim($number));

            if (!is_string($number) || $number === '') {
                continue;
            }

            if (strlen($number) === 11 && str_starts_with($number, '0')) {
                $number = substr($number, 1);
            }

            if (strlen($number) === 10) {

                $countryCode = config(
                    'services.whatsapp.default_country_code'
                );

                if (
                    !is_string($countryCode)
                    || !preg_match('/^\d{1,3}$/D', $countryCode)
                ) {
                    throw new InvalidArgumentException(
                        'Configure a valid WHATSAPP_DEFAULT_COUNTRY_CODE.'
                    );
                }

                $number = $countryCode . $number;
            }

            if (!preg_match('/^\d{8,15}$/D', $number)) {
                throw new InvalidArgumentException(
                    'Invalid WhatsApp recipient number: ' . $number
                );
            }

            $recipients[] = $number;
        }

        return array_values(array_unique($recipients));
    }
}
