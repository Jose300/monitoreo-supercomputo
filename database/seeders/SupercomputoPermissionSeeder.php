<?php

namespace Database\Seeders;

use App\Models\Supercomputo;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SupercomputoPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'consultar-supercomputo', 'module' => 'Supercómputos', 'description' => 'Consultar métricas en tiempo real'],
            ['name' => 'simular-supercomputo', 'module' => 'Supercómputos', 'description' => 'Simular datos de monitoreo'],
            ['name' => 'validar-conexion-supercomputo', 'module' => 'Supercómputos', 'description' => 'Validar conexión (Ping/RDP) con el equipo'],
            ['name' => 'crear-supercomputo', 'module' => 'Supercómputos', 'description' => 'Agregar nuevos equipos a monitorear'],
            ['name' => 'editar-supercomputo', 'module' => 'Supercómputos', 'description' => 'Editar equipos monitoreados'],
            ['name' => 'eliminar-supercomputo', 'module' => 'Supercómputos', 'description' => 'Eliminar equipos monitoreados'],
        ];

        foreach (Supercomputo::all() as $machine) {
            $permissions[] = [
                'name' => 'ver-supercomputo-' . $machine->slug,
                'module' => 'Supercómputos',
                'description' => 'Ver menú y monitoreo de ' . $machine->name,
            ];
        }

        $created = [];
        foreach ($permissions as $perm) {
            $created[] = Permission::firstOrCreate(
                ['name' => $perm['name'], 'guard_name' => 'web'],
                ['module' => $perm['module'], 'description' => $perm['description']]
            );
        }

        // Asignar a todos los roles administrativos existentes
        foreach (Role::all() as $role) {
            $role->givePermissionTo($created);
        }
    }
}
