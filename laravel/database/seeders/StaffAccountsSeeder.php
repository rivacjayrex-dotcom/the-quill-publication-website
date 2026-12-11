<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class StaffAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('quill.seed_password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set QUILL_SEED_PASSWORD before seeding newsroom accounts.');
        }

        foreach ([
            [
                'name' => 'Moderator',
                'email' => 'thequillpublication@online.htcgsc.edu.ph',
                'role' => 'moderator',
            ],
            [
                'name' => 'Editor-in-Chief',
                'email' => 'htc_editorinchief@online.htcgsc.edu.ph',
                'role' => 'editor-in-chief',
            ],
            [
                'name' => 'Associate Editor-in-Chief',
                'email' => 'htc_associateEic@online.htcgsc.edu.ph',
                'role' => 'associate-editor-in-chief',
            ],
            [
                'name' => 'Managing Editor',
                'email' => 'htc_managingeditor@online.htcgsc.edu.ph',
                'role' => 'managing-editor',
            ],
        ] as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $password,
                    'role' => $account['role'],
                ]
            );
        }
    }
}
