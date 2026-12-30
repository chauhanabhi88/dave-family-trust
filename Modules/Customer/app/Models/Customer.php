<?php

namespace Modules\Customer\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Modules\Customer\Contracts\LoginGate;
use Modules\Customer\Database\Factories\CustomerFactory;
use Modules\Customer\Emails\ResetPasswordMail;
use Modules\Customer\Support\LoginIdentifier;

class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'customer';

    protected $guard = 'customer';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'profile_picture',
        'email',
        'password',
        'email_verified_at',
        'contact_number',
        'is_new',
        'status',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'must_change_password' => 'integer',
    ];

    /** Whether the member must set a new password before using their account. */
    public function mustChangePassword(): bool
    {
        return (int) $this->must_change_password === (int) config('core.yes');
    }

    /**
     * Flag or clear the "set a new password at next login" requirement. Kept off $fillable so it
     * can never be set from request input; written here only.
     */
    public function setMustChangePassword(bool $required): void
    {
        $this->forceFill([
            'must_change_password' => $required ? (int) config('core.yes') : (int) config('core.no'),
        ])->save();
    }

    /** Every new account gets a username, however it was created. */
    protected static function booted(): void
    {
        static::created(function (self $customer) {
            if (! $customer->username) {
                $customer->forceFill(['username' => LoginIdentifier::usernameFor($customer->id, $customer->contact_number)])->saveQuietly();
            }
        });
    }

    /** The account a typed email address or username belongs to. */
    public function scopeWhereLogin($query, string $value): void
    {
        $query->where(LoginIdentifier::column($value), LoginIdentifier::normalize($value));
    }

    /**
     * First, middle and last name, skipping the empty ones.
     */
    public static function joinName(?string ...$parts): string
    {
        return implode(' ', array_filter(array_map(fn (?string $part) => trim((string) $part), $parts)));
    }

    public function getFullNameAttribute(): string
    {
        return self::joinName($this->first_name, $this->middle_name, $this->last_name);
    }

    /**
     * Name search. "First Last" still finds a member who has a middle name.
     *
     * @param  string  $pattern  the LIKE pattern, wildcards included
     * @param  string  $prefix  table or alias with its dot, e.g. "customer."
     */
    public static function whereNameLike($query, string $pattern, string $prefix = ''): void
    {
        $query->where(function ($names) use ($pattern, $prefix) {
            $names->whereRaw("CONCAT_WS(' ', {$prefix}first_name, NULLIF({$prefix}middle_name, ''), {$prefix}last_name) like ?", [$pattern])
                ->orWhereRaw("CONCAT_WS(' ', {$prefix}first_name, {$prefix}last_name) like ?", [$pattern]);
        });
    }

    /**
     * Passport password grant lookup: only members the login gate allows can get a token.
     */
    public function findForPassport(string $username): ?self
    {
        $customer = static::whereLogin($username)->first();

        return $customer && app(LoginGate::class)->allows($customer) ? $customer : null;
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordMail($token));
    }

    // Please Don't remove below Line
    // AppendFunctionHere

    public function address()
    {
        return $this->hasMany('Modules\Customer\Models\CustomerAddress', 'customer_id');
    }
}
