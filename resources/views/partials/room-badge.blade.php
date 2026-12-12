@php $cls = ['terisi' => 'badge-blue', 'tersedia' => 'badge-green', 'perbaikan' => 'badge-yellow'][$room->status]; @endphp
<span class="badge {{ $cls }}">{{ $room->status_label }}</span>
