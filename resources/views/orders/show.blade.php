<p><a href="{{ route('orders.index') }}">← Nazad na listu</a></p>

@if (session('ok'))
    <p><strong>{{ session('ok') }}</strong></p>
@endif

@error('status')
    <p>{{ $message }}</p>
@enderror

<h1>Order {{ $order->external_id }}</h1>
<p>
    Shop: {{ $order->shop->name }}<br>
    Kupac: {{ $order->customer_name }} ({{ $order->country }})<br>
    Status: {{ $order->status }}<br>
    Kreiran: {{ $order->created_at->format('d.m.Y H:i') }}
</p>

<h2>Stavke</h2>
<ul>
    @foreach ($order->items as $item)
        <li>{{ $item->sku }} × {{ $item->quantity }}</li>
    @endforeach
</ul>

<h2>Promena statusa</h2>
<form method="POST" action="{{ route('orders.status', $order) }}">
    @csrf
    <select name="status">
        @foreach (['picking', 'packed', 'cancelled'] as $s)
            <option value="{{ $s }}" @selected($order->status === $s)>{{ $s }}</option>
        @endforeach
    </select>
    <button>Sačuvaj</button>
</form>

@if (! in_array($order->status, ['shipped', 'cancelled']))
    <form method="POST" action="{{ route('orders.ship', $order) }}">
        @csrf
        <button>Pošalji</button>
    </form>
@endif

@if ($order->tracking_number)
    <p>Kurir: {{ $order->carrier }}, broj za praćenje: {{ $order->tracking_number }}</p>
@endif