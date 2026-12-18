<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowroomDocument extends Model
{
    protected $table = 'showroom_documents';
    protected $primaryKey = 'showroom_document_id';
    public $timestamps = false;
    protected $fillable = ['showroom_id', 'document_type', 'file_path', 'original_name', 'created_at'];

    public function showroom(): BelongsTo
    {
        return $this->belongsTo(Showroom::class, 'showroom_id', 'showroom_id');
    }
}
