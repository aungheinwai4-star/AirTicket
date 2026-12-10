<?php

namespace Tests\Feature;

use Database\Seeders\SoutheastAsiaCountrySeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SoutheastAsiaCountrySeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('countries', function (Blueprint $table): void {
            $table->id();
            $table->string('iso2', 2)->unique();
            $table->string('iso3', 3)->unique();
            $table->string('name');
            $table->string('name_local')->nullable();
            $table->timestamps();
        });

        Schema::create('states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('source_id', 40)->unique();
            $table->string('name');
            $table->string('name_local')->nullable();
            $table->string('slug')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('districts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->string('source_id', 40)->unique();
            $table->string('name');
            $table->string('name_local')->nullable();
            $table->string('slug')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    public function test_it_seeds_only_southeast_asian_countries_and_can_run_repeatedly(): void
    {
        $this->seed(SoutheastAsiaCountrySeeder::class);

        $this->assertSame(11, DB::table('countries')->count());
        $this->assertDatabaseHas('countries', [
            'iso2' => 'BN',
            'iso3' => 'BRN',
            'name' => 'Brunei',
            'name_local' => 'Negara Brunei Darussalam',
        ]);
        $this->assertSame(337, DB::table('states')->count());
        $this->assertSame(8381, DB::table('districts')->count());

        $malaysiaId = DB::table('countries')->where('iso2', 'MY')->value('id');
        $myanmarId = DB::table('countries')->where('iso2', 'MM')->value('id');
        $this->assertSame(16, DB::table('states')->where('country_id', $malaysiaId)->count());
        $this->assertSame(0, DB::table('states')->where('country_id', $myanmarId)->count());
        $malaysiaStateIds = DB::table('states')->where('country_id', $malaysiaId)->pluck('id');
        $this->assertSame(223, DB::table('districts')->whereIn('state_id', $malaysiaStateIds)->count());

        $this->seed(SoutheastAsiaCountrySeeder::class);

        $this->assertSame(11, DB::table('countries')->count());
        $this->assertSame(337, DB::table('states')->count());
        $this->assertSame(8381, DB::table('districts')->count());
    }
}
