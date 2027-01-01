<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    use WithoutModelEvents;
    
    public function run(): void
    {
        $kotaBengkulu = City::where('code', '17.71')->firstOrFail();
        District::create(['city_id' => $kotaBengkulu->id, 'code' => '17.71.01', 'name' => 'Selebar']);
        District::create(['city_id' => $kotaBengkulu->id, 'code' => '17.71.02', 'name' => 'Gading Cempaka']);

        $bengkuluSelatan = City::where('code', '17.01')->firstOrFail();
        District::create(['city_id' => $bengkuluSelatan->id, 'code' => '17.01.01', 'name' => 'Kedurang']);
        District::create(['city_id' => $bengkuluSelatan->id, 'code' => '17.01.02', 'name' => 'Seginim']);

        $rejangLebong = City::where('code', '17.02')->firstOrFail();
        District::create(['city_id' => $rejangLebong->id, 'code' => '17.02.06', 'name' => 'Kota Padang']);
        District::create(['city_id' => $rejangLebong->id, 'code' => '17.02.07', 'name' => 'Padang Ulak Tanding']);

        $bengkuluUtara = City::where('code', '17.03')->firstOrFail();
        District::create(['city_id' => $bengkuluUtara->id, 'code' => '17.03.01', 'name' => 'Enggano']);
        District::create(['city_id' => $bengkuluUtara->id, 'code' => '17.03.06', 'name' => 'Kerkap']);
    }
}
