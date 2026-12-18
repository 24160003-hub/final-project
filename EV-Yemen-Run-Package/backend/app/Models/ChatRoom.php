<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatRoom extends Model
{
    protected $table = 'chat_rooms';

    protected $primaryKey = 'room_id';

    public $timestamps = false;

    protected $fillable = [
        'sender_type',
        'creation_date',
        'customer_id',
        'dealer_id',
    ];

    protected $casts = [
        'creation_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'user_id');
    }

    public function carDealer(): BelongsTo
    {
        return $this->belongsTo(CarDealer::class, 'dealer_id', 'user_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'room_id', 'room_id');
    }
}
