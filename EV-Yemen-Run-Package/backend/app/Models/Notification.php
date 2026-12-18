<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $primaryKey = 'notification_id';

    public $timestamps = false;

    protected $fillable = [
        'content',
        'notification_title',
        'notification_type',
        'notification_time',
    ];

    protected $casts = [
        'notification_time' => 'datetime',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'user_notifications',
            'notification_id',
            'user_id',
            'notification_id',
            'id'
        );
    }
}