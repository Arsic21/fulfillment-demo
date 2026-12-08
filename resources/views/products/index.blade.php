<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <title>Proizvodi</title>
</head>
<body>
<h1>Proizvodi</h1>

@if (session('ok'))
    <p><strong>{{ session('ok') }}</strong></p>
@endif

<h2>Import CSV-a</h2>

@if ($errors->any())
    <ul style="color: red">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form method="POST" action="{{ route('products.import-slow') }}" enctype="multipart/form-data">
    @csrf
    <select name="shop_id">
        @foreach ($shops as $shop)
            <option value="{{ $shop->id }}">{{ $shop->name }}</option>
        @endforeach
    </select>
    <input type="file" name="csv">
    <button>A) Uvezi odmah, u zahtevu (pogrešno)</button>
</form>

<form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data">
    @csrf
    <select name="shop_id">
        @foreach ($shops as $shop)
            <option value="{{ $shop->id }}">{{ $shop->name }}</option>
        @endforeach
    </select>
    <input type="file" name="csv">
    <button>B) Uvezi preko queue-a (ispravno)</button>
</form>

<h2>Lista</h2>

<form method="GET">
    <input name="q" value="{{ request('q') }}" placeholder="Naziv počinje sa...">
    <button>Traži</button>
</form>

<table border="1" cellpadding="4">
    <tr>
        <th>SKU</th><th>Naziv</th><th>Kategorija</th><th>Shop</th><th>Prodato</th>
    </tr>
    @foreach ($products as $product)
        <tr>
            <td>{{ $product->sku }}</td>
            <td>{{ $product->name }}</td>
            <td>{{ $product->category?->name }}</td>
            <td>{{ $product->shop->name }}</td>
            <td>{{ $product->order_items_sum_quantity ?? 0 }}</td>
        </tr>
    @endforeach
</table>

{{ $products->links() }}
</body>
</html>