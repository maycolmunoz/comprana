<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            ['email' => 'comprador@comprana.test', 'name' => 'Comprador Demo', 'phone' => '3001234567', 'role' => null],
            ['email' => 'despachador@comprana.test', 'name' => 'Despachador Demo', 'phone' => '3001234568', 'role' => 'despachador'],
            ['email' => 'repartidor@comprana.test', 'name' => 'Repartidor Demo', 'phone' => '3001234569', 'role' => 'repartidor'],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    ...$data,
                    'password' => 'password',
                    'address' => 'Calle 123 #45-67, Bogotá',
                ]
            );

            foreach (range(1, 8) as $number) {
                $user->carts()->firstOrCreate(
                    ['name' => 'Carrito '.$number],
                    ['active' => $number === 1]
                );
            }

            $user->carts()->update(['active' => false]);
            $user->carts()->where('name', 'Carrito 1')->update(['active' => true]);

            if ($role !== null) {
                $user->assignRole($role);
            }
        }
    }
}
