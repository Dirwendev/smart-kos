@php
    $cls = match ($invoice->status) { 'paid' => 'badge-green', 'partial' => 'badge-yellow', 'void' => 'badge-gray', default => 'badge-red' };
@endphp
<span class="badge {{ $cls }}">{{ $invoice->status_label }}</span>
@if ($invoice->is_overdue)<span class="badge badge-red">Terlambat</span>@endif
