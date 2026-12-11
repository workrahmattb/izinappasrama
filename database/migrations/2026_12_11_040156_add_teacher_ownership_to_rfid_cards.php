<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')->nullable()->change();
            $table->foreignId('teacher_id')->nullable()->constrained();
        });

        Schema::table('scan_logs', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->constrained();
            $table->index(['teacher_id', 'id']);
        });
    }

    public function down(): void
    {
        if (DB::table('cards')->whereNull('member_id')->exists() || DB::table('scan_logs')->whereNotNull('teacher_id')->exists()) {
            throw new RuntimeException('Rollback would remove teacher RFID data.');
        }

        Schema::table('scan_logs', function (Blueprint $table) {
            $table->dropIndex(['teacher_id', 'id']);
            $table->dropConstrainedForeignId('teacher_id');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_id');
            $table->unsignedBigInteger('member_id')->nullable(false)->change();
        });
    }
};
