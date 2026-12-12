@extends('layouts.app')
@section('title', 'Log Kejadian Keamanan')

@section('content')
<div class="flex flex-wrap justify-between gap-3">
    <form class="flex flex-wrap gap-2">
        <select class="input w-44" name="camera_id"><option value="">Semua kamera</option>@foreach ($cameras as $c)<option value="{{ $c->id }}" @selected(request('camera_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <select class="input w-52" name="type"><option value="">Semua jenis</option>@foreach (config('kos.cctv.event_types') as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
        <select class="input w-40" name="status"><option value="">Semua</option><option value="baru" @selected(request('status') === 'baru')>Belum ditinjau</option></select>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <form method="POST" action="{{ route('cctv.events.ackAll') }}">@csrf<button class="btn btn-secondary">✔ Tandai semua ditinjau</button></form>
</div>
<div class="card p-0 overflow-x-auto">@include('cctv._events_table', ['events' => $events])</div>
{{ $events->links() }}
@endsection
