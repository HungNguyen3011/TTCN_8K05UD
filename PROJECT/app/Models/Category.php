<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'danhmuc';

    protected $primaryKey = 'MADANHMUC';

    public const CREATED_AT = 'NGAYTAO';

    public const UPDATED_AT = 'NGAYCAPNHAT';

    protected $fillable = ['TENDANHMUC', 'MOTA'];

    public function versions(): HasMany
    {
        return $this->hasMany(RecipeVersion::class, 'MADANHMUC', 'MADANHMUC');
    }
}
