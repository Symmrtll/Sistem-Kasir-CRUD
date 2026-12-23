<?php
namespace App\Http\Controllers;
use App\Models\{Product,Sale};use Illuminate\Http\Request;
class CatalogController extends Controller {public function index(){ $products=Product::where('is_active',true)->where('stock','>',0)->latest()->paginate(12);return view('catalog.index',compact('products'));}public function history(Request $r){$customer=$r->user()->customer;abort_unless($customer,403,'Profil pelanggan belum terhubung.');$sales=Sale::with('items')->where('customer_id',$customer->id)->latest()->paginate(10);return view('catalog.history',compact('sales'));}}
