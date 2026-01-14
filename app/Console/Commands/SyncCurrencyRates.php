<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Modules\General\Entities\Currency;
use Modules\General\Entities\CurrencyRate;
use Modules\General\Entities\SiteSetting;

class SyncCurrencyRates extends Command
{
    protected $signature = 'sync:currency';
    protected $description = 'Sync currency rates from ExchangeRate-API v6';

    public function handle()
    {
        // Get the base currency ID from site settings
        $baseCurrencyId = SiteSetting::whereNull('branch_id')->value('currency_id') ?? 152;
        $baseCurrency = Currency::find($baseCurrencyId);

        // Validate base currency exists
        if (!$baseCurrency) {
            $this->error("Base currency not found in database");
            return 1;
        }

        // Get all valid currency codes from the database
        $validCurrencies = Currency::whereStatus(1)->pluck('code')->toArray();

        $apiUrl = "https://open.er-api.com/v6/latest/{$baseCurrency->code}";

        try {
            // Cache the JSON-decoded response for 12 hours
            $data = Cache::remember('currency_rates', now()->addHours(12), function () use ($apiUrl) {
                $response = Http::retry(3, 100)
                    ->timeout(15)
                    ->get($apiUrl);

                if ($response->failed()) {
                    throw new \Exception("API request failed: " . $response->status() . " - " . $response->body());
                }

                $json = $response->json();

                if (!isset($json['rates'])) {
                    throw new \Exception('Invalid API response format: Missing rates');
                }

                return $json;
            });

            // Process the exchange rates
            $this->processRates($baseCurrency, $data['rates'], $validCurrencies);

            $this->info("Successfully synced rates for " . count($validCurrencies) . " currencies");
            return 0;
        } catch (\Exception $e) {
            $this->error("Error syncing currency rates: " . $e->getMessage());
            return 1;
        }
    }

    private function processRates($baseCurrency, $rates, $validCurrencies)
    {
        // Filter rates to include only valid currencies
        $filteredRates = array_intersect_key($rates, array_flip($validCurrencies));

        foreach ($filteredRates as $targetCurrency => $rate) {
            // Skip base currency itself
            if ($targetCurrency === $baseCurrency->code) {
                continue;
            }

            $targetCurrencyId = Currency::where('code', $targetCurrency)->value('id');

            try {
                CurrencyRate::updateOrCreate(
                    [
                        'base_currency'   => $baseCurrency->id,
                        'target_currency' => $targetCurrencyId,
                    ],
                    [
                        'rate'       => $rate,
                        'updated_at' => now(),
                    ]
                );
            } catch (\Exception $e) {
                $this->error("Failed to update {$baseCurrency->code}->{$targetCurrency}: " . $e->getMessage());
            }
        }
    }
}
