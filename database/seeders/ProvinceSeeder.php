<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Province;

class ProvinceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    use WithoutModelEvents;
    
    public function run(): void
    {
        Province::create([
            'code' => 'NTB', 'name' => 'Nusa Tenggara Barat'
        ]);
        Province::create([
            'code' => 'NTT', 'name' => 'Nusa Tenggara Timur'
        ]);
        Province::create([
            'code' => 'BKL', 'name' => 'Bengkulu'
        ]);
    }
}
