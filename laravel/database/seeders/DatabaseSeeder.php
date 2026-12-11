<?php

namespace Database\Seeders;

use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('user_roles')->upsert([
            ['slug' => 'admin', 'name' => 'Administrator'],
            ['slug' => 'editor', 'name' => 'Editor'],
            ['slug' => 'writer', 'name' => 'Writer'],
        ], ['slug'], ['name']);

        DB::table('article_statuses')->upsert([
            ['slug' => 'draft', 'name' => 'Draft'],
            ['slug' => 'review', 'name' => 'In review'],
            ['slug' => 'published', 'name' => 'Published'],
        ], ['slug'], ['name']);

        foreach ([
            ['name' => 'Campus', 'slug' => 'campus', 'description' => 'News and stories from around campus.'],
            ['name' => 'News', 'slug' => 'news', 'description' => 'The latest updates that matter to our community.'],
            ['name' => 'Features', 'slug' => 'features', 'description' => 'People, perspectives, and stories worth sharing.'],
            ['name' => 'Opinion', 'slug' => 'opinion', 'description' => 'Student voices and thoughtful commentary.'],
            ['name' => 'Arts & Culture', 'slug' => 'arts-culture', 'description' => 'Creative work and culture from our community.'],
            ['name' => 'Sports', 'slug' => 'sports', 'description' => 'Coverage of student athletes and campus sports.'],
        ] as $section) {
            Section::updateOrCreate(['slug' => $section['slug']], $section);
        }

        $email = env('QUILL_ADMIN_EMAIL');
        $password = env('QUILL_ADMIN_PASSWORD');

        if ($email && $password) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => env('QUILL_ADMIN_NAME', 'Quill Administrator'),
                    'password' => Hash::make($password),
                    'role' => 'admin',
                ]
            );
        }
    }
}
