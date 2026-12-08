<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeVersionStep extends Model
{
    protected $table = 'phienban_buoc';

    protected $primaryKey = 'MAPHIENBANBUOC';

    public $timestamps = false;

    protected $fillable = ['MAPHIENBAN', 'THUTU', 'TIEUDE', 'NOIDUNG', 'HINHANH'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class, 'MAPHIENBAN', 'MAPHIENBAN');
    }
}
