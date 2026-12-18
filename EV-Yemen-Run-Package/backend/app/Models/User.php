<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;    /**
     * phone is user-editable. user_type is intentionally excluded from
     * mass assignment so a request cannot choose its own account role.
     * Set user_type explicitly in trusted registration/admin code.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'status',
    ];

    public function isActive(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }

    public function isSuspended(): bool
    {
        return in_array($this->status, ['suspended', 'blocked', 'inactive'], true);
    }

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
        'otp_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'user_id', 'id');
    }

    public function carDealer(): HasOne
    {
        return $this->hasOne(CarDealer::class, 'user_id', 'id');
    }

    public function serviceProvider(): HasOne
    {
        return $this->hasOne(ServiceProvider::class, 'user_id', 'id');
    }

    public function verifiedUser(): HasOne
    {
        return $this->hasOne(VerifiedUser::class, 'user_id', 'id');
    }

    public function stationOwner(): HasOne
    {
        return $this->hasOne(StationOwner::class, 'user_id', 'id');
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'admin_id', 'id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->admin()->exists();
    }

    /**
     * Project notifications use the custom user_notifications pivot table.
     * Do not confuse this with Laravel's default database notifications
     * exposed by Notifiable::notifications().
     */
    public function projectNotifications(): BelongsToMany
    {
        return $this->belongsToMany(
            Notification::class,
            'user_notifications',
            'user_id',
            'notification_id',
            'id',
            'notification_id'
        );
    }
}
