<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress')->default(0)->after('status');
            $table->timestamp('completed_at')->nullable()->after('progress');
        });

        // Status diperluas dari enum 2 nilai menjadi string 4 status:
        // belum, sedang, menunggu, selesai.
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('status', 20)->default('belum')->change();
        });

        DB::table('tasks')->where('status', 'selesai')->update([
            'progress' => 100,
            'completed_at' => DB::raw('updated_at'),
        ]);
    }

    public function down(): void
    {
        DB::table('tasks')->whereIn('status', ['sedang', 'menunggu'])->update(['status' => 'belum']);

        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('status', ['belum', 'selesai'])->default('belum')->change();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['progress', 'completed_at']);
        });
    }
};
