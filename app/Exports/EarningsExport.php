<?php

namespace App\Exports;

use App\Models\Restaurant;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EarningsExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(
        private Restaurant $restaurant,
        private array $summary,
        private Collection $records,
        private string $label,
    ) {
    }

    public function array(): array
    {
        $rows = [
            [$this->restaurant->name.' — Earnings report'],
            ['Period', $this->label],
            [],
            ['Summary', 'Amount'],
            ['Total sales (incl. credit)', $this->summary['total_sales']],
            ['Direct sales', $this->summary['direct_sales']],
            ['Khata credit sales (not received)', $this->summary['khata_credit_sales']],
            ['Cash received', $this->summary['cash_received']],
            ['Digital payments received', $this->summary['digital_received']],
            ['Khata payments collected', $this->summary['khata_collected']],
            ['Total collected', $this->summary['total_collected']],
            ['Outstanding khata balance (current)', $this->summary['outstanding_khata']],
            [],
            ['Date', 'Type', 'Method', 'Received?', 'Amount', 'Description'],
        ];

        foreach ($this->records as $r) {
            $rows[] = [
                $r->record_date->format('Y-m-d'), $r->typeLabel(), ucfirst($r->payment_method),
                $r->is_received ? 'Yes' : 'No (credit)', (float) $r->amount, $r->description,
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'size' => 14]], 4 => ['font' => ['bold' => true]], 14 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Earnings';
    }
}
