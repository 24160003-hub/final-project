<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class StationDocument extends Model
{
    protected $primaryKey = 'station_document_id';

    protected $fillable = [
        'station_id',
        'document_type',
        'document_name',
        'document_link',
        'review_status',
        'submission_date',
    ];

    protected $casts = [
        'submission_date' => 'date',
    ];

    protected $appends = ['document_url'];

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id', 'station_id');
    }

    public function getDocumentUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->document_link);
    }
}
