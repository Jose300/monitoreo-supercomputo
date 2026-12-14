<?php

namespace Database\Seeders;

use App\Models\Supercomputo;
use Illuminate\Database\Seeder;

class SupercomputoSeeder extends Seeder
{
    public function run(): void
    {
        $machines = [
            ['name' => 'LOVELACE', 'slug' => 'lovelace', 'ip_address' => '192.168.88.8'],
            ['name' => 'HAYFORD',  'slug' => 'hayford',  'ip_address' => '192.168.90.10'],
            ['name' => 'TURING',   'slug' => 'turing',   'ip_address' => '192.168.88.9'],
            ['name' => 'HUMBOLDT', 'slug' => 'humboldt', 'ip_address' => '192.168.88.10'],
        ];

        foreach ($machines as $machine) {
            Supercomputo::updateOrCreate(
                ['slug' => $machine['slug']],
                [
                    'name' => $machine['name'],
                    'ip_address' => $machine['ip_address'],
                    'agent_port' => 9100,
                    'status' => 'offline',
                ]
            );
        }
    }
}
