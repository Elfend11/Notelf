<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['schedules', 'tasks', 'notes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('course_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('courses')
                    ->nullOnDelete();
            });
        }

        // Backfill: setiap nama mata kuliah unik per user menjadi satu record courses.
        $now = now();

        foreach (['schedules', 'tasks', 'notes'] as $tableName) {
            $rows = DB::table($tableName)
                ->select('user_id', 'course_name')
                ->whereNotNull('course_name')
                ->where('course_name', '<>', '')
                ->distinct()
                ->get();

            foreach ($rows as $row) {
                $name = trim($row->course_name);

                $courseId = DB::table('courses')
                    ->where('user_id', $row->user_id)
                    ->where('name', $name)
                    ->value('id');

                if (! $courseId) {
                    $courseId = DB::table('courses')->insertGetId([
                        'user_id' => $row->user_id,
                        'name' => $name,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table($tableName)
                    ->where('user_id', $row->user_id)
                    ->where('course_name', $row->course_name)
                    ->whereNull('course_id')
                    ->update(['course_id' => $courseId]);
            }
        }
    }

    public function down(): void
    {
        foreach (['schedules', 'tasks', 'notes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('course_id');
            });
        }
    }
};
