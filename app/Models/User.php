<?php
namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable implements FilamentUser
{
    use Notifiable;
    protected $fillable = ['name', 'email', 'password', 'google_id', 'phone', 'primary_address'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_hashes', 'two_factor_last_step'];
    protected $casts = ['is_admin' => 'boolean', 'password' => 'hashed', 'two_factor_secret' => 'encrypted',
        'two_factor_recovery_hashes' => 'array', 'two_factor_last_step' => 'integer'];

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin;
    }

    public function hasCompleteCustomerProfile(): bool
    {
        return filled($this->name) && filled($this->phone) && filled($this->primary_address);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function primaryAddress(): ?CustomerAddress
    {
        return $this->addresses()->where('is_primary', true)->first();
    }
}
