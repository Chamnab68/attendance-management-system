<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('student')->after('email');   // admin|lecturer|student|staff
            $t->string('code', 30)->nullable()->unique()->after('role');   // student/staff ID
            $t->string('phone', 30)->nullable()->after('code');
            $t->string('department')->nullable()->after('phone');
            $t->string('device_hash', 64)->nullable()->after('department');
        });

        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name');
            $t->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();
            $t->string('room')->nullable();
            $t->string('schedule')->nullable();
            $t->string('semester')->nullable();
            $t->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['course_id', 'user_id']);
        });

        Schema::create('attendance_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedSmallInteger('late_after')->default(15);
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedSmallInteger('radius')->nullable();
            $t->boolean('is_open')->default(true);
            $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20);          // present|late|absent|permission
            $t->string('method', 10)->default('qr'); // qr|manual|auto
            $t->string('ip', 45)->nullable();
            $t->string('device_hash', 64)->nullable();
            $t->unsignedInteger('distance')->nullable();
            $t->string('note')->nullable();
            $t->dateTime('checked_at')->nullable();
            $t->timestamps();
            $t->unique(['session_id', 'user_id']);
        });

        Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            $t->date('date_from');
            $t->date('date_to');
            $t->text('reason');
            $t->string('status', 20)->default('pending'); // pending|approved|rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('staff_attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('work_date');
            $t->dateTime('check_in')->nullable();
            $t->dateTime('check_out')->nullable();
            $t->string('ip', 45)->nullable();
            $t->unique(['user_id', 'work_date']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->text('details')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'staff_attendances', 'leave_requests', 'attendances', 'attendance_sessions', 'enrollments', 'courses'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'code', 'phone', 'department', 'device_hash']));
    }
};
