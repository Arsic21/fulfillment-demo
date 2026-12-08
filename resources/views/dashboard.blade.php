<h1>Dashboard</h1>

<h2>Orderi po statusu</h2>
<ul>
    @foreach ($byStatus as $status => $broj)
        <li><a href="{{ route('orders.index', ['status' => $status]) }}">{{ $status }}</a>: {{ $broj }}</li>
    @endforeach
</ul>

<h2>Poslednji webhook-ovi</h2>
<ul>
    @forelse ($webhooks as $call)
        <li>{{ $call->platform }} · {{ $call->topic }} · {{ $call->status }} · {{ $call->created_at->format('d.m.Y H:i') }}</li>
    @empty
        <li>Još nema webhook-ova (stižu u Fazi 2).</li>
    @endforelse
</ul>