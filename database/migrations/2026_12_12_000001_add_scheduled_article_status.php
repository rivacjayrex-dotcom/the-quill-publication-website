<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('article_statuses')->insertOrIgnore([
            'slug' => 'scheduled',
            'name' => 'Scheduled',
        ]);
    }

    public function down(): void
    {
        DB::table('articles')
            ->where('status', 'scheduled')
            ->update(['status' => 'draft', 'published_at' => null]);

        DB::table('article_statuses')->where('slug', 'scheduled')->delete();
    }
};
