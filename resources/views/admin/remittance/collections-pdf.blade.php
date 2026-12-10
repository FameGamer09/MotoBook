<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rider Collection Ledger · MotoBook</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; color: #17212b; font: 14px Arial, sans-serif; }
        header { margin-bottom: 24px; }
        h1 { margin: 0 0 8px; font-size: 22px; }
        p { margin: 0; color: #52616d; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #dce4e9; text-align: left; }
        th { background: #f0f5f8; font-size: 11px; text-transform: uppercase; }
        .empty { padding: 24px; color: #52616d; text-align: center; }
        @page { size: landscape; margin: 14mm; }
        @media print { body { padding: 0; } thead { display: table-header-group; } tr { break-inside: avoid; } }
    </style>
</head>
<body>
    <header>
        <h1>Rider Daily Income &amp; Collection Ledger</h1>
        <p>{{ $dateFrom }} to {{ $dateTo }}</p>
        <p>Cash collected reflects completed COD orders marked paid.</p>
    </header>
    <table>
        <thead><tr><th>Rider</th><th>Rider ID</th><th>Date</th><th>Orders</th><th>Cash collected</th><th>Commission</th><th>Remittance</th></tr></thead>
        <tbody>
            @forelse ($collections as $row)
                @php($remittance = $remittances->get($row->rider_id.'|'.$row->collection_date))
                <tr>
                    <td>{{ $row->rider_name }}</td>
                    <td>RDR-{{ str_pad((string) $row->rider_id, 3, '0', STR_PAD_LEFT) }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($row->collection_date)->format('M d, Y') }}</td>
                    <td>{{ $row->orders_completed }}</td>
                    <td>₱{{ number_format((float) $row->total_collected, 2) }}</td>
                    <td>₱{{ number_format((float) $row->commission_earned, 2) }}</td>
                    <td>{{ ucfirst($remittance?->status ?? 'pending') }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="7">No collection records found for this date range.</td></tr>
            @endforelse
        </tbody>
    </table>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
