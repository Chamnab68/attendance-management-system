<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->date('start_date')->nullable();
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedTinyInteger('total_weeks')->default(16);
        });

        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable();
        });

        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->unique(['course_id', 'week_number']);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'week_number']);
            $table->dropColumn('week_number');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'day_of_week', 'start_time', 'end_time', 'total_weeks']);
        });
    }
};
