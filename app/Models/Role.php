<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasUuids;

    /**
     * Libellés des rôles d'origine du cabinet (guard « cabinet »), dans l'ordre de présentation.
     * L'administrateur peut les renommer et créer d'autres rôles (colonne « label »).
     *
     * @var array<string, string>
     */
    public const CABINET_LABELS = [
        'secretaire' => 'Secrétaire',
        'comptable' => 'Comptable',
        'fiscaliste' => 'Fiscaliste',
        'financier' => 'Financier',
        'auditeur' => 'Contrôleur / auditeur',
        'manager' => 'Responsable de dossier',
        'direction' => 'Direction',
        'administrateur' => 'Administrateur',
    ];

    /**
     * Pôle métier correspondant à chaque rôle de production (les autres rôles n'ont pas de pôle).
     *
     * @var array<string, string>
     */
    public const POLES = [
        'secretaire' => 'Secrétariat',
        'comptable' => 'Comptabilité',
        'fiscaliste' => 'Fiscalité',
        'financier' => 'Finance',
        'auditeur' => 'Contrôle/Audit',
    ];

    /**
     * Nom affiché : celui choisi par l'administrateur, sinon le libellé d'origine.
     */
    public function displayLabel(): string
    {
        return $this->label ?? self::CABINET_LABELS[$this->name] ?? ucfirst($this->name);
    }

    /**
     * Rôles du cabinet (nom technique => nom affiché) : ceux d'origine dans leur ordre habituel, puis les rôles ajoutés.
     *
     * @return array<string, string>
     */
    public static function cabinetLabels(): array
    {
        return self::query()
            ->where('guard_name', User::GUARD)
            ->get()
            ->sortBy(fn (Role $role): array => $role->displayOrder())
            ->mapWithKeys(fn (Role $role): array => [$role->name => $role->displayLabel()])
            ->all();
    }

    /**
     * Clé de tri : rang du rôle d'origine, puis nom affiché.
     *
     * @return array{0: int, 1: string}
     */
    public function displayOrder(): array
    {
        $position = array_search($this->name, array_keys(self::CABINET_LABELS), true);

        return [$position === false ? PHP_INT_MAX : $position, Str::lower(Str::ascii($this->displayLabel()))];
    }

    /**
     * Nom technique libre pour un nouveau rôle du cabinet (« Assistant comptable » → « assistant-comptable »).
     */
    public static function generateName(string $label): string
    {
        $base = Str::slug($label) ?: 'role';
        $name = $base;

        for ($suffix = 2; self::query()->where('guard_name', User::GUARD)->where('name', $name)->exists(); $suffix++) {
            $name = "{$base}-{$suffix}";
        }

        return $name;
    }
}
