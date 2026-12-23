<?php
namespace Tests\Feature;
use App\Models\User;use Illuminate\Foundation\Testing\RefreshDatabase;use Tests\TestCase;
class RoleAccessTest extends TestCase {use RefreshDatabase; public function test_customer_cannot_open_product_management():void{$u=User::create(['name'=>'Pelanggan','email'=>'p@test.local','password'=>'password123','role'=>'pelanggan','is_active'=>true]);$this->actingAs($u)->get('/products')->assertForbidden();} public function test_employee_cannot_open_product_management():void{$u=User::create(['name'=>'Kasir','email'=>'k@test.local','password'=>'password123','role'=>'karyawan','is_active'=>true]);$this->actingAs($u)->get('/products')->assertForbidden();}}
