<?php

namespace App\Models;

use Database\Factories\CropFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'scientific_name', 'description', 'default_dry_threshold', 'default_wet_threshold'])]
class Crop extends Model
{
    /** @use HasFactory<CropFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_dry_threshold' => 'float',
            'default_wet_threshold' => 'float',
        ];
    }

    /**
     * @return HasMany<LocationCrop, $this>
     */
    public function plantings(): HasMany
    {
        return $this->hasMany(LocationCrop::class);
    }
}
