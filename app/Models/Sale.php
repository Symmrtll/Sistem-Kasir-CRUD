<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Sale extends Model { protected $fillable=['invoice_number','user_id','customer_id','subtotal','discount','total','paid_amount','change_amount','status','notes']; protected function casts():array{return ['subtotal'=>'decimal:2','discount'=>'decimal:2','total'=>'decimal:2','paid_amount'=>'decimal:2','change_amount'=>'decimal:2'];} public function user(){return $this->belongsTo(User::class);} public function customer(){return $this->belongsTo(Customer::class);} public function items(){return $this->hasMany(SaleItem::class);} }
