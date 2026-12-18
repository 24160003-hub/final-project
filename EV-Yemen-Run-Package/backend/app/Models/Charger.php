<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The database table uses (station_id, charger_id) as a composite primary key.
 * Eloquent does not natively support composite primary keys. The overrides
 * below make instance updates, refresh/selects and deletes use both columns.
 * Use findByCompositeKey() instead of Model::find() for this model.
 */
class Charger extends Model
{
    protected $table = 'chargers';

    // Eloquent requires a scalar primary-key name; see the composite-key methods below.
    protected $primaryKey = 'station_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'station_id',
        'charger_id',
        'charger_capacity',
        'charger_type',
        'charger_status',
        'charger_code',
        'price_per_kwh',
        'tariff_currency',
    ];

    protected $casts = [
        'station_id' => 'integer',
        'charger_id' => 'integer',
        'charger_capacity' => 'decimal:2',
        'price_per_kwh' => 'decimal:2',
    ];

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id', 'station_id');
    }

    public static function findByCompositeKey(int $stationId, int $chargerId): ?self
    {
        return static::query()
            ->where('station_id', $stationId)
            ->where('charger_id', $chargerId)
            ->first();
    }

    protected function setKeysForSaveQuery($query)
    {
        return $this->setCompositeKeyConstraints($query);
    }

    protected function setKeysForSelectQuery($query)
    {
        return $this->setCompositeKeyConstraints($query);
    }

    protected function setCompositeKeyConstraints($query)
    {
        $stationId = $this->getOriginal('station_id') ?? $this->getAttribute('station_id');
        $chargerId = $this->getOriginal('charger_id') ?? $this->getAttribute('charger_id');

        return $query
            ->where('station_id', $stationId)
            ->where('charger_id', $chargerId);
    }
}
