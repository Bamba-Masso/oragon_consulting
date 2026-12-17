<?php

namespace Database\Seeders;

use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Données de démonstration : une organisation cliente et son utilisateur du portail.
 * N'est exécuté qu'hors production (voir DatabaseSeeder).
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $table = 'organizations';
        $admin = User::where('email', UserSeeder::ADMIN_EMAIL)->firstOrFail();

        $clients = [
            [
                'name' => 'AKA KOUTOUA EMMANUEL',
                'legal_form' => 'EI',
                'registration_number' => 'CI-TIA-2014-A-07',
                'tax_number' => '1404003Y',
                'phone' => null,
                'tax_regime' => 'TEE',
                'tax_office' => "RECETTE DES IMPOTS D'ABOISSO",
                'teledeclarant_number' => '9476442178873',
                'accounting_post' => '950',
                'activity' => 'Enseignement secondaire général et professionnel',
                'activity_code' => 'SCE1502',
                'activity_started_on' => '2014-01-30',
                'created_at' => '2022-07-01 00:00:00',
            ],
            [
                'name' => 'ETS BREJEM -',
                'legal_form' => 'SARLU',
                'registration_number' => 'CI-ABS-2020-B-170 du 17-08-2020',
                'tax_number' => '2107007T',
                'phone' => '0707694748',
                'tax_regime' => 'RSI',
                'tax_office' => "RECETTE DES IMPOTS D'ABOISSO",
                'teledeclarant_number' => '2367193792417',
                'accounting_post' => '950',
                'activity' => "Génie civil (construction de route, d'ouvrages d'art et de réseaux etc..)",
                'activity_code' => 'BTP0103',
                'activity_started_on' => '2021-02-11',
                'created_at' => '2022-07-01 00:00:00',
            ],
            [
                'name' => 'INTELLECT IVOIRE-BUSINESS',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2024-B13-03512',
                'tax_number' => '2401394A',
                'phone' => '0142616867',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DES DEUX - PLATEAUX -I',
                'teledeclarant_number' => '5141972648568',
                'accounting_post' => '964',
                'activity' => "Sociétés de transfert d'argent",
                'activity_code' => 'SCE0509',
                'activity_started_on' => '2024-02-26',
                'created_at' => '2025-01-01 00:00:00',
            ],
            [
                'name' => 'A Z GARAGE AUTO',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2023-B13-10091',
                'tax_number' => '2304251E',
                'phone' => '0566014343 / 0708060504',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DE RIVIERA - II',
                'teledeclarant_number' => '4871426243357',
                'accounting_post' => '963',
                'activity' => 'Entretien et réparation de véhicules automobiles (garages, mécanique, tôlerie, peinture)',
                'activity_code' => 'SCE0101',
                'activity_started_on' => '2023-10-07',
                'created_at' => '2025-02-20 00:00:00',
            ],
            [
                'name' => 'NOUVELLE VISION GARAGE',
                'legal_form' => 'SARLU',
                'registration_number' => 'CI-ABJ-2019-B-02245 du 31-01-2019',
                'tax_number' => '1906276C',
                'phone' => '0708755070',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DES II PLATEAUX DJIBI',
                'teledeclarant_number' => '5999863272287',
                'accounting_post' => '947',
                'activity' => 'Entretien et réparation de véhicules automobiles (garages, mécanique, tôlerie, peinture)',
                'activity_code' => 'SCE0101',
                'activity_started_on' => '2019-02-01',
                'created_at' => '2025-02-24 00:00:00',
            ],
            [
                'name' => 'PHARMACONSULTS-EXPERTISE',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2025-M-26971',
                'tax_number' => '1944754G',
                'phone' => '0708592565',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DE LA RIVIERA - I',
                'teledeclarant_number' => '4376245933232',
                'accounting_post' => '965',
                'activity' => 'Publicité, Promotion de produits',
                'activity_code' => 'SCE1201',
                'activity_started_on' => '2025-01-06',
                'created_at' => '2025-06-01 00:00:00',
            ],
            [
                'name' => 'UP MIND',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-2015-B-5635 du 03-03-2015',
                'tax_number' => '1710693D',
                'phone' => '0708893920',
                'tax_regime' => 'RSI',
                'tax_office' => 'RECETTE DES IMPOTS DE LA RIVIERA - I',
                'teledeclarant_number' => '2847629267783',
                'accounting_post' => '965',
                'activity' => 'Infographiste',
                'activity_code' => 'ART0402',
                'activity_started_on' => '2017-03-08',
                'created_at' => '2025-06-01 00:00:00',
            ],
            [
                'name' => 'Y.M.L AND K',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2024-B12-07847',
                'tax_number' => '2404045A',
                'phone' => '0758849236',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DES DEUX - PLATEAUX -I',
                'teledeclarant_number' => '4554737672615',
                'accounting_post' => '964',
                'activity' => "Exploration et extraction d'hydrocarbures et de gaz naturel",
                'activity_code' => 'IND0201',
                'activity_started_on' => '2024-10-25',
                'created_at' => '2025-06-01 00:00:00',
            ],
            [
                'name' => 'CAMBRIDGE INSTITUTE',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-2018-B-26653 du 11-10-2018',
                'tax_number' => '1853612X',
                'phone' => '0708370161',
                'tax_regime' => 'RSI',
                'tax_office' => 'RECETTE DES IMPOTS DE RIVIERA - II',
                'teledeclarant_number' => '6954684316867',
                'accounting_post' => '963',
                'activity' => 'Activités juridique, comptable, fiscal, conseil de gestion et recouvrement de créances',
                'activity_code' => 'SCE0802',
                'activity_started_on' => '2025-01-01',
                'created_at' => '2025-07-01 00:00:00',
            ],
            [
                'name' => 'DSKA SARL',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2022-B13-04152',
                'tax_number' => '2241940E',
                'phone' => '0707900407',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DE TREICHVILLE I',
                'teledeclarant_number' => '3161676871594',
                'accounting_post' => '817',
                'activity' => 'Transport par conduites',
                'activity_code' => 'SCE0308',
                'activity_started_on' => '2022-05-20',
                'created_at' => '2025-07-02 00:00:00',
            ],
            [
                'name' => 'BELUXUEUSE',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2025-B13-10027',
                'tax_number' => '2505968L',
                'phone' => '0555707023',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPÖTS DE ABOBO III',
                'teledeclarant_number' => '6958479657228',
                'accounting_post' => '874',
                'activity' => 'Parfumerie et ventes de produits de beauté et de produits cosmétiques',
                'activity_code' => 'CCE0601',
                'activity_started_on' => '2025-07-18',
                'created_at' => '2025-08-01 00:00:00',
            ],
            [
                'name' => 'AHOU GERMAINE EPSE SOUAGA (VET IMPROVEMENT)',
                'legal_form' => 'EI',
                'registration_number' => null,
                'tax_number' => '9600592K',
                'phone' => null,
                'tax_regime' => 'TEE',
                'tax_office' => 'II Plateaux SICOGI',
                'teledeclarant_number' => '8941443172437',
                'accounting_post' => '832',
                'activity' => 'Services vétérinaires',
                'activity_code' => 'SCE1602',
                'activity_started_on' => '1997-01-01',
                'created_at' => '2026-01-01 00:00:00',
            ],
            [
                'name' => 'NYARA GROUP',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2025-B13-10054',
                'tax_number' => '2505358Q',
                'phone' => '0705434308',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DES DEUX - PLATEAUX -I',
                'teledeclarant_number' => '8883392193811',
                'accounting_post' => '964',
                'activity' => 'Travaux de finition (carrelage et autres revêtements des sols et des murs, menuiserie, vitrerie, peinture)',
                'activity_code' => 'BTP0204',
                'activity_started_on' => '2025-07-08',
                'created_at' => '2026-01-01 00:00:00',
            ],
            [
                'name' => "SOCIÉTÉ D'INGÉNIERIE DU BÂTIMENT IVOIRIEN DE COTE D'IVOIRE",
                'legal_form' => 'SAS',
                'registration_number' => 'CI-ABJ-03-2022-B17-00014',
                'tax_number' => '2222030X',
                'phone' => '0707324112',
                'tax_regime' => 'TEE',
                'tax_office' => 'RECETTE DES IMPOTS DE LA RIVIERA - I',
                'teledeclarant_number' => '5139691841157',
                'accounting_post' => '965',
                'activity' => 'Autres travaux de bâtiments',
                'activity_code' => 'BTP0206',
                'activity_started_on' => '2022-02-24',
                'created_at' => '2026-01-01 00:00:00',
            ],
            [
                'name' => 'GARAGE HAIDARA',
                'legal_form' => null,
                'registration_number' => null,
                'tax_number' => null,
                'phone' => null,
                'tax_regime' => 'TEE',
                'tax_office' => null,
                'teledeclarant_number' => null,
                'accounting_post' => null,
                'activity' => null,
                'activity_code' => null,
                'activity_started_on' => null,
                'created_at' => '2026-01-01 00:00:00',
            ],
            [
                'name' => 'GLOIRE DIVINE CONSTRUCTION METALLIQUE',
                'legal_form' => 'SARL',
                'registration_number' => 'CI-ABJ-03-2025-B13-11638',
                'tax_number' => '2506856W',
                'phone' => '0546571067',
                'tax_regime' => 'TEE',
                'tax_office' => 'Impôts de Songon',
                'teledeclarant_number' => '8237973473197',
                'accounting_post' => '8027',
                'activity' => "Génie civil (construction de route, d'ouvrages d'art et de réseaux etc..)",
                'activity_code' => 'BTP0103',
                'activity_started_on' => '2025-10-01',
                'created_at' => '2026-10-01 00:00:00',
            ],
        ];

       foreach ($clients as $client) {
    $attributes = [
        'legal_form' => $client['legal_form'],
        'registration_number' => $client['registration_number'],
        'tax_number' => $client['tax_number'],
        'email' => null,
        'phone' => $client['phone'],
        'address' => null,
        'city' => 'Abidjan',
        'is_active' => true,
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
        'deleted_at' => null,
        'created_at' => $client['created_at'],
        'updated_at' => $client['created_at'],
        'stamp_path' => null,
        'tax_regime' => $client['tax_regime'],
        'tax_office' => $client['tax_office'],
        'teledeclarant_number' => $client['teledeclarant_number'],
        'accounting_post' => $client['accounting_post'],
        'activity' => $client['activity'],
        'activity_code' => $client['activity_code'],
        'activity_started_on' => $client['activity_started_on'],
    ];

    $existing = DB::table($table)->where('name', $client['name'])->first();

    if ($existing) {
        // Mise à jour SANS toucher à l'id
        DB::table($table)
            ->where('id', $existing->id)
            ->update($attributes);
    } else {
        // Création avec un nouvel UUID
        DB::table($table)->insert(array_merge(
            ['id' => (string) Str::uuid7(), 'name' => $client['name']],
            $attributes
        ));
    }
}
  
     }
}
