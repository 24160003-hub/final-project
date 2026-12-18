<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Model
{
    protected $table = 'admins';

    protected $primaryKey = 'admin_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'admin_id',
        'permission_level',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id', 'id');
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class, 'admin_id', 'admin_id');
    }
}
