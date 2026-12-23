<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $asset->asset_code }}</title>
    <style>body{font-family:sans-serif;max-width:640px;margin:auto;padding:16px} textarea{width:100%}</style>
</head>
<body>
    <h1>{{ $asset->name }}</h1>
    <p>{{ $asset->asset_code }} | {{ ucfirst($asset->status) }}</p>
    <p>{{ $asset->category->name }} | {{ $asset->brand }} {{ $asset->model }} | {{ $asset->location->name }}</p>
    <p>Pemakai: {{ $asset->activeAssignment?->user->name ?? '-' }}</p>

    @if (session('ok')) <p><strong>{{ session('ok') }}</strong></p> @endif

    @if (auth()->user()->isStaff())
        <p><a href="/admin/assets?search={{ $asset->asset_code }}">Catat servis di panel</a></p>

        <h2>Riwayat servis</h2>
        @forelse ($asset->services()->latest()->get() as $s)
            <p>{{ $s->started_at->format('d/m/Y') }}: {{ $s->type }}, {{ $s->action ?? 'belum selesai' }}</p>
        @empty
            <p>Belum ada.</p>
        @endforelse

        <h2>Log perubahan</h2>
        @foreach ($asset->logs()->latest()->limit(10)->get() as $log)
            <p>{{ $log->created_at->format('d/m/Y H:i') }}: {{ $log->event }} oleh {{ $log->user?->name ?? 'sistem' }}</p>
        @endforeach
    @endif

    <h2>Lapor kerusakan</h2>
    <form method="POST" action="{{ route('assets.report', $asset) }}">
        @csrf
        <textarea name="description" rows="4" required maxlength="1000"></textarea>
        <button type="submit">Kirim</button>
    </form>
</body>
</html>