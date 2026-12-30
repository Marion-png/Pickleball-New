<?php
namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['A', 'Outdoor', 6, 21, 'Lights, Restroom, Parking'], ['B', 'Indoor', 8, 20, 'Paddle rental, Water, Seating']] as [$n, $type, $opens, $closes, $amenities]) {
            Court::firstOrCreate(['name' => "Sample Court $n"], compact('type', 'opens', 'closes', 'amenities')
                + ['location' => 'Sample address, replace me', 'description' => 'Sample data.']);
        }
    }
}
