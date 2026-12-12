<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'nguoidung';

    protected $primaryKey = 'MANGUOIDUNG';

    public const CREATED_AT = 'NGAYTAO';

    public const UPDATED_AT = 'NGAYCAPNHAT';

    protected $fillable = ['HOTEN', 'EMAIL', 'MATKHAU', 'ANHDAIDIEN', 'TRANGTHAI'];

    protected $hidden = ['MATKHAU', 'remember_token'];

    public function getAuthPasswordName(): string
    {
        return 'MATKHAU';
    }

    protected function casts(): array
    {
        return ['MATKHAU' => 'hashed', 'NGAYXACTHUC' => 'datetime'];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'nguoidung_vaitro', 'MANGUOIDUNG', 'MAVAITRO')
            ->wherePivot('TRANGTHAI', 'ACTIVE')
            ->withPivot(['MANGANVAITRO', 'NGUOIGAN', 'NGUOIGO', 'TRANGTHAI', 'NGAYGAN', 'NGAYGO']);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('TENVAITRO', strtolower($role))->exists();
    }
}
