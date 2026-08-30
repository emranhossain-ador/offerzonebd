<?php

namespace Database\Seeders;

use App\Models\Operators;
use Illuminate\Database\Seeder;

class OperatorsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['name' => 'Grameenphone', 'slug' => 'gp', 'status' => 'active'],
            ['name' => 'Robi', 'slug' => 'robi', 'status' => 'active'],
            ['name' => 'Airtel', 'slug' => 'airtel', 'status' => 'active'],
            ['name' => 'Banglalink', 'slug' => 'bl', 'status' => 'active'],
            ['name' => 'Teletalk', 'slug' => 'teletalk', 'status' => 'active'],
        ];

        Operators::insert($data);
    }
}
