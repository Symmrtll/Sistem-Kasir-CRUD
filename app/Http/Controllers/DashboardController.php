<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'pelanggan') {
            return redirect()->route('catalog.index');
        }

        // Karyawan hanya melihat data transaksinya sendiri, sama seperti halaman /sales.
        $salesQuery = Sale::query();

        if ($user->role === 'karyawan') {
            $salesQuery->where('user_id', $user->id);
        }

        $stats = [
            'products' => Product::count(),
            'customers' => Customer::count(),
            'sales' => (clone $salesQuery)->count(),
            'revenue' => (clone $salesQuery)->where('status', 'paid')->sum('total'),
        ];

        $sales = $salesQuery->with('customer', 'user')->latest()->take(8)->get();

        return view('dashboard', compact('stats', 'sales'));
    }
}
