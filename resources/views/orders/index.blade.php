<form method="GET">
    <select name="status">
        <option value="">svi statusi</option>
        @foreach (['new', 'picking', 'packed', 'shipped', 'cancelled'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
        @endforeach
    </select>
    <button>Filtriraj</button>
</form>

<table>
    @foreach ($orders as $order)
        <tr>
            <td><a href="{{ route('orders.show', $order) }}">{{ $order->external_id }}</a></td>
            <td>{{ $order->shop->name }}</td>
            <td>{{ $order->status }}</td>
            <td>{{ $order->items_count }} stavki</td>
            <td>{{ $order->created_at->format('d.m.Y H:i') }}</td>
        </tr>
    @endforeach
</table>

{{ $orders->links() }}