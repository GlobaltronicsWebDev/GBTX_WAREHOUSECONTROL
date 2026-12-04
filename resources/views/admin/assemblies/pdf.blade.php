<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Assembly #{{ $assembly->id }} stock report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 6px; text-align: left; }
    </style>
</head>
<body>
    <h1>Assembly #{{ $assembly->id }}@if ($assembly->name) - {{ $assembly->name }}@endif</h1>
    <p>Released: {{ $assembly->released_at?->format('Y-m-d H:i') }} | Report generated: {{ now()->format('Y-m-d H:i') }}</p>
    <p>Before and after are recorded at release. Current stock is calculated when this report is generated.</p>
    <table>
        <thead><tr><th>Item</th><th>Change</th><th>Before</th><th>After release</th><th>Current</th></tr></thead>
        <tbody>
            @foreach ([$assembly->stockOut, $assembly->stockIn] as $transaction)
                @foreach ($transaction?->lines ?? [] as $line)
                    <tr>
                        <td>{{ $line->product_name }} ({{ $line->unit_of_measurement }})</td>
                        <td>{{ $transaction->type === 'out' ? '-' : '+' }}{{ $line->quantity }}</td>
                        <td>{{ $line->stock_before }}</td>
                        <td>{{ $line->stock_after }}</td>
                        <td>{{ $line->inventoryItem ? min((int) $line->inventoryItem->available_qty, (int) $line->inventoryItem->on_hand, (int) $line->inventoryItem->total_on_hand) : 'Unavailable' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</body>
</html>
