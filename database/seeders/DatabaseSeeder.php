<?php

namespace Database\Seeders;

use App\Models\{User, Category, Product, Customer};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'superadmin@example.com'], ['name' => 'Superadmin', 'password' => 'ChangeMe123!', 'role' => 'superadmin', 'is_active' => true]);
        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Admin Toko', 'password' => 'ChangeMe123!', 'role' => 'admin', 'is_active' => true]);
        User::firstOrCreate(['email' => 'karyawan@example.com'], ['name' => 'Karyawan', 'password' => 'ChangeMe123!', 'role' => 'karyawan', 'is_active' => true]);
        $u = User::firstOrCreate(['email' => 'pelanggan@example.com'], ['name' => 'Pelanggan Demo', 'password' => 'ChangeMe123!', 'role' => 'pelanggan', 'is_active' => true]);
        Customer::firstOrCreate(['user_id' => $u->id], ['name' => $u->name, 'email' => $u->email]);
        $c = Category::firstOrCreate(['name' => 'Umum']);
        Product::firstOrCreate(['sku' => 'PRD-001'], ['category_id' => $c->id, 'name' => 'Produk Contoh', 'buy_price' => 5000, 'sell_price' => 7500, 'stock' => 50, 'is_active' => true]);
    }
}
