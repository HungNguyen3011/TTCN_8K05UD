<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class UserRole extends Pivot
{
    protected $table = 'nguoidung_vaitro';

    protected $primaryKey = 'MANGANVAITRO';

    public $incrementing = true;

    public $timestamps = false;

    protected $casts = ['NGAYGAN' => 'datetime', 'NGAYGO' => 'datetime'];

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'NGUOIGAN', 'MANGUOIDUNG');
    }
}
