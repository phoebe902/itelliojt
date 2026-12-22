<!doctype html>
<html><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
    h1 { font-size: 15px; margin: 0 0 2px; }
    .meta { color: #64748b; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f1f5f9; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: .04em; }
    th, td { border: 1px solid #e2e8f0; padding: 4px 5px; vertical-align: top; }
</style></head>
<body>
    <h1>{{ $title }} report</h1>
    <p class="meta">Generated {{ $generated->format('M j, Y g:i A') }} · {{ count($rows) }} {{ \Illuminate\Support\Str::plural('row', count($rows)) }}</p>
    <table>
        <thead><tr>@foreach ($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $v)<td>{{ $v }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">No data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body></html>
