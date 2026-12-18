<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityDocument extends Model
{
    protected $table = 'facility_documents';

    protected $primaryKey = 'facility_document_id';

    protected $fillable = [
        'facility_id',
        'document_type',
        'document_link',
        'original_name',
        'submission_date',
    ];

    protected $casts = [
        'submission_date' => 'date',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(
            Facility::class,
            'facility_id',
            'facility_id'
        );
    }
}
