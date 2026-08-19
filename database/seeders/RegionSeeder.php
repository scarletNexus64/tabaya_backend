<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = [
            ['name' => 'Adamaoua', 'slug' => 'adamaoua'],
            ['name' => 'Centre', 'slug' => 'centre'],
            ['name' => 'Est', 'slug' => 'est'],
            ['name' => 'Extrême-Nord', 'slug' => 'extreme-nord'],
            ['name' => 'Littoral', 'slug' => 'littoral'],
            ['name' => 'Nord', 'slug' => 'nord'],
            ['name' => 'Nord-Ouest', 'slug' => 'nord-ouest'],
            ['name' => 'Ouest', 'slug' => 'ouest'],
            ['name' => 'Sud', 'slug' => 'sud'],
            ['name' => 'Sud-Ouest', 'slug' => 'sud-ouest'],
        ];

        foreach ($regions as $region) {
            Region::updateOrCreate(
                ['slug' => $region['slug']],
                [
                    'name' => $region['name'],
                    'country_code' => 'CMR',
                    'country_name' => 'Cameroun',
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('Régions du Cameroun créées avec succès !');
    }
}
