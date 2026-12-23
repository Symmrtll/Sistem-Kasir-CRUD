<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest()->paginate(12);

        return view('products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('products.form', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        Product::create($data + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('products.form', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate($this->rules($product));

        $product->update($data + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->saleItems()->exists()) {
            return back()->withErrors(['delete' => 'Produk sudah digunakan dalam transaksi dan tidak dapat dihapus.']);
        }

        $product->delete();

        return back()->with('success', 'Produk dihapus.');
    }

    /**
     * Batas harga dan stok disesuaikan dengan kolom database serta batas
     * perhitungan transaksi di SaleController.
     */
    private function rules(?Product $product = null): array
    {
        $skuRule = Rule::unique('products', 'sku');

        if ($product) {
            $skuRule->ignore($product);
        }

        return [
            'category_id' => ['nullable', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:60', $skuRule],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'buy_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'sell_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
