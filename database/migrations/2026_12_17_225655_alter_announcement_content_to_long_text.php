<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->longText('content')->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (DB::table('announcements')->whereNotNull('content')->cursor() as $announcement) {
            if (mb_strlen($announcement->content) > 255) {
                throw new RuntimeException('Cannot shorten announcement content to 255 characters while longer content exists.');
            }
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->string('content', 255)->nullable()->change();
        });
    }
};
