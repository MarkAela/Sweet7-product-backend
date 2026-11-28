<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('SWEET7_ADMIN_PASSWORD');

        if (empty($adminPassword)) {
            throw new \RuntimeException(
                'Please set SWEET7_ADMIN_PASSWORD in your .env file.'
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@sweet7.com'],
            [
                'name' => 'Sweet7 Administrator',
                'password' => $adminPassword,
                'role' => 'admin',
            ]
        );
    }
}
