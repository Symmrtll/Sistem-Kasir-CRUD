<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    /**
     * Batas nominal yang aman untuk kolom DECIMAL(14,2), dinyatakan dalam sen.
     */
    private const MAX_CENTS = 99999999999999;

    public function index(Request $request)
    {
        $query = Sale::with('customer', 'user')->latest();

        if ($request->user()->role === 'karyawan') {
            $query->where('user_id', $request->user()->id);
        }

        $sales = $query->paginate(15);

        return view('sales.index', compact('sales'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();

        return view('sales.create', compact('products', 'customers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'paid_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string'],
        ]);

        $sale = DB::transaction(function () use ($data, $request) {
            // Gabungkan quantity untuk product_id yang sama supaya validasi stok
            // tidak bisa dilewati lewat baris duplikat dalam satu transaksi.
            $quantities = [];
            foreach ($data['items'] as $line) {
                $productId = (int) $line['product_id'];
                $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $line['quantity'];
            }

            // Kunci produk dalam urutan ID yang konsisten untuk mengurangi risiko deadlock.
            ksort($quantities);

            $subtotalCents = 0;
            $lines = [];

            foreach ($quantities as $productId => $quantity) {
                $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();

                if (! $product->is_active || $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok '.$product->name.' tidak mencukupi.',
                    ]);
                }

                $unitCents = $this->toCents($product->sell_price);
                $lineCents = $unitCents * $quantity;

                if ($lineCents > self::MAX_CENTS || $subtotalCents + $lineCents > self::MAX_CENTS) {
                    throw ValidationException::withMessages([
                        'items' => 'Total transaksi melebihi batas maksimum.',
                    ]);
                }

                $subtotalCents += $lineCents;
                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_cents' => $unitCents,
                    'line_cents' => $lineCents,
                ];
            }

            $discountCents = $this->toCents($data['discount'] ?? 0);

            if ($discountCents > $subtotalCents) {
                throw ValidationException::withMessages([
                    'discount' => 'Diskon tidak boleh melebihi subtotal.',
                ]);
            }

            $totalCents = $subtotalCents - $discountCents;
            $paidCents = $this->toCents($data['paid_amount']);

            if ($paidCents < $totalCents) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Nominal pembayaran kurang.',
                ]);
            }

            $sale = Sale::create([
                'invoice_number' => $this->newInvoiceNumber(),
                'user_id' => $request->user()->id,
                'customer_id' => $data['customer_id'] ?? null,
                'subtotal' => $this->fromCents($subtotalCents),
                'discount' => $this->fromCents($discountCents),
                'total' => $this->fromCents($totalCents),
                'paid_amount' => $this->fromCents($paidCents),
                'change_amount' => $this->fromCents($paidCents - $totalCents),
                'status' => 'paid',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];

                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $this->fromCents($line['unit_cents']),
                    'line_total' => $this->fromCents($line['line_cents']),
                ]);

                $product->decrement('stock', $line['quantity']);
            }

            return $sale;
        }, 3);

        return redirect()->route('sales.show', $sale)->with('success', 'Transaksi berhasil disimpan.');
    }

    public function show(Request $request, Sale $sale)
    {
        if ($request->user()->role === 'karyawan' && (int) $sale->user_id !== (int) $request->user()->id) {
            abort(403);
        }

        $sale->load('items', 'customer', 'user');

        return view('sales.show', compact('sale'));
    }

    private function newInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Sale::where('invoice_number', $number)->exists());

        return $number;
    }

    private function toCents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
