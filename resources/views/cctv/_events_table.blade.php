<table class="table">
    <thead><tr><th>Waktu</th><th>Kamera</th><th>Jenis</th><th>Keterangan</th><th>Sumber</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($events as $event)
        <tr class="{{ $event->acknowledged_at ? '' : 'bg-red-50' }}">
            <td class="whitespace-nowrap">{{ $event->occurred_at->format('d/m/Y H:i:s') }}</td>
            <td>{{ $event->camera?->name ?? '-' }}</td>
            <td><span class="badge {{ in_array($event->type, ['intrusion', 'tamper', 'offline', 'person']) ? 'badge-red' : 'badge-yellow' }}">{{ $event->type_label }}</span></td>
            <td>{{ $event->message }} @if ($event->snapshot_path)<a class="text-teal-700" target="_blank" href="{{ route('cctv.events.snapshot', $event) }}">📸</a>@endif</td>
            <td class="text-xs">{{ $event->source }}</td>
            <td class="whitespace-nowrap">
                @if ($event->acknowledged_at)
                    <span class="text-xs text-gray-500">✔ {{ $event->acknowledger?->name }}</span>
                @else
                    <form method="POST" action="{{ route('cctv.events.ack', $event) }}">@csrf<button class="btn btn-secondary btn-sm">Tandai ditinjau</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-gray-500">Belum ada kejadian.</td></tr>
    @endforelse
    </tbody>
</table>
