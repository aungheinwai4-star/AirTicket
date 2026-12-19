<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seat_layout_cabins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_layout_id')->constrained('seat_layouts')->cascadeOnDelete();
            $table->foreignId('airline_id')->constrained('airlines')->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained('aircraft')->cascadeOnDelete();
            $table->foreignId('cabin_id')->constrained('master_data_items')->restrictOnDelete();
            $table->timestamps();

            $table->unique(
                ['airline_id', 'aircraft_id', 'cabin_id'],
                'seat_layout_cabins_airline_aircraft_cabin_unique'
            );
            $table->index(['seat_layout_id', 'cabin_id']);
        });

        $aircraftAirlines = DB::table('aircraft')->pluck('airline_id', 'id');
        $seen = [];
        $duplicates = [];

        DB::table('seat_layouts')
            ->orderBy('id')
            ->select(['id', 'aircraft_id', 'cabins'])
            ->get()
            ->each(function ($layout) use ($aircraftAirlines, &$seen, &$duplicates): void {
                $airlineId = $aircraftAirlines->get($layout->aircraft_id);
                if ($airlineId === null) {
                    return;
                }

                $cabinIds = array_values(array_unique(array_map('intval', (array) json_decode($layout->cabins, true))));

                foreach ($cabinIds as $cabinId) {
                    $key = $airlineId.':'.$layout->aircraft_id.':'.$cabinId;

                    if (isset($seen[$key])) {
                        $duplicates[] = [
                            'airline_id' => (int) $airlineId,
                            'aircraft_id' => (int) $layout->aircraft_id,
                            'cabin_id' => $cabinId,
                            'seat_layout_id' => (int) $layout->id,
                        ];
                        continue;
                    }

                    $seen[$key] = true;
                    DB::table('seat_layout_cabins')->insertOrIgnore([
                        'seat_layout_id' => $layout->id,
                        'airline_id' => $airlineId,
                        'aircraft_id' => $layout->aircraft_id,
                        'cabin_id' => $cabinId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

        if ($duplicates !== []) {
            Log::warning(
                'Existing duplicate seat-layout cabin combinations were preserved. No seat layouts or seat configurations were deleted.',
                ['duplicates' => $duplicates]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_layout_cabins');
    }
};
