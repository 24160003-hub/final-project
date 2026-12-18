<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $primaryKey = 'conversation_id';

    public $timestamps = false;

    protected $fillable = [
        'date_time',
        'status',
        'content',
        'sender_type',
        'room_id',
    ];

    protected $casts = [
        'date_time' => 'datetime',
    ];

    public function chatRoom(): BelongsTo
    {
        return $this->belongsTo(ChatRoom::class, 'room_id', 'room_id');
    }
}
