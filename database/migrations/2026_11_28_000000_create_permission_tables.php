<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dorms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('notes')->nullable();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dorm_id')->constrained();
            $table->string('member_code')->unique();
            $table->string('name');
            $table->string('class_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('member');
            $table->foreignId('member_id')->nullable()->unique()->constrained();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained();
            $table->string('uid', 64)->unique();
            $table->string('status')->default('active');
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('location')->nullable();
            $table->string('type');
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('requires_note')->default(false);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('leave_permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained();
            $table->foreignId('leave_type_id')->constrained();
            $table->text('note')->nullable();
            $table->dateTime('issued_at');
            $table->foreignId('issued_by')->constrained('users');
            $table->foreignId('issued_station_id')->constrained('stations');
            $table->date('return_due_date');
            $table->dateTime('valid_until');
            $table->string('status');
            $table->dateTime('exited_at')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('exit_station_id')->nullable()->constrained('stations');
            $table->foreignId('return_station_id')->nullable()->constrained('stations');
            $table->foreignId('exit_by')->nullable()->constrained('users');
            $table->foreignId('return_by')->nullable()->constrained('users');
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['member_id', 'status']);
            $table->index(['status', 'valid_until']);
            $table->index(['status', 'return_due_date']);
        });

        Schema::create('scan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->nullable()->constrained();
            $table->foreignId('member_id')->nullable()->constrained();
            $table->foreignId('station_id')->constrained();
            $table->foreignId('leave_permit_id')->nullable()->constrained();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('context');
            $table->string('uid', 64);
            $table->string('result');
            $table->string('reject_reason')->nullable();
            $table->dateTime('scanned_at')->index();
            $table->dateTime('decided_at')->nullable();
            $table->index(['station_id', 'uid', 'scanned_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->morphs('auditable');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at')->index();
        });

        foreach (['Sakit', 'Pulang', 'Berobat', 'Keperluan keluarga', 'Lainnya'] as $name) {
            DB::table('leave_types')->insert([
                'name' => $name, 'requires_note' => $name === 'Lainnya',
            ]);
        }
    }

    public function down(): void
    {
        foreach (['audit_logs', 'scan_logs', 'leave_permits', 'stations', 'leave_types', 'cards'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['member_id']);
            $table->dropUnique(['member_id']);
            $table->dropColumn(['member_id', 'role']);
        });

        Schema::dropIfExists('members');
        Schema::dropIfExists('dorms');
    }
};
