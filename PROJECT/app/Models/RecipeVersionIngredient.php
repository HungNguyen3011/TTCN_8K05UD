<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeVersionIngredient extends Model
{
    protected $table = 'phienban_nguyenlieu';

    protected $primaryKey = 'MAPHIENBANNGUYENLIEU';

    public $timestamps = false;

    protected $fillable = [
        'MAPHIENBAN', 'MANGUYENLIEU', 'TENNGUYENLIEU', 'THUTU', 'SOLUONG', 'DONVI', 'GHICHU',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class, 'MAPHIENBAN', 'MAPHIENBAN');
    }
}
