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
            ['name' => 'Campus News', 'slug' => 'campus-news', 'description' => 'News and stories from around campus.'],
            ['name' => 'Features', 'slug' => 'features', 'description' => 'People, perspectives, and stories worth sharing.'],
            ['name' => 'Opinions', 'slug' => 'opinions', 'description' => 'Student voices and thoughtful commentary.'],
            ['name' => 'Sports', 'slug' => 'sports', 'description' => 'Coverage of student athletes and campus sports.'],
            ['name' => 'Literary', 'slug' => 'literary', 'description' => 'Poetry, fiction, and creative writing by students.'],
            ['name' => 'Comics', 'slug' => 'comics', 'description' => 'Illustrated stories and comics from the campus community.'],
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
