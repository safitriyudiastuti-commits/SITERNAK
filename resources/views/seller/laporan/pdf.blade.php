<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan {{ $month->format('Y-m') }}</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263226;
            font-size: 10px;
        }

        h1 {
            color: #2d5a27;
        }

        h2 {
            margin-top: 24px;
            color: #2d5a27;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th, td {
            border: 1px solid #d8ded5;
            padding: 6px;
            text-align: left;
        }

        th {
            background: #edf3eb;
        }

        .summary td {
            border: 0;
            padding: 4px;
        }

        .number {
            text-align: right;
        }

        .muted {
            color: #667166;
        }

        .note {
            margin-top: 12px;
            padding: 10px;
            background: #edf3eb;
            color: #2d5a27;
            border: 1px solid #d8ded5;
        }
    </style>
</head>

<body>
    <h1>Laporan Keuangan</h1>

    <p>
        {{ $store->name }} ·
        {{ $month->locale('id')->translatedFormat('F Y') }}
    </p>

    <div class="note">
        Biaya layanan platform sebesar Rp2.500 per transaksi dibayar oleh pembeli
        dan tidak dipotong dari pendapatan peternak.
        Ongkos kirim menjadi hak peternak.
    </div>

    <table class="summary">
        <tr>
            <td>Pendapatan peternak</td>
            <td class="number">
                Rp{{ number_format($summary['gross'], 0, ',', '.') }}
            </td>

            <td>Biaya layanan platform</td>
            <td class="number">
                Rp{{ number_format($summary['fee'], 0, ',', '.') }}
            </td>
        </tr>

        <tr>
            <td>Pendapatan bersih peternak</td>
            <td class="number">
                Rp{{ number_format($summary['net'], 0, ',', '.') }}
            </td>

            <td>Pesanan selesai</td>
            <td class="number">{{ number_format($summary['count']) }}</td>
        </tr>

        <tr>
            <td>Total penarikan</td>
            <td class="number">
                Rp{{ number_format($withdrawalTotal, 0, ',', '.') }}
            </td>
        </tr>
    </table>

    <h2>Rincian pesanan selesai</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal selesai</th>
                <th>Nomor pesanan</th>
                <th>Item</th>
                <th>Pendapatan peternak</th>
                <th>Biaya layanan</th>
                <th>Pendapatan bersih</th>
            </tr>
        </thead>

        <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>{{ $order->completed_at->format('d-m-Y') }}</td>
                    <td>{{ $order->nomor_order }}</td>
                    <td>{{ $order->nama_item }}</td>
                    <td>Rp{{ number_format($order->gross, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($order->fee, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($order->net, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada pesanan selesai pada bulan ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>Penarikan bulan ini</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Metode / tujuan</th>
                <th>Status</th>
                <th>Jumlah</th>
            </tr>
        </thead>

        <tbody>
            @forelse($withdrawals as $withdrawal)
                <tr>
                    <td>{{ $withdrawal->created_at->format('d-m-Y') }}</td>
                    <td>
                        {{ ucfirst($withdrawal->metode) }} ·
                        {{ $withdrawal->nama_bank }} ·
                        {{ $withdrawal->nomor_rekening }}
                    </td>
                    <td>{{ ucfirst($withdrawal->status) }}</td>
                    <td>Rp{{ number_format($withdrawal->jumlah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Tidak ada penarikan pada bulan ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>