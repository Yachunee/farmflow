<?php

namespace App\Models;

use Database\Factories\IrrigationRecommendationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'recommendation', 'reason', 'status'])]
class IrrigationRecommendation extends Model
{
    /** @use HasFactory<IrrigationRecommendationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<FarmLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(FarmLocation::class, 'location_id');
    }
}
