<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model { protected $fillable=['category_id','sku','name','description','buy_price','sell_price','stock','is_active']; protected function casts():array{return ['buy_price'=>'decimal:2','sell_price'=>'decimal:2','is_active'=>'boolean'];} public function category(){return $this->belongsTo(Category::class);} public function saleItems(){return $this->hasMany(SaleItem::class);} }
