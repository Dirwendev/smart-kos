<form method="POST" action="{{ $action }}" class="inline" onsubmit="return confirm('{{ $confirm ?? 'Yakin ingin menghapus data ini?' }}')">
    @csrf @method('DELETE')
    <button class="btn btn-danger btn-sm">{{ $label ?? 'Hapus' }}</button>
</form>
