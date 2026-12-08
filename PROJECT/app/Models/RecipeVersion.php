<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeVersion extends Model
{
    protected $table = 'phienban_congthuc';

    protected $primaryKey = 'MAPHIENBAN';

    public const CREATED_AT = 'NGAYTAO';

    public const UPDATED_AT = 'NGAYCAPNHAT';

    protected $fillable = [
        'MACONGTHUC', 'NGUOISUADOI', 'SOVERSION', 'TENCONGTHUC', 'MADANHMUC',
        'MOTA', 'THOIGIANAU', 'DOKHO', 'HINHANH', 'TRANGTHAI', 'NGAYGUI',
        'NGAYQUYETDINH', 'LYDOTUCHOI',
    ];

    protected function casts(): array
    {
        return ['NGAYGUI' => 'datetime', 'NGAYQUYETDINH' => 'datetime'];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class, 'MACONGTHUC', 'MACONGTHUC');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'NGUOISUADOI', 'MANGUOIDUNG');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'MADANHMUC', 'MADANHMUC');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeVersionIngredient::class, 'MAPHIENBAN', 'MAPHIENBAN')->orderBy('THUTU');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RecipeVersionStep::class, 'MAPHIENBAN', 'MAPHIENBAN')->orderBy('THUTU');
    }
}
