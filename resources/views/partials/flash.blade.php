@if (session('success'))
    <div class="no-print rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">✅ {{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="no-print rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">⚠️ {{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="no-print rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
        <div class="font-semibold mb-1">Periksa kembali isian Anda:</div>
        <ul class="list-disc ml-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
