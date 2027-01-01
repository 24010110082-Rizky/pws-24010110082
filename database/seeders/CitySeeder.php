<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    use WithoutModelEvents;
    
    public function run(): void
    {
        $province = Province::where('code', 'BKL')->firstOrFail();

        City::create(['province_id' => $province->id, 'code' => '17.71', 'name' => 'Kota Bengkulu']);
        City::create(['province_id' => $province->id, 'code' => '17.01', 'name' => 'Kabupaten Bengkulu Selatan']);
        City::create(['province_id' => $province->id, 'code' => '17.02', 'name' => 'Kabupaten Rejang Lebong']);
        City::create(['province_id' => $province->id, 'code' => '17.03', 'name' => 'Kabupaten Bengkulu Utara']);
    }
}
