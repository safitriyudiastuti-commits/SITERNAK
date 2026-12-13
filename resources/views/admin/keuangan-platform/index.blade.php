@extends('layouts.admin')

@section('content')
<style>
    .kp-page {
        display: flex;
        flex-direction: column;
        gap: 22px;
    }

    .kp-heading h1 {
        margin: 0;
        font-size: 25px;
        font-weight: 700;
        color: #202938;
    }

    .kp-heading p {
        margin: 7px 0 0;
        color: #718096;
        font-size: 14px;
    }

    .kp-notice {
        padding: 15px 18px;
        border: 1px solid #f0d9a8;
        background: #fffaf0;
        color: #795b20;
        border-radius: 12px;
        font-size: 13px;
        line-height: 1.6;
    }

    .kp-notice strong {
        display: block;
        margin-bottom: 4px;
    }

    .kp-cards {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }

    .kp-card {
        background: #fff;
        border: 1px solid #e8edf2;
        border-radius: 14px;
        padding: 20px;
    }

    .kp-card-label {
        color: #718096;
        font-size: 13px;
        margin-bottom: 12px;
    }

    .kp-card-value {
        color: #202938;
        font-size: 23px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .kp-card-info {
        color: #8793a3;
        font-size: 12px;
        margin-top: 9px;
    }

    .kp-section {
        background: #fff;
        border: 1px solid #e8edf2;
        border-radius: 14px;
        overflow: hidden;
    }

    .kp-section-header {
        padding: 19px 20px;
        border-bottom: 1px solid #edf0f3;
    }

    .kp-section-header h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #202938;
    }

    .kp-section-header p {
        margin: 6px 0 0;
        color: #8793a3;
        font-size: 12px;
    }

    .kp-table-wrap {
        overflow-x: auto;
    }

    .kp-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 760px;
    }

    .kp-table th {
        background: #f8fafc;
        color: #718096;
        font-size: 12px;
        font-weight: 600;
        text-align: left;
        padding: 13px 18px;
        white-space: nowrap;
    }

    .kp-table td {
        padding: 15px 18px;
        border-top: 1px solid #edf0f3;
        color: #354052;
        font-size: 13px;
        vertical-align: middle;
    }

    .kp-muted {
        color: #8793a3;
        font-size: 12px;
        margin-top: 4px;
    }

    .kp-amount {
        font-weight: 600;
        white-space: nowrap;
    }

    .kp-status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        background: #fff5df;
        color: #946515;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .kp-empty {
        padding: 35px 20px !important;
        text-align: center;
        color: #8793a3 !important;
    }

    .kp-pagination {
        padding: 15px 18px;
        border-top: 1px solid #edf0f3;
    }

    @media (max-width: 900px) {
        .kp-cards {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="kp-page">

    <div class="kp-heading">
        <h1>Keuangan Platform</h1>
        <p>Ringkasan estimasi pendapatan biaya layanan platform SITERNAK.</p>
    </div>

    <div class="kp-notice">
        <strong>Informasi perhitungan keuangan</strong>
        Estimasi biaya platform dihitung sebesar {{ $feePercent }}%
        dari total harga pesanan yang telah selesai, mengikuti perhitungan
        penghasilan penjual. Nilai ini belum menunjukkan uang yang telah
        diterima platform karena pencatatan setoran belum tersedia.
    </div>

    <div class="kp-cards">
        <div class="kp-card">
            <div class="kp-card-label">Pesanan Selesai</div>
            <div class="kp-card-value">
                {{ number_format($totalOrders, 0, ',', '.') }}
            </div>
            <div class="kp-card-info">
                Total pesanan berstatus selesai
            </div>
        </div>

        <div class="kp-card">
            <div class="kp-card-label">Total Nilai Pesanan</div>
            <div class="kp-card-value">
                Rp{{ number_format($totalGross, 0, ',', '.') }}
            </div>
            <div class="kp-card-info">
                Akumulasi total_harga pesanan selesai
            </div>
        </div>

        <div class="kp-card">
            <div class="kp-card-label">Estimasi Biaya Platform</div>
            <div class="kp-card-value">
                Rp{{ number_format($totalPlatformFee, 0, ',', '.') }}
            </div>
            <div class="kp-card-info">
                Perhitungan {{ $feePercent }}% dari total harga pesanan
            </div>
        </div>
    </div>

    <div class="kp-section">
        <div class="kp-section-header">
            <h2>Riwayat Pesanan Selesai</h2>
            <p>
                Daftar pesanan yang menjadi dasar perhitungan estimasi
                biaya platform.
            </p>
        </div>

        <div class="kp-table-wrap">
            <table class="kp-table">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Toko</th>
                        <th>Pemilik Toko</th>
                        <th>Total Pesanan</th>
                        <th>Estimasi Biaya Platform</th>
                        <th>Status Setoran</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <strong>#{{ $order->id }}</strong>
                            </td>

                            <td>
                                {{ $order->store?->name ?? '-' }}
                            </td>

                            <td>
                                {{ $order->store?->owner?->name ?? '-' }}
                            </td>

                            <td class="kp-amount">
                                Rp{{ number_format((float) $order->total_harga, 0, ',', '.') }}
                            </td>

                            <td class="kp-amount">
                                Rp{{ number_format(
                                    round((float) $order->total_harga * $feePercent / 100),
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </td>

                            <td>
                                <span class="kp-status">
                                    Belum tercatat
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="kp-empty">
                                Belum ada pesanan yang selesai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="kp-pagination">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
