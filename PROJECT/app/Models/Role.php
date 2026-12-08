<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $table = 'vaitro';

    protected $primaryKey = 'MAVAITRO';

    public $timestamps = false;

    protected $fillable = ['TENVAITRO', 'MOTA'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'nguoidung_vaitro', 'MAVAITRO', 'MANGUOIDUNG')
            ->withPivot(['MANGANVAITRO', 'NGUOIGAN', 'NGUOIGO', 'TRANGTHAI', 'NGAYGAN', 'NGAYGO']);
    }
}
