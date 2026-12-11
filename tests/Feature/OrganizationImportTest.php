<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Organization;
use App\Models\User;
use DateTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OrganizationImportTest extends TestCase
{
    use RefreshDatabase;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();

        $this->administrator = User::factory()->withRole('administrateur')->create();
    }

    public function test_the_client_base_is_imported_with_a_contract_per_client_and_a_report_of_the_rejected_lines(): void
    {
        Organization::factory()->create(['tax_number' => '1801010E']);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet()->setTitle('BASE CLIENT');
        $sheet->setCellValue('A1', 'BASE CLIENTS ORAGON CONSULTING');
        $this->fillRows($sheet, 3, [
            ['Ordre', 'Nom & Prénoms', 'Regime', 'Ncc', 'Nat.Juridique', 'Rccm', 'Contact', 'E-mail', 'Date début activité', 'Situation', 'CA déclaré'],
            [1, 'ALPHA NEGOCE', 'RSI', '2601234 A ', 'Société à responsabilité limitée', 'CI-ABJ-2020-B-1234 du 15-03-2020', "0700000001\n0500000002", 'contact@alpha.ci', ExcelDate::PHPToExcel(new DateTime('2020-03-15')), 'En activité', 1500000],
            [2, 'BETA SERVICES', 'RS employeur', '2502B', 'SA', null, null, null, null, 'Cessation', null],
            [3, 'GAMMA TRANSPORT', 'TEE', '2403C', 'Personne physique', null, null, 'pas-un-email', '31/12/2099', null, null],
            [4, 'GARAGE SANS NCC', 'TEE', null, null, null, null, null, null, null, null],
            [5, 'DELTA DOUBLON', 'RNI', '2601234A', null, null, null, null, null, null, null],
            [6, null, null, null, null, null, null, null, null, null, null],
            [7, 'EPSILON DEJA CLIENT', 'RNI', '1801010E', null, null, null, null, null, null, null],
        ]);
        $this->highlight($sheet, 'B4', 'FFFF00');
        $this->highlight($sheet, 'B5', 'FFC000');

        $prospects = $spreadsheet->createSheet()->setTitle('PROSPECT');
        $this->fillRows($prospects, 1, [['Nom & Prénoms', 'Ncc'], ['PROSPECT SA', '9999Z']]);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.importOrganization'), ['file' => $this->upload($spreadsheet)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.organizations.import'));

        $report = session('importReport');
        $this->assertSame([3, 2, 1, 1], [$report['created'], $report['permanent'], $report['occasional'], $report['inactive']]);
        $this->assertSame([
            ['line' => 7, 'name' => 'GARAGE SANS NCC', 'reasons' => ['NCC manquant.']],
            ['line' => 8, 'name' => 'DELTA DOUBLON', 'reasons' => ['Ce NCC figure déjà à la ligne 4 du fichier.']],
            ['line' => 10, 'name' => 'EPSILON DEJA CLIENT', 'reasons' => ['Ce NCC est déjà enregistré.']],
        ], $report['rejected']);
        $this->assertEqualsCanonicalizing([
            'Régime « RS employeur » non reconnu : laissé vide.',
            'E-mail « pas-un-email » non valide : laissé vide.',
            'La date de début d\'activité (31/12/2099) est dans le futur : laissée vide.',
        ], array_column($report['warnings'], 'message'));

        $alpha = Organization::with('contract')->where('name', 'ALPHA NEGOCE')->sole();
        $this->assertSame('2601234A', $alpha->tax_number);
        $this->assertSame('SARL', $alpha->legal_form);
        $this->assertSame('CI-ABJ-2020-B-1234', $alpha->registration_number);
        $this->assertSame('0700000001 / 0500000002', $alpha->phone);
        $this->assertSame('2020-03-15', $alpha->activity_started_on->toDateString());
        $this->assertSame('RSI', $alpha->tax_regime);
        $this->assertTrue($alpha->is_active);
        $this->assertSame($this->administrator->id, $alpha->created_by);
        $this->assertSame(Contract::OPEN_ENDED, $alpha->contract->type);
        $this->assertTrue($alpha->contract->starts_on->isToday());
        $this->assertNull($alpha->contract->ends_on);
        $this->assertSame($this->administrator->id, $alpha->contract->created_by);

        $beta = Organization::with('contract')->where('name', 'BETA SERVICES')->sole();
        $this->assertFalse($beta->is_active);
        $this->assertNull($beta->tax_regime);
        $this->assertSame(Contract::OPEN_ENDED, $beta->contract->type);

        $gamma = Organization::with('contract')->where('name', 'GAMMA TRANSPORT')->sole();
        $this->assertSame('Personne physique', $gamma->legal_form);
        $this->assertNull($gamma->email);
        $this->assertNull($gamma->activity_started_on);
        $this->assertSame(Contract::CONSULTING, $gamma->contract->type);
        $this->assertNull($gamma->contract->ends_on);

        $this->assertDatabaseMissing('organizations', ['name' => 'PROSPECT SA']);
        $this->assertDatabaseMissing('organizations', ['name' => 'GARAGE SANS NCC']);
        $this->assertDatabaseMissing('organizations', ['name' => 'DELTA DOUBLON']);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.organizations.import'))
            ->assertOk()
            ->assertSee('Lignes écartées')
            ->assertSee('GARAGE SANS NCC')
            ->assertSee('Ce NCC figure déjà à la ligne 4 du fichier.');
    }

    public function test_the_client_type_column_is_used_when_filled_and_csv_files_are_accepted(): void
    {
        $csv = UploadedFile::fake()->createWithContent('clients.csv', "Nom & Prénoms,Ncc,Type client\nZETA CONSEIL,1111Z,Permanent\nETA BTP,2222Y,Occasionnel\n");

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.importOrganization'), ['file' => $csv])
            ->assertSessionHasNoErrors();

        $this->assertSame(Contract::OPEN_ENDED, Organization::where('name', 'ZETA CONSEIL')->sole()->contract->type);
        $this->assertSame(Contract::CONSULTING, Organization::where('name', 'ETA BTP')->sole()->contract->type);
    }

    public function test_a_file_without_the_expected_headings_or_in_another_format_is_refused(): void
    {
        $spreadsheet = new Spreadsheet;
        $this->fillRows($spreadsheet->getActiveSheet(), 1, [['Client', 'Montant'], ['OMEGA', 1000]]);

        $this->actingAs($this->administrator, 'cabinet')
            ->from(route('cabinet.organizations.import'))
            ->post(route('cabinet.organizations.importOrganization'), ['file' => $this->upload($spreadsheet)])
            ->assertRedirect(route('cabinet.organizations.import'))
            ->assertSessionHasErrors(['file' => 'Les en-têtes « Nom & Prénoms » et « Ncc » sont introuvables dans la première feuille du fichier.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.importOrganization'), ['file' => UploadedFile::fake()->create('clients.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['file' => 'Le fichier doit être au format .xlsx, .xls ou .csv.']);

        $this->assertDatabaseMissing('organizations', ['name' => 'OMEGA']);
    }

    public function test_a_collaborator_who_cannot_create_organizations_cannot_import(): void
    {
        $secretary = User::factory()->withRole('secretaire')->create();

        $this->actingAs($secretary, 'cabinet')
            ->post(route('cabinet.organizations.importOrganization'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', "Nom & Prénoms,Ncc\nZETA CONSEIL,1111Z\n"),
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('organizations', ['name' => 'ZETA CONSEIL']);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function fillRows(Worksheet $sheet, int $firstRow, array $rows): void
    {
        foreach ($rows as $offset => $cells) {
            foreach ($cells as $column => $value) {
                if ($value !== null) {
                    $sheet->setCellValue([$column + 1, $firstRow + $offset], $value);
                }
            }
        }
    }

    private function highlight(Worksheet $sheet, string $cell, string $color): void
    {
        $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
    }

    private function upload(Spreadsheet $spreadsheet): UploadedFile
    {
        $basePath = tempnam(sys_get_temp_dir(), 'import');
        $path = $basePath.'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $this->beforeApplicationDestroyed(function () use ($basePath, $path): void {
            @unlink($path);
            @unlink($basePath);
        });

        return new UploadedFile($path, 'clients.xlsx', null, null, true);
    }
}
