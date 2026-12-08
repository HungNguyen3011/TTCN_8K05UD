<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('baocaovipham')
            && Schema::hasColumn('baocaovipham', 'NGAYXULY')
            && Schema::hasColumn('baocaovipham', 'GHICHUXULY')) {
            Schema::table('baocaovipham', function (Blueprint $table): void {
                $table->dropColumn(['NGAYXULY', 'GHICHUXULY']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('baocaovipham')
            && ! Schema::hasColumn('baocaovipham', 'NGAYXULY')
            && ! Schema::hasColumn('baocaovipham', 'GHICHUXULY')) {
            Schema::table('baocaovipham', function (Blueprint $table): void {
                $table->dateTime('NGAYXULY')->nullable();
                $table->text('GHICHUXULY')->nullable();
            });
        }
    }
};
