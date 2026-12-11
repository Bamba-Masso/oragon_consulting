<?php

namespace App\Imports;

use App\Models\Contract;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithColumnLimit;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithReadFilter;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * Import des organisations depuis la base clients du cabinet (première feuille du classeur).
 *
 * Les lignes de titre au-dessus des en-têtes sont ignorées. Chaque ligne valide crée une organisation et son contrat :
 * client permanent → CDI, client occasionnel → consultance sans date de fin, à partir du jour de l'import.
 * Une ligne en erreur est écartée sans bloquer les autres ; le rapport liste les lignes écartées et les avertissements.
 */
class OrganizationImport implements ToCollection, WithColumnLimit, WithEvents, WithMultipleSheets, WithReadFilter
{
    /**
     * Nombre de lignes et de colonnes lues au plus : le reste de la feuille (mise en forme jusqu'à la dernière colonne) est ignoré.
     */
    public const MAX_ROWS = 1000;

    public const LAST_COLUMN = 'Z';

    /**
     * Lignes parcourues pour trouver celle des en-têtes.
     */
    private const HEADER_SEARCH_ROWS = 30;

    /**
     * Couleurs de remplissage du nom qui désignent un client permanent : jaune et orange.
     *
     * @var list<string>
     */
    public const PERMANENT_COLORS = ['FFFF00', 'FFC000'];

    /**
     * Colonnes du modèle, dans l'ordre de la base clients : en-tête => libellé, caractère obligatoire et format.
     *
     * @var array<string, array{label: string, required: string, format: string}>
     */
    public const COLUMNS = [
        'Nom & Prénoms' => ['label' => 'Raison sociale ou nom du client', 'required' => 'Oui', 'format' => 'Texte ; une ligne sans nom est ignorée'],
        'Regime' => ['label' => 'Régime d\'imposition', 'required' => 'Non', 'format' => 'RNI, RSI, RME ou TEE'],
        'Ncc' => ['label' => 'Numéro de compte contribuable', 'required' => 'Oui', 'format' => 'Unique : un NCC déjà enregistré est écarté'],
        'Nat.Juridique' => ['label' => 'Forme juridique', 'required' => 'Non', 'format' => 'SARL, SARLU, SAS, SA, EI, EURL ou Personne physique (sigle ou nom complet)'],
        'Rccm' => ['label' => 'Numéro RCCM', 'required' => 'Non', 'format' => 'Unique ; la mention « du JJ-MM-AAAA » est retirée'],
        'Cdi' => ['label' => 'Centre des impôts', 'required' => 'Non', 'format' => 'Texte'],
        'Contact' => ['label' => 'Téléphone', 'required' => 'Non', 'format' => 'Un ou plusieurs numéros, 30 caractères au plus'],
        'E-mail' => ['label' => 'E-mail', 'required' => 'Non', 'format' => 'Adresse e-mail valide'],
        'Adresse' => ['label' => 'Adresse', 'required' => 'Non', 'format' => 'Texte'],
        'Ville' => ['label' => 'Ville', 'required' => 'Non', 'format' => 'Texte'],
        'Date début activité' => ['label' => 'Date de début d\'activité', 'required' => 'Non', 'format' => 'Date (JJ/MM/AAAA), pas dans le futur'],
        'NTD' => ['label' => 'Numéro télédéclarant', 'required' => 'Non', 'format' => '50 caractères au plus'],
        'Activité' => ['label' => 'Activité', 'required' => 'Non', 'format' => 'Texte'],
        'Code activité' => ['label' => 'Code activité', 'required' => 'Non', 'format' => '50 caractères au plus'],
        'Poste Cptble' => ['label' => 'Poste comptable', 'required' => 'Non', 'format' => 'Texte'],
        'Date dernière déclaration' => ['label' => 'Date de la dernière déclaration', 'required' => 'Non', 'format' => 'Date (JJ/MM/AAAA), pas dans le futur'],
        'Type client' => ['label' => 'Type de client', 'required' => 'Non', 'format' => 'Permanent ou Occasionnel ; vide : déduit de la couleur du nom'],
        'Situation' => ['label' => 'Situation', 'required' => 'Non', 'format' => '« Cessation » ou « Fermeture » : organisation importée désactivée'],
    ];

    /**
     * Lignes d'exemple du modèle ; « highlighted » : nom surligné en jaune dans le fichier.
     *
     * @var list<array{highlighted: bool, values: array<string, string>}>
     */
    public const EXAMPLE_ROWS = [
        [
            'highlighted' => true,
            'values' => [
                'Nom & Prénoms' => 'ALPHA NEGOCE', 'Regime' => 'RSI', 'Ncc' => '2601234A', 'Nat.Juridique' => 'SARL',
                'Rccm' => 'CI-ABJ-2026-B-01234 du 15-03-2020', 'Cdi' => 'Cocody', 'Contact' => '07 00 00 00 01', 'E-mail' => 'contact@alphanegoce.ci',
                'Adresse' => 'Rue des Jardins', 'Ville' => 'Abidjan', 'Date début activité' => '15/03/2020', 'NTD' => '123456',
                'Activité' => 'Commerce général', 'Code activité' => '4690', 'Poste Cptble' => 'Recette de Cocody',
                'Date dernière déclaration' => '15/11/2026', 'Type client' => '', 'Situation' => 'En activité',
            ],
        ],
        [
            'highlighted' => false,
            'values' => [
                'Nom & Prénoms' => 'KOUASSI YAO', 'Regime' => 'TEE', 'Ncc' => '2505678B', 'Nat.Juridique' => 'Personne physique',
                'Rccm' => '', 'Cdi' => '', 'Contact' => '05 00 00 00 02', 'E-mail' => '', 'Adresse' => '', 'Ville' => 'Bouaké',
                'Date début activité' => '', 'NTD' => '', 'Activité' => 'Transport', 'Code activité' => '', 'Poste Cptble' => '',
                'Date dernière déclaration' => '', 'Type client' => 'Occasionnel', 'Situation' => '',
            ],
        ],
        [
            'highlighted' => false,
            'values' => [
                'Nom & Prénoms' => 'BETA SERVICES', 'Regime' => 'RNI', 'Ncc' => '1809012C', 'Nat.Juridique' => 'SA',
                'Rccm' => 'CI-ABJ-2018-B-09012', 'Cdi' => '', 'Contact' => '', 'E-mail' => '', 'Adresse' => '', 'Ville' => 'Abidjan',
                'Date début activité' => '', 'NTD' => '', 'Activité' => '', 'Code activité' => '', 'Poste Cptble' => '',
                'Date dernière déclaration' => '', 'Type client' => 'Permanent', 'Situation' => 'Cessation',
            ],
        ],
    ];

    /**
     * En-têtes reconnus, une fois normalisés (sans accent, espace ni ponctuation) => champ.
     *
     * @var array<string, string>
     */
    private const HEADER_ALIASES = [
        'nomprenoms' => 'name', 'nometprenoms' => 'name', 'nomprenom' => 'name', 'raisonsociale' => 'name', 'nom' => 'name',
        'regime' => 'tax_regime', 'regimedimposition' => 'tax_regime', 'regimeimposition' => 'tax_regime',
        'ncc' => 'tax_number', 'numerodecomptecontribuable' => 'tax_number', 'comptecontribuable' => 'tax_number',
        'natjuridique' => 'legal_form', 'naturejuridique' => 'legal_form', 'formejuridique' => 'legal_form',
        'rccm' => 'registration_number', 'numerorccm' => 'registration_number',
        'cdi' => 'tax_office', 'centredesimpots' => 'tax_office', 'centreimpots' => 'tax_office',
        'contact' => 'phone', 'contacts' => 'phone', 'telephone' => 'phone',
        'email' => 'email', 'mail' => 'email',
        'adresse' => 'address',
        'ville' => 'city',
        'datedebutactivite' => 'activity_started_on', 'debutactivite' => 'activity_started_on',
        'ntd' => 'teledeclarant_number', 'numeroteledeclarant' => 'teledeclarant_number',
        'activite' => 'activity',
        'codeactivite' => 'activity_code',
        'postecptble' => 'accounting_post', 'postecomptable' => 'accounting_post',
        'datedernieredeclaration' => 'last_declaration_on', 'dernieredeclaration' => 'last_declaration_on',
        'typeclient' => 'client_type', 'typedeclient' => 'client_type',
        'situation' => 'situation',
    ];

    /**
     * Formes juridiques écrites en toutes lettres, une fois normalisées => forme enregistrée.
     *
     * @var array<string, string>
     */
    private const LEGAL_FORM_ALIASES = [
        'societearesponsabilitelimitee' => 'SARL',
        'societeunipersonnellearesponsabilitelimitee' => 'SARLU',
        'societearesponsabilitelimiteeunipersonnelle' => 'SARLU',
        'societeparactionssimplifiee' => 'SAS',
        'societeparactionsimplifiee' => 'SAS',
        'societeanonyme' => 'SA',
        'entrepriseindividuelle' => 'EI',
        'entrepriseunipersonnellearesponsabilitelimitee' => 'EURL',
        'pp' => 'Personne physique',
    ];

    private ?Worksheet $worksheet = null;

    /**
     * @var array{error: ?string, created: int, permanent: int, occasional: int, inactive: int, rejected: list<array{line: int, name: string, reasons: list<string>}>, warnings: list<array{line: int, name: string, message: string}>}
     */
    private array $report = [
        'error' => null,
        'created' => 0,
        'permanent' => 0,
        'occasional' => 0,
        'inactive' => 0,
        'rejected' => [],
        'warnings' => [],
    ];

    /**
     * NCC et RCCM déjà rencontrés dans le fichier, pour écarter les doublons.
     *
     * @var array<string, array<string, int>>
     */
    private array $seenIdentifiers = ['tax_number' => [], 'registration_number' => []];

    public function __construct(private User $author) {}

    /**
     * Seule la première feuille est importée.
     *
     * @return array<int, $this>
     */
    public function sheets(): array
    {
        return [0 => $this];
    }

    public function endColumn(): string
    {
        return self::LAST_COLUMN;
    }

    public function readFilter(): IReadFilter
    {
        return new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= OrganizationImport::MAX_ROWS
                    && Coordinate::columnIndexFromString($columnAddress) <= Coordinate::columnIndexFromString(OrganizationImport::LAST_COLUMN);
            }
        };
    }

    /**
     * La feuille est gardée pour lire la couleur des noms.
     *
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event): void {
                $this->worksheet = $event->getSheet()->getDelegate();
            },
        ];
    }

    /**
     * @param  Collection<int, Collection<int, mixed>>  $collection
     */
    public function collection(Collection $collection): void
    {
        $header = $this->findHeader($collection);

        if ($header === null) {
            $this->report['error'] = 'Les en-têtes « Nom & Prénoms » et « Ncc » sont introuvables dans la première feuille du fichier.';

            return;
        }

        [$headerIndex, $columns] = $header;

        foreach ($collection->slice($headerIndex + 1) as $index => $cells) {
            $this->importRow($index + 1, $cells, $columns);
        }
    }

    /**
     * @return array{error: ?string, created: int, permanent: int, occasional: int, inactive: int, rejected: list<array{line: int, name: string, reasons: list<string>}>, warnings: list<array{line: int, name: string, message: string}>}
     */
    public function report(): array
    {
        return $this->report;
    }

    /**
     * Ligne des en-têtes (index dans la collection) et position de chaque champ reconnu.
     *
     * @param  Collection<int, Collection<int, mixed>>  $collection
     * @return array{0: int, 1: array<string, int>}|null
     */
    private function findHeader(Collection $collection): ?array
    {
        foreach ($collection->take(self::HEADER_SEARCH_ROWS) as $index => $cells) {
            $columns = [];

            foreach ($cells as $position => $cell) {
                $field = self::HEADER_ALIASES[$this->normalize($cell)] ?? null;

                if ($field !== null && ! array_key_exists($field, $columns)) {
                    $columns[$field] = $position;
                }
            }

            if (isset($columns['name'], $columns['tax_number'])) {
                return [$index, $columns];
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, mixed>  $cells
     * @param  array<string, int>  $columns
     */
    private function importRow(int $line, Collection $cells, array $columns): void
    {
        $raw = fn (string $field): mixed => array_key_exists($field, $columns) ? $cells->get($columns[$field]) : null;
        $name = $this->text($raw('name'));

        if ($name === null) {
            return;
        }

        $warnings = [];
        $warn = function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        };

        $attributes = [
            'name' => $name,
            'legal_form' => $this->legalForm($this->text($raw('legal_form')), $warn),
            'registration_number' => $this->registrationNumber($this->text($raw('registration_number'))),
            'tax_number' => $this->taxNumber($this->text($raw('tax_number'))),
            'email' => $this->email($this->text($raw('email')), $warn),
            'phone' => $this->phone($raw('phone'), $warn),
            'address' => $this->text($raw('address')),
            'city' => $this->text($raw('city')),
            'tax_regime' => $this->taxRegime($this->text($raw('tax_regime')), $warn),
            'tax_office' => $this->text($raw('tax_office')),
            'teledeclarant_number' => $this->text($raw('teledeclarant_number')),
            'accounting_post' => $this->text($raw('accounting_post')),
            'activity' => $this->text($raw('activity')),
            'activity_code' => $this->text($raw('activity_code')),
            'activity_started_on' => $this->pastDate($raw('activity_started_on'), 'date de début d\'activité', $warn),
            'last_declaration_on' => $this->pastDate($raw('last_declaration_on'), 'date de la dernière déclaration', $warn),
        ];

        $reasons = $this->rejectionReasons($attributes);

        if ($reasons !== []) {
            $this->report['rejected'][] = ['line' => $line, 'name' => $name, 'reasons' => $reasons];

            return;
        }

        $isPermanent = $this->isPermanent($this->text($raw('client_type')), $line, $columns['name'], $warn);
        $isActive = ! Str::contains($this->normalize($raw('situation')), ['cessation', 'ferm']);

        $this->createOrganization($attributes, $isPermanent, $isActive);

        $this->seenIdentifiers['tax_number'][$attributes['tax_number']] = $line;

        if ($attributes['registration_number'] !== null) {
            $this->seenIdentifiers['registration_number'][$attributes['registration_number']] = $line;
        }

        $this->report['created']++;
        $this->report[$isPermanent ? 'permanent' : 'occasional']++;
        $this->report['inactive'] += $isActive ? 0 : 1;

        foreach ($warnings as $message) {
            $this->report['warnings'][] = ['line' => $line, 'name' => $name, 'message' => $message];
        }
    }

    /**
     * @param  array<string, string|null>  $attributes
     * @return list<string>
     */
    private function rejectionReasons(array $attributes): array
    {
        $fileDuplicates = [];

        foreach (['tax_number' => 'Ce NCC', 'registration_number' => 'Ce numéro RCCM'] as $field => $label) {
            $firstLine = $this->seenIdentifiers[$field][$attributes[$field] ?? ''] ?? null;

            if ($firstLine !== null) {
                $fileDuplicates[$field] = "{$label} figure déjà à la ligne {$firstLine} du fichier.";
            }
        }

        // Un doublon du fichier est signalé comme tel, et non comme une organisation déjà enregistrée.
        $uniqueRule = fn (string $field): array => array_key_exists($field, $fileDuplicates) ? [] : [Rule::unique(Organization::class)];

        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'tax_number' => ['required', 'string', 'max:255', ...$uniqueRule('tax_number')],
            'registration_number' => ['nullable', 'string', 'max:255', ...$uniqueRule('registration_number')],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'tax_office' => ['nullable', 'string', 'max:255'],
            'teledeclarant_number' => ['nullable', 'string', 'max:50'],
            'accounting_post' => ['nullable', 'string', 'max:255'],
            'activity' => ['nullable', 'string', 'max:255'],
            'activity_code' => ['nullable', 'string', 'max:50'],
        ], [
            'tax_number.required' => 'NCC manquant.',
            'tax_number.unique' => 'Ce NCC est déjà enregistré.',
            'registration_number.unique' => 'Ce numéro RCCM est déjà enregistré.',
            'max' => 'Le champ « :attribute » dépasse :max caractères.',
        ], [
            'name' => 'nom',
            'tax_number' => 'NCC',
            'registration_number' => 'RCCM',
            'address' => 'adresse',
            'city' => 'ville',
            'tax_office' => 'centre des impôts',
            'teledeclarant_number' => 'NTD',
            'accounting_post' => 'poste comptable',
            'activity' => 'activité',
            'activity_code' => 'code activité',
        ]);

        return [...$validator->errors()->all(), ...array_values($fileDuplicates)];
    }

    /**
     * @param  array<string, string|null>  $attributes
     */
    private function createOrganization(array $attributes, bool $isPermanent, bool $isActive): void
    {
        DB::transaction(function () use ($attributes, $isPermanent, $isActive): void {
            $organization = new Organization([
                ...$attributes,
                'is_active' => $isActive,
                'max_client_users' => Organization::DEFAULT_MAX_CLIENT_USERS,
            ]);
            $organization->created_by = $this->author->id;
            $organization->updated_by = $this->author->id;
            $organization->save();

            $contract = $organization->contract()->make([
                'type' => $isPermanent ? Contract::OPEN_ENDED : Contract::CONSULTING,
                'starts_on' => today(),
                'ends_on' => null,
            ]);
            $contract->created_by = $this->author->id;
            $contract->updated_by = $this->author->id;
            $contract->save();
        });
    }

    /**
     * Colonne « Type client » si elle est remplie, sinon couleur de remplissage du nom.
     */
    private function isPermanent(?string $clientType, int $line, int $nameColumn, Closure $warn): bool
    {
        $type = $this->normalize($clientType);

        if (Str::startsWith($type, 'perm')) {
            return true;
        }

        if (Str::startsWith($type, ['occ', 'temp'])) {
            return false;
        }

        if ($clientType !== null) {
            $warn("Type client « {$clientType} » non reconnu : déduit de la couleur du nom.");
        }

        $fill = $this->worksheet?->getStyle(Coordinate::stringFromColumnIndex($nameColumn + 1).$line)->getFill();

        return $fill !== null
            && $fill->getFillType() !== null
            && $fill->getFillType() !== Fill::FILL_NONE
            && in_array(strtoupper($fill->getStartColor()->getRGB()), self::PERMANENT_COLORS, true);
    }

    private function legalForm(?string $value, Closure $warn): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = $this->normalize($value);

        foreach (Organization::LEGAL_FORMS as $legalForm) {
            if ($this->normalize($legalForm) === $normalized) {
                return $legalForm;
            }
        }

        if (array_key_exists($normalized, self::LEGAL_FORM_ALIASES)) {
            return self::LEGAL_FORM_ALIASES[$normalized];
        }

        $warn("Forme juridique « {$value} » non reconnue : laissée vide.");

        return null;
    }

    private function taxRegime(?string $value, Closure $warn): ?string
    {
        if ($value === null) {
            return null;
        }

        foreach (Organization::TAX_REGIMES as $code => $label) {
            if (preg_match('/\b'.$code.'\b/i', $value) === 1 || $this->normalize($label) === $this->normalize($value)) {
                return $code;
            }
        }

        $warn("Régime « {$value} » non reconnu : laissé vide.");

        return null;
    }

    /**
     * Retire la mention « du JJ-MM-AAAA » qui suit le numéro RCCM.
     */
    private function registrationNumber(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $this->text(preg_replace('/\s+du\s+\d{1,2}[-\/.]\d{1,2}[-\/.]\d{2,4}\s*$/iu', '', $value));
    }

    private function taxNumber(?string $value): ?string
    {
        return $value === null ? null : Str::upper((string) preg_replace('/\s+/u', '', $value));
    }

    private function email(?string $value, Closure $warn): ?string
    {
        if ($value === null) {
            return null;
        }

        $addresses = preg_split('/[\s;,\/]+/u', Str::lower($value), -1, PREG_SPLIT_NO_EMPTY);
        $email = $addresses[0] ?? null;

        if ($email === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
            $warn("E-mail « {$value} » non valide : laissé vide.");

            return null;
        }

        if (count($addresses) > 1) {
            $warn("Plusieurs e-mails : seul « {$email} » est gardé.");
        }

        return $email;
    }

    /**
     * Les numéros écrits sur plusieurs lignes d'une cellule sont séparés par « / ».
     */
    private function phone(mixed $value, Closure $warn): ?string
    {
        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        $numbers = array_values(array_filter(array_map(
            fn (string $number): ?string => $this->text($number),
            preg_split('/[\r\n;]+/u', (string) $value),
        )));
        $phone = implode(' / ', $numbers);

        if (mb_strlen($phone) <= 30) {
            return $phone;
        }

        $first = Str::limit($numbers[0], 30, '');
        $warn("Contact trop long : seul « {$first} » est gardé.");

        return $first;
    }

    /**
     * Date d'une cellule (nombre de série Excel ou texte JJ/MM/AAAA), au format AAAA-MM-JJ ; vide si elle est illisible ou dans le futur.
     */
    private function pastDate(mixed $value, string $label, Closure $warn): ?string
    {
        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        $date = $this->date($value);

        if ($date === null) {
            $warn("La {$label} « {$text} » est illisible : laissée vide.");

            return null;
        }

        if ($date->isFuture()) {
            $warn("La {$label} ({$date->format('d/m/Y')}) est dans le futur : laissée vide.");

            return null;
        }

        return $date->toDateString();
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            try {
                return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->startOfDay();
            } catch (Throwable) {
                return null;
            }
        }

        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'd/m/y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, trim((string) $value));
            } catch (Throwable) {
                continue;
            }

            if ($date instanceof CarbonImmutable && $date->format($format) === trim((string) $value)) {
                return $date;
            }
        }

        return null;
    }

    /**
     * Texte de la cellule sans espaces superflus ; null si elle est vide.
     */
    private function text(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }

        if (is_float($value) && floor($value) === $value) {
            $value = number_format($value, 0, '', '');
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }

    /**
     * Minuscules sans accent, espace ni ponctuation : « Nom & Prénoms » → « nomprenoms ».
     */
    private function normalize(mixed $value): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii((string) $this->text($value))));
    }
}
