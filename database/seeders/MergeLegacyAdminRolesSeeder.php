<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MergeLegacyAdminRolesSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')
            ->where('role', 'pumk_admin')
            ->update(['role' => 'admin']);
    }
}
