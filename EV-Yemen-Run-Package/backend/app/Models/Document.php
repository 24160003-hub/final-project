<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $table = 'documents';

    protected $primaryKey = 'document_id';

    public $timestamps = false;

    protected $fillable = [
        'document_type',
        'document_link',
        'original_name',
        'submission_date',
        'user_id',
    ];

    protected $casts = [
        'submission_date' => 'date',
    ];

    public function verifiedUser(): BelongsTo
    {
        return $this->belongsTo(
            VerifiedUser::class,
            'user_id',
            'user_id'
        );
    }
}
