<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const REFERRAL_SOURCES = [
        'zoekmachine' => 'Zoekmachine (Google, Bing)',
        'ai_assistent' => 'AI-assistent (ChatGPT, Perplexity, Copilot)',
        'social_media' => 'Social media',
        'motorforum' => 'Motorforum of community',
        'vriend_bekende' => 'Via een vriend of bekende',
        'dealer_partner' => 'Via een dealer of partner',
        'anders' => 'Anders',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'weight_kg',
        'height_cm',
        'birthdate',
        'riding_style',
        'referral_source',
        'riding_experience_years',
        'license_category',
        'is_premium',
        'premium_until',
        'mollie_customer_id',
        'garage_mail',
        'plus_interest_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function garageMotors(): HasMany
    {
        return $this->hasMany(GarageMotor::class);
    }

    /**
     * Voornaam voor in een mail, met een spatie ervoor, of leeg. Registreren kan met elk e-mailadres, dus
     * zonder deze controle kon iemand via de naam een link of tekst in een mail van ons aan een ander zetten.
     */
    public function mailName(): string
    {
        $first = preg_split('/\s+/u', trim((string) $this->name))[0] ?? '';

        return preg_match("/^[\p{L}\p{M}'’\-]{1,30}$/u", $first) ? ' ' . $first : '';
    }

    public function isPremium(): bool
    {
        return (bool) $this->is_premium
            && ($this->premium_until === null || $this->premium_until->isFuture());
    }

    public function ensureGarageToken(): string
    {
        if (! $this->garage_token) {
            $this->garage_token = (string) Str::ulid();
            $this->save();
        }

        return $this->garage_token;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthdate' => 'date',
            'premium_until' => 'datetime',
            'is_premium' => 'boolean',
            'garage_mail' => 'boolean',
            'plus_interest_at' => 'datetime',
        ];
    }
}
