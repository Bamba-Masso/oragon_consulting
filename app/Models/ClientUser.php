<?php

namespace App\Models;

use App\Mail\PasswordResetLink;
use App\Models\Concerns\HasProfileIdentity;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\ClientUserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Traits\HasRoles;

/**
 * Utilisateur du portail client, rattaché à une organisation cliente (guard « client »).
 */
#[Fillable(['organization_id', 'username', 'first_name', 'last_name', 'email', 'password', 'phone', 'address', 'job_title', 'avatar_path', 'is_active', 'created_by', 'updated_by'])]
#[Hidden(['password', 'remember_token'])]
class ClientUser extends Authenticatable
{
    /** @use HasFactory<ClientUserFactory> */
    use HasFactory, HasProfileIdentity, HasRoles, HasUuids, Notifiable, RecordsActivity, SoftDeletes;

    /**
     * Guard d'authentification du portail client (config/auth.php).
     */
    public const GUARD = 'client';

    /**
     * Guard utilisé par spatie/laravel-permission pour les rôles et permissions.
     */
    protected string $guard_name = self::GUARD;

    /**
     * Nom de l'utilisateur du portail dans le journal d'audit.
     */
    public function activityLabel(): string
    {
        return $this->full_name;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Collaborateur du cabinet qui a créé le compte.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Le compte ouvre l'espace client s'il est actif, que son organisation l'est aussi et que son contrat court encore.
     */
    public function canAccessClientSpace(): bool
    {
        return $this->is_active && (bool) $this->organization?->canAccessClientSpace();
    }

    /**
     * Message affiché quand l'organisation n'a plus d'accès libre pour un compte actif de plus.
     */
    public static function limitReachedMessage(Organization $organization): string
    {
        return "{$organization->name} a atteint sa limite de {$organization->max_client_users} accès actifs à l'espace client. "
            .'Désactivez un autre compte ou augmentez la limite sur la fiche de l\'organisation.';
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Envoie le lien « Mot de passe oublié » avec l'e-mail du cabinet (et non la notification anglaise de Laravel).
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        Mail::to($this->email, $this->full_name)->send(new PasswordResetLink($this, $token));
    }
}
