@extends('layouts.app')
@section('title', 'Jejak Audit')

@section('content')
<form class="flex flex-wrap gap-2">
    <select class="input w-44" name="user_id" onchange="this.form.submit()">
        <option value="">Semua pengguna</option>
        @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach
    </select>
    <select class="input w-44" name="type" onchange="this.form.submit()">
        <option value="">Semua jenis data</option>
        @foreach ($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>@endforeach
    </select>
    <select class="input w-40" name="action" onchange="this.form.submit()">
        <option value="">Semua aksi</option>
        @foreach (\App\Models\AuditLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach
    </select>
</form>
<div class="card p-0 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Data</th><th>Perubahan</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td class="whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $log->user_name ?? 'Sistem' }}<div class="text-xs text-gray-400">{{ $log->ip_address }}</div></td>
                <td><span class="badge {{ ['created' => 'badge-green', 'updated' => 'badge-blue', 'deleted' => 'badge-red'][$log->action] ?? 'badge-gray' }}">{{ \App\Models\AuditLog::ACTIONS[$log->action] ?? $log->action }}</span></td>
                <td><div class="font-medium">{{ $log->subject_type }}</div><div class="text-sm text-gray-600">{{ $log->description }}</div></td>
                <td class="text-xs text-gray-600">
                    @foreach (($log->changes ?? []) as $field => [$before, $after])
                        <div><span class="font-medium">{{ $field }}</span>:
                            @if ($log->action === 'updated')<span class="line-through">{{ is_scalar($before) || $before === null ? ($before ?? '–') : json_encode($before) }}</span> →@endif
                            {{ $log->action === 'deleted' ? ($before ?? '–') : ($after ?? '–') }}
                        </div>
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-gray-500">Belum ada catatan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links() }}
<p class="hint">Setiap penambahan, perubahan, dan penghapusan data penting dicatat otomatis dan tidak bisa diubah dari aplikasi. Hanya pemilik yang bisa melihat halaman ini.</p>
@endsection
