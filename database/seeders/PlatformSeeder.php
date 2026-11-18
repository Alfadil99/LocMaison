<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\SiteService;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Wi-Fi', 'Climatisation', 'Cuisine équipée', 'Parking', 'Jardin', 'Piscine', 'Sécurité', 'Eau chaude'] as $name) {
            Amenity::firstOrCreate(['name' => $name]);
        }

        foreach ([
            ['title' => 'Recherche simple', 'description' => 'Trouvez un logement par ville, budget, confort et durée.', 'icon' => '⌕', 'sort_order' => 1],
            ['title' => 'Annonces vérifiées', 'description' => 'Chaque annonce est examinée par notre équipe avant publication.', 'icon' => '✓', 'sort_order' => 2],
            ['title' => 'Accompagnement dédié', 'description' => 'Locataires, bailleurs et agences disposent de leur espace adapté.', 'icon' => '⌂', 'sort_order' => 3],
        ] as $service) {
            SiteService::firstOrCreate(['title' => $service['title']], $service + ['is_published' => true]);
        }
    }
}
