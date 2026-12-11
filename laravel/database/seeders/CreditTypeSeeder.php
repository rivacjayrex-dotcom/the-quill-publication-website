<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CreditTypeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('credit_types')->upsert([
            ['slug' => 'words-by', 'label' => 'Words by:', 'sort_order' => 1],
            ['slug' => 'photojournalists', 'label' => 'Photojournalist/s:', 'sort_order' => 2],
            ['slug' => 'layout-by', 'label' => 'Layout By:', 'sort_order' => 3],
            ['slug' => 'illustration-by', 'label' => 'Illustration By:', 'sort_order' => 4],
        ], ['slug'], ['label', 'sort_order']);
    }
}
