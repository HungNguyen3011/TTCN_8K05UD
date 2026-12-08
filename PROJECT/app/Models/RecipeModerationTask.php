<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeModerationTask extends Model
{
    protected $table = 'congvieckiemduyet';

    protected $primaryKey = 'MACONGVIEC';

    public const CREATED_AT = 'NGAYTAO';

    public const UPDATED_AT = 'NGAYCAPNHAT';

    protected $guarded = ['MACONGVIEC'];

    protected function casts(): array
    {
        return [
            'NGAYVAOHANGDOI' => 'datetime',
            'HANXULY' => 'datetime',
            'NGAYNHAN' => 'datetime',
            'NGAYHOANTHANH' => 'datetime',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class, 'MAPHIENBAN', 'MAPHIENBAN');
    }
}
