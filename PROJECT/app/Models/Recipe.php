<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $table = 'congthuc';

    protected $primaryKey = 'MACONGTHUC';

    public const CREATED_AT = 'NGAYTAO';

    public const UPDATED_AT = 'NGAYCAPNHAT';

    protected $fillable = ['MANGUOIDUNG', 'MAPHIENBANCONGKHAI'];

    public function publicVersion(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class, 'MAPHIENBANCONGKHAI', 'MAPHIENBAN');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RecipeVersion::class, 'MACONGTHUC', 'MACONGTHUC');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'MANGUOIDUNG', 'MANGUOIDUNG');
    }
}
