<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $table = 'nguyenlieu';

    protected $primaryKey = 'MANGUYENLIEU';

    public $timestamps = false;

    protected $fillable = ['TENNGUYENLIEU'];

    public function recipeLines(): HasMany
    {
        return $this->hasMany(RecipeVersionIngredient::class, 'MANGUYENLIEU', 'MANGUYENLIEU');
    }
}
