<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Journal d'audit : enregistre la création, la modification (champs changés seulement),
 * la suppression et la restauration du modèle. Le module du journal est le nom de la table.
 * Le modèle fournit, avec activityLabel(), le nom affiché de l'élément concerné : il est
 * conservé dans l'entrée pour rester lisible après une suppression.
 */
trait RecordsActivity
{
    use LogsActivity;

    /**
     * Libellé de l'élément dans le journal (« OC-2026-0001 », « Aya Kouamé »…).
     */
    abstract public function activityLabel(): string;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->getTable())
            ->logAll()
            ->logExcept([...$this->activityIgnoredAttributes(), ...$this->getHidden()])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->properties = $activity->properties->put('label', $this->activityLabel());
    }

    /**
     * Champs techniques, fichiers et données sensibles : jamais journalisés.
     *
     * @return list<string>
     */
    protected function activityIgnoredAttributes(): array
    {
        return [
            'id', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by',
            'password', 'remember_token', 'email_verified_at', 'last_login_at',
            'avatar_path', 'signature_path', 'stamp_path', 'file_path', 'mime_type', 'file_size',
            'uploader_type', 'uploader_id', 'published_by', 'parent_document_id',
            'contract_id', 'depends_on_task_id', 'expiry_alert_days',
        ];
    }
}
