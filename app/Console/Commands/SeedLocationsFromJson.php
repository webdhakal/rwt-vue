<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SeedLocationsFromJson extends Command
{
    protected $signature = 'seed:locations {--file= : The JSON file to seed from}';
    protected $description = 'Seed countries, states, cities, currencies, and timezones from a JSON file';

    public function handle()
    {
        $this->info('Starting location seeding...');
        $filePath = $this->option('file') ?? database_path('seeders/data/location.json');

        if (!File::exists($filePath)) {
            $this->error("File not found: $filePath");
            return 1;
        }

        
        $data = json_decode(File::get($filePath), true);
        if (empty($data)) {
            $this->error("Invalid or empty JSON");
            return 1;
        }

        

        $this->truncateTables();

        $totalSteps = $this->calculateTotalSteps($data);
        $this->output->progressStart($totalSteps);

        DB::beginTransaction();
        try {
            // Phase 1: Process Countries and Collect Currencies
            [$countries, $currenciesToInsert] = $this->processCountries($data);

            // Phase 2: Bulk Insert Currencies
            $this->bulkInsertCurrencies($currenciesToInsert);

            // Phase 3: Process Timezones, States, and Cities
            $this->processCountryDependencies($countries);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Seeding failed: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->output->progressFinish();
            $this->error("Error: " . $e->getMessage());
            return 1;
        }

        $this->output->progressFinish();
        $this->printResults();
        return 0;
    }

    protected function truncateTables()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('timezones')->truncate();
        DB::table('cities')->truncate();
        DB::table('states')->truncate();
        DB::table('currencies')->truncate();
        DB::table('countries')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    private function calculateTotalSteps(array $data): int
    {
        $totalSteps = 0;
        foreach ($data as $country) {
            $totalSteps += 1 + count($country['timezones'] ?? []);
            $totalSteps += count($country['states'] ?? []);
            foreach ($country['states'] ?? [] as $state) {
                $totalSteps += 1 + count($state['cities'] ?? []);
            }
            $totalSteps += 1; // Currency for country
        }
        return $totalSteps;
    }

    private function processCountries(array $data): array
    {
        $countries = [];
        $currenciesToInsert = [];

        foreach ($data as $countryData) {
            if (isset($countryData['name'], $countryData['iso2'], $countryData['iso3'])) {
                $countryId = DB::table('countries')->insertGetId($this->createCountryRecord($countryData));
                $this->output->progressAdvance();

                $currenciesToInsert[] = [
                    'uuid'       => Str::uuid(),
                    'code'       => $countryData['currency'],
                    'name'       => $countryData['currency_name'],
                    'symbol'     => $countryData['currency_symbol'],
                    'country_id' => $countryId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $countries[] = [
                    'id'   => $countryId,
                    'data' => $countryData,
                ];
            }
        }

        return [$countries, $currenciesToInsert];
    }

    private function bulkInsertCurrencies(array $currenciesToInsert)
    {
        if (!empty($currenciesToInsert)) {
            collect($currenciesToInsert)->chunk(1000)->each(function ($chunk) {
                DB::table('currencies')->insert($chunk->toArray());
            });
            $this->output->progressAdvance(count($currenciesToInsert));
        }
    }

    private function processCountryDependencies(array $countries)
    {
        foreach ($countries as $country) {
            $countryId = $country['id'];
            $countryData = $country['data'];

            // Process Timezones
            $this->processTimezones($countryData, $countryId);

            // Process States and Cities
            foreach ($countryData['states'] ?? [] as $stateData) {
                $stateId = DB::table('states')->insertGetId(
                    $this->createStateRecord($stateData, $countryId)
                );
                $this->output->progressAdvance();

                $this->processCities($stateData, $stateId, $countryId);
            }
        }
    }

    private function processTimezones(array $countryData, int $countryId)
    {

        $timezones = [];
        foreach ($countryData['timezones'] ?? [] as $tz) {
            $timezones[] = $this->createTimezoneRecord($tz, $countryId);
        }

        if (!empty($timezones)) {
            DB::table('timezones')->insert($timezones);
            $this->output->progressAdvance(count($timezones));
        }
    }

    private function processCities(array $stateData, int $stateId, int $countryId)
    {
        $cities = [];
        foreach ($stateData['cities'] ?? [] as $cityData) {
            $cities[] = $this->createCityRecord($cityData, $stateId, $countryId);
        }

        if (!empty($cities)) {
            DB::table('cities')->insert($cities);
            $this->output->progressAdvance(count($cities));
        }
    }

    private function createCountryRecord(array $country): array
    {
        return [
            'name'         => $country['name'],
            'iso2'         => $country['iso2'],
            'iso3'         => $country['iso3'],
            'numeric_code' => $country['numeric_code'] ?? null,
            'phone_code'   => $country['phonecode'] ?? null,
            'capital'      => $country['capital'] ?? null,
            'native'       => $country['native'] ?? null,
            'region'       => $country['region'] ?? null,
            'subregion'    => $country['subregion'] ?? null,
            'latitude'     => $country['latitude'] ?? null,
            'longitude'    => $country['longitude'] ?? null,
            'emoji'        => $country['emoji'] ?? null,
            'emojiU'       => $country['emojiU'] ?? null,
            'status'       => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ];
    }

    private function createStateRecord(array $state, int $countryId): array
    {
        return [
            'country_id' => $countryId,
            'name'       => $state['name'],
            'state_code' => $state['state_code'] ?? null,
            'type'       => $state['type'] ?? null,
            'latitude'   => $state['latitude'] ?? null,
            'longitude'  => $state['longitude'] ?? null,
            'status'     => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function createCityRecord(array $city, int $stateId, int $countryId): array
    {
        return [
            'state_id'   => $stateId,
            'country_id' => $countryId,
            'name'       => $city['name'],
            'latitude'   => $city['latitude'] ?? null,
            'longitude'  => $city['longitude'] ?? null,
            'status'     => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function createTimezoneRecord(array $tz, int $countryId): array
    {
        return [
            'country_id'      => $countryId,
            'zone_name'       => $tz['zoneName'],
            'gmt_offset'      => $tz['gmtOffset'],
            'gmt_offset_name' => $tz['gmtOffsetName'],
            'abbreviation'    => $tz['abbreviation'],
            'tz_name'         => $tz['tzName'],
            'created_at'      => now(),
            'updated_at'      => now(),
        ];
    }

    private function printResults()
    {
        $this->info(sprintf(
            // "Seeded: %d countries, %d currencies, %d states, %d cities, %d timezones",
            "Seeded: %d countries, %d currencies, %d states, %d cities",
            DB::table('countries')->count(),
            DB::table('currencies')->count(),
            DB::table('states')->count(),
            DB::table('cities')->count(),
            // DB::table('timezones')->count()
        ));
    }
}
