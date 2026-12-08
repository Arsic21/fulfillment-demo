@if (session('ok'))
    <p><strong>{{ session('ok') }}</strong></p>
@endif

<h1>Webhook-ovi</h1>
<table>
    @forelse ($calls as $call)
        <tr>
            <td>{{ $call->created_at->format('d.m.Y H:i:s') }}</td>
            <td>{{ $call->platform }}</td>
            <td>{{ $call->shop_domain }}</td>
            <td>{{ $call->status }}</td>
            <td>{{ $call->error }}</td>
            <td>
                @if ($call->status === 'failed')
                    <form method="POST" action="{{ route('webhooks.replay', $call) }}">
                        @csrf
                        <button>Replay</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td>Još nema webhook-ova.</td></tr>
    @endforelse
</table>

{{ $calls->links() }}