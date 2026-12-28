<?php

namespace App\Exports;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OrdersExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(protected array $filters, protected User $user) {}

    public function query(): Builder
    {
        return Order::query()
            ->with('kasir:id,name')
            ->visibleTo($this->user)
            ->filter($this->filters)
            ->latest('transaction_time');
    }

    public function headings(): array
    {
        return ['No. Pesanan', 'Tanggal', 'Kasir', 'Pelanggan', 'Jumlah Item', 'Subtotal', 'Diskon', 'Pajak', 'Total', 'Pembayaran', 'Status'];
    }

    /** @param  Order  $order */
    public function map($order): array
    {
        return [
            $order->order_number,
            Date::dateTimeToExcel($order->transaction_time),
            $order->kasir->name ?? '',
            $order->customer_name,
            (int) $order->total_item,
            (float) $order->subtotal,
            (float) $order->discount,
            (float) $order->tax,
            (float) $order->total_price,
            $order->paymentLabel(),
            $order->statusLabel(),
        ];
    }

    public function columnFormats(): array
    {
        $rupiah = '"Rp" #,##0';

        return [
            'B' => 'dd/mm/yyyy hh:mm',
            'F' => $rupiah, 'G' => $rupiah, 'H' => $rupiah, 'I' => $rupiah,
            'E' => NumberFormat::FORMAT_NUMBER,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DBEAFE']]]];
    }
}
