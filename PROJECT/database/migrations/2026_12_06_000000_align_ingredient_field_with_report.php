<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nguyenlieu')
            && Schema::hasColumn('nguyenlieu', 'TENGUYENLIEU')
            && ! Schema::hasColumn('nguyenlieu', 'TENNGUYENLIEU')) {
            Schema::table('nguyenlieu', function (Blueprint $table): void {
                $table->renameColumn('TENGUYENLIEU', 'TENNGUYENLIEU');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nguyenlieu')
            && Schema::hasColumn('nguyenlieu', 'TENNGUYENLIEU')
            && ! Schema::hasColumn('nguyenlieu', 'TENGUYENLIEU')) {
            Schema::table('nguyenlieu', function (Blueprint $table): void {
                $table->renameColumn('TENNGUYENLIEU', 'TENGUYENLIEU');
            });
        }
    }
};
