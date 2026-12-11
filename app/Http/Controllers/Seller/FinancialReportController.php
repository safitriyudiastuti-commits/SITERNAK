<?php

namespace App\Http\Controllers\Seller;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Withdrawal;
use App\Services\SellerBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Barryvdh\DomPDF\Facade\Pdf;

class FinancialReportController extends Controller
{
    public function index(Request $request, SellerBalanceService $balances): View
    {
        [$store, $month, $orders, $summary, $withdrawals, $withdrawalTotal] = $this->reportData($request, $balances);

        return view('seller.laporan.index', compact('store', 'month', 'orders', 'summary', 'withdrawals', 'withdrawalTotal'));
    }

    public function excel(Request $request, SellerBalanceService $balances): StreamedResponse
    {
        [$store, $month, $orders, $summary, $withdrawals, $withdrawalTotal] = $this->reportData($request, $balances);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Laporan Keuangan '.$store->name.' · '.$month->format('Y-m'), 'Nomor Pesanan', 'Item', 'Tanggal selesai', 'Kotor (Rp)', 'Biaya platform (Rp)', 'Bersih (Rp)'], null, 'A1');

        $row = 2;
        foreach ($orders as $order) {
            $sheet->setCellValueExplicit('B'.$row, $this->safeExcelString($order->nomor_order), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C'.$row, $this->safeExcelString($order->nama_item), DataType::TYPE_STRING);
            $sheet->setCellValue('D'.$row, $order->completed_at->format('Y-m-d'));
            $sheet->setCellValue('E'.$row, $order->gross);
            $sheet->setCellValue('F'.$row, $order->fee);
            $sheet->setCellValue('G'.$row, $order->net);
            $row++;
        }
        $row++;
        $sheet->fromArray(['Ringkasan', 'Kotor (Rp)', 'Biaya platform (Rp)', 'Bersih (Rp)', 'Pesanan selesai', 'Total penarikan (Rp)'], null, 'A'.$row);
        $sheet->fromArray([$summary['gross'], $summary['fee'], $summary['net'], $summary['count'], $withdrawalTotal], null, 'B'.($row + 1));
        $row += 3;
        $sheet->fromArray(['Penarikan', 'Tanggal', 'Status', 'Metode', 'Tujuan', 'Jumlah (Rp)'], null, 'A'.$row);
        foreach ($withdrawals as $withdrawal) {
            $row++;
            $sheet->setCellValue('A'.$row, $withdrawal->id);
            $sheet->setCellValue('B'.$row, $withdrawal->created_at->format('Y-m-d'));
            $sheet->setCellValueExplicit('C'.$row, $this->safeExcelString($withdrawal->status), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D'.$row, $this->safeExcelString($withdrawal->metode), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E'.$row, $this->safeExcelString($withdrawal->nama_bank.' · '.$withdrawal->nomor_rekening), DataType::TYPE_STRING);
            $sheet->setCellValue('F'.$row, $withdrawal->jumlah);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'laporan-keuangan-'.$month->format('Y-m').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(Request $request, SellerBalanceService $balances)
    {
        [$store, $month, $orders, $summary, $withdrawals, $withdrawalTotal] = $this->reportData($request, $balances);

        return Pdf::loadView('seller.laporan.pdf', compact('store', 'month', 'orders', 'summary', 'withdrawals', 'withdrawalTotal'))
            ->download('laporan-keuangan-'.$month->format('Y-m').'.pdf');
    }

    private function reportData(Request $request, SellerBalanceService $balances): array
    {
        $store = $this->activeStore($request);
        $requestedMonth = $request->query('bulan');
        $month = now()->startOfMonth();
        if (is_string($requestedMonth) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth)) {
            $parsed = Carbon::createFromFormat('!Y-m', $requestedMonth);
            if ($parsed !== false && $parsed->format('Y-m') === $requestedMonth && $parsed->lte($month)) {
                $month = $parsed;
            }
        }
        $orders = $balances->completedOrders($store->id, $month);
        $summary = $balances->summarize($orders);
        $withdrawalQuery = Withdrawal::query()
            ->where('store_id', $store->id)
            ->where('created_at', '>=', $month->copy()->startOfMonth())
            ->where('created_at', '<', $month->copy()->addMonthNoOverflow()->startOfMonth());
        $withdrawalTotal = (int) (clone $withdrawalQuery)->sum('jumlah');
        $withdrawals = $withdrawalQuery->latest()->get();

        return [$store, $month, $orders, $summary, $withdrawals, $withdrawalTotal];
    }

    private function safeExcelString(?string $value): string
    {
        return preg_match('/^[=+\-@]/u', (string) $value) ? "'".$value : (string) $value;
    }

    private function activeStore(Request $request): Store
    {
        return Store::query()
            ->where('user_id', $request->user()->id)
            ->where('status', StoreStatus::Active->value)
            ->latest('id')
            ->firstOrFail();
    }
}
