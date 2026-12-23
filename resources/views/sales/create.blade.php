@extends('layouts.app')

@section('content')
@php
    $rawOldItems = old('items');
    if (! is_array($rawOldItems) || count($rawOldItems) === 0) {
        $rawOldItems = [['product_id' => '', 'quantity' => 1]];
    }
    $oldItems = [];
    foreach (array_values($rawOldItems) as $i => $item) {
        $oldItems[$i] = [
            'product_id' => is_array($item) ? ($item['product_id'] ?? '') : '',
            'quantity' => is_array($item) ? ($item['quantity'] ?? 1) : 1,
        ];
    }
    $nextIndex = count($oldItems);
@endphp
<h1 class="h3 mb-3">Transaksi baru</h1>
<form method="post" action="{{ route('sales.store') }}" class="card card-body" id="sale-form">
    @csrf
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Pelanggan (opsional)</label>
            <select class="form-select" name="customer_id">
                <option value="">Pelanggan umum</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" @selected((string) old('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <h2 class="h6">Item belanja</h2>
            <div id="items">
                @foreach($oldItems as $index => $item)
                    <div class="row g-2 mb-2 item-row">
                        <div class="col-md-8">
                            <select class="form-select" name="items[{{ $index }}][product_id]" required>
                                <option value="">Pilih produk</option>
                                @foreach($products as $p)
                                    <option value="{{ $p->id }}" @selected((string) $item['product_id'] === (string) $p->id)>
                                        {{ $p->name }} — stok {{ $p->stock }} — Rp {{ number_format($p->sell_price, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input class="form-control" type="number" name="items[{{ $index }}][quantity]" min="1" max="1000000" value="{{ $item['quantity'] }}" required>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-outline-danger btn-sm remove-item" title="Hapus item">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="add-item">Tambah item</button>
        </div>
        <div class="col-md-4">
            <label class="form-label">Diskon (Rp)</label>
            <input class="form-control" type="number" name="discount" min="0" step="0.01" value="{{ old('discount', 0) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Dibayar (Rp)</label>
            <input class="form-control" type="number" name="paid_amount" min="0" step="0.01" value="{{ old('paid_amount') }}" required>
        </div>
        <div class="col-md-12">
            <label class="form-label">Catatan</label>
            <textarea class="form-control" name="notes">{{ old('notes') }}</textarea>
        </div>
        <div class="col-12">
            <div class="form-text">Total, diskon, dan kembalian dihitung ulang oleh server saat transaksi disimpan.</div>
        </div>
    </div>
    <button class="btn btn-primary mt-3" type="submit">Simpan transaksi</button>
</form>

<template id="item-template">
    <div class="row g-2 mb-2 item-row">
        <div class="col-md-8">
            <select class="form-select" name="items[__INDEX__][product_id]" required>
                <option value="">Pilih produk</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} — stok {{ $p->stock }} — Rp {{ number_format($p->sell_price, 0, ',', '.') }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <input class="form-control" type="number" name="items[__INDEX__][quantity]" min="1" max="1000000" value="1" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger btn-sm remove-item" title="Hapus item">&times;</button>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
(function () {
    const container = document.getElementById('items');
    const template = document.getElementById('item-template');
    const form = document.getElementById('sale-form');
    let itemIndex = {{ $nextIndex }};

    document.getElementById('add-item').addEventListener('click', function () {
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(itemIndex)));
        itemIndex++;
    });

    container.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-item');

        if (! button) {
            return;
        }

        if (container.querySelectorAll('.item-row').length > 1) {
            button.closest('.item-row').remove();
        }
    });

    // Cegah klik ganda yang bisa membuat dua transaksi untuk keranjang yang sama.
    form.addEventListener('submit', function () {
        const submit = form.querySelector('button[type="submit"]');

        if (submit) {
            submit.disabled = true;
        }
    });

    window.addEventListener('pageshow', function () {
        const submit = form.querySelector('button[type="submit"]');

        if (submit) {
            submit.disabled = false;
        }
    });
})();
</script>
@endpush
