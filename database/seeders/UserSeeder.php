<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Administrator PN Yogyakarta
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Kepegawaian',
                'email' => 'admin@pn-yogyakarta.go.id',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // Operator Surat PN Yogyakarta
        User::updateOrCreate(
            ['username' => 'operator'],
            [
                'name' => 'Operator Subbag Kepegawaian',
                'email' => 'operator@pn-yogyakarta.go.id',
                'password' => Hash::make('password123'),
                'role' => 'operator',
            ]
        );
    }
}

