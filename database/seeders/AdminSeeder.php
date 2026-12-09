<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * The first system admin. Change the password after the first sign-in.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => config('app.admin.email')], [
            'name' => config('app.admin.name'),
            'username' => 'محمد',
            'password' => config('app.admin.password'),
            'role_id' => Role::where('is_super', true)->value('id'),
            'is_active' => true,
        ]);
    }
}
