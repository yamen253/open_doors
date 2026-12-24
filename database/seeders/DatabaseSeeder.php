<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        Admin::factory()->create([
            'name' => 'yamen',
            'email' => 'yamen@gmail.com',
            'password' => Hash::make('yamen123')
        ]);
        Admin::factory()->create([
            'name' => 'yazan',
            'email' => 'yazan@gmail.com',
            'password' => Hash::make('yazan123')
        ]);
        Admin::factory()->create([
            'name' => 'zein',
            'email' => 'zein@gmail.com',
            'password' => Hash::make('zein1234')
        ]);
        Admin::factory()->create([
            'name' => 'jawa',
            'email' => 'jawa@gmail.com',
            'password' => Hash::make('jawa1234')
        ]);
        Admin::factory()->create([
            'name' => 'yosef',
            'email' => 'yosef@gmail.com',
            'password' => Hash::make('yosef123')
        ]);

    }
}
