<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SoutheastAsiaCountrySeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/southeast-asia-countries.json');

        if (! is_file($path)) {
            throw new RuntimeException("Dataset not found at {$path}.");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Unable to read dataset at {$path}.");
        }

        $countries = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! \is_array($countries)) {
            throw new RuntimeException('Unexpected dataset structure: expected a list of countries.');
        }

        $expectedStateCounts = [
            'BN' => 4,
            'KH' => 25,
            'ID' => 45,
            'LA' => 18,
            'MY' => 16,
            'MM' => 15,
            'PH' => 99,
            'SG' => 5,
            'TH' => 78,
            'TL' => 13,
            'VN' => 34,
        ];
        $expectedCityCounts = [
            'BN' => 9,
            'KH' => 107,
            'ID' => 799,
            'LA' => 76,
            'MY' => 223,
            'MM' => 74,
            'PH' => 5357,
            'SG' => 26,
            'TH' => 1241,
            'TL' => 55,
            'VN' => 488,
        ];
        $expectedCodes = array_keys($expectedStateCounts);
        $actualCodes = array_column($countries, 'iso2');
        sort($expectedCodes);
        sort($actualCodes);

        if ($actualCodes !== $expectedCodes) {
            throw new RuntimeException(
                'Country validation failed. Expected ISO2 codes '.json_encode($expectedCodes)
                .' but received '.json_encode($actualCodes)
            );
        }

        $countryRows = [];
        $stateRecords = [];
        $districtRecords = [];
        $actualStateCounts = [];
        $actualCityCounts = [];
        $sourceStateCodes = [];
        $sourceDistrictCodes = [];

        foreach ($countries as $country) {
            foreach (['iso2', 'iso3', 'name', 'native'] as $field) {
                if (! isset($country[$field]) || $country[$field] === '') {
                    throw new RuntimeException("Country record is missing required field {$field}.");
                }
            }

            if (! isset($country['states']) || ! \is_array($country['states'])) {
                throw new RuntimeException("Country {$country['iso2']} is missing its states list.");
            }

            $actualStateCounts[$country['iso2']] = \count($country['states']);
            $actualCityCounts[$country['iso2']] = 0;

            $countryRows[] = [
                'iso2' => $country['iso2'],
                'iso3' => $country['iso3'],
                'name' => $country['name'],
                'name_local' => $country['native'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            foreach ($country['states'] as $state) {
                foreach (['name', 'native', 'iso3166_2', 'latitude', 'longitude'] as $field) {
                    if (! isset($state[$field]) || $state[$field] === '') {
                        throw new RuntimeException("A state in {$country['iso2']} is missing required field {$field}.");
                    }
                }

                if (strpos($state['iso3166_2'], $country['iso2'].'-') !== 0) {
                    throw new RuntimeException(
                        "State {$state['iso3166_2']} does not belong to country {$country['iso2']}."
                    );
                }

                $sourceStateCodes[] = $state['iso3166_2'];

                if (! isset($state['cities']) || ! \is_array($state['cities'])) {
                    throw new RuntimeException("State {$state['iso3166_2']} is missing its cities list.");
                }

                if ($country['iso2'] !== 'MM') {
                    $stateRecords[] = [
                        'country_iso2' => $country['iso2'],
                        'source_id' => $state['iso3166_2'],
                        'name' => $state['name'],
                        'name_local' => $state['native'],
                        'latitude' => $state['latitude'],
                        'longitude' => $state['longitude'],
                    ];
                }

                foreach ($state['cities'] as $index => $city) {
                    foreach (['name', 'latitude', 'longitude'] as $field) {
                        if (! isset($city[$field]) || $city[$field] === '') {
                            throw new RuntimeException(
                                "A city in {$state['iso3166_2']} is missing required field {$field}."
                            );
                        }
                    }

                    $actualCityCounts[$country['iso2']]++;

                    if ($country['iso2'] !== 'MM') {
                        $sourceId = $state['iso3166_2'].'-CITY-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
                        $sourceDistrictCodes[] = $sourceId;
                        $districtRecords[] = [
                            'state_source_id' => $state['iso3166_2'],
                            'source_id' => $sourceId,
                            'name' => $city['name'],
                            'latitude' => $city['latitude'],
                            'longitude' => $city['longitude'],
                        ];
                    }
                }
            }
        }

        ksort($expectedStateCounts);
        ksort($actualStateCounts);
        ksort($expectedCityCounts);
        ksort($actualCityCounts);

        if ($actualStateCounts !== $expectedStateCounts) {
            throw new RuntimeException(
                'State count validation failed. Expected '.json_encode($expectedStateCounts)
                .' but received '.json_encode($actualStateCounts)
            );
        }

        if ($actualCityCounts !== $expectedCityCounts) {
            throw new RuntimeException(
                'City count validation failed. Expected '.json_encode($expectedCityCounts)
                .' but received '.json_encode($actualCityCounts)
            );
        }

        if (\count($sourceStateCodes) !== \count(array_unique($sourceStateCodes))) {
            throw new RuntimeException('Dataset contains duplicate state ISO 3166-2 codes.');
        }

        if (\count($sourceDistrictCodes) !== \count(array_unique($sourceDistrictCodes))) {
            throw new RuntimeException('Generated district source IDs are not unique.');
        }

        DB::transaction(function () use ($countryRows, $stateRecords, $districtRecords): void {
            DB::table('countries')->upsert(
                $countryRows,
                ['iso2'],
                ['iso3', 'name', 'name_local', 'updated_at']
            );

            $countryIds = DB::table('countries')
                ->whereIn('iso2', array_column($countryRows, 'iso2'))
                ->pluck('id', 'iso2')
                ->all();

            $stateRows = [];

            foreach ($stateRecords as $state) {
                if (! isset($countryIds[$state['country_iso2']])) {
                    throw new RuntimeException("Country {$state['country_iso2']} was not found for its states.");
                }

                $stateRows[] = [
                    'source_id' => $state['source_id'],
                    'country_id' => $countryIds[$state['country_iso2']],
                    'name' => $state['name'],
                    'name_local' => $state['name_local'],
                    'slug' => null,
                    'latitude' => $state['latitude'],
                    'longitude' => $state['longitude'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($stateRows, 100) as $chunk) {
                DB::table('states')->upsert(
                    $chunk,
                    ['source_id'],
                    ['country_id', 'name', 'name_local', 'slug', 'latitude', 'longitude', 'updated_at']
                );
            }

            $stateIds = DB::table('states')
                ->whereIn('source_id', array_values(array_unique(array_column($districtRecords, 'state_source_id'))))
                ->pluck('id', 'source_id')
                ->all();

            $districtRows = [];

            foreach ($districtRecords as $district) {
                if (! isset($stateIds[$district['state_source_id']])) {
                    throw new RuntimeException(
                        "State {$district['state_source_id']} was not found for its district options."
                    );
                }

                $districtRows[] = [
                    'source_id' => $district['source_id'],
                    'state_id' => $stateIds[$district['state_source_id']],
                    'name' => $district['name'],
                    'name_local' => null,
                    'slug' => null,
                    'latitude' => $district['latitude'],
                    'longitude' => $district['longitude'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($districtRows, 100) as $chunk) {
                DB::table('districts')->upsert(
                    $chunk,
                    ['source_id'],
                    ['state_id', 'name', 'name_local', 'slug', 'latitude', 'longitude', 'updated_at']
                );
            }
        });
    }
}
