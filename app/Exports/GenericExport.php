<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class GenericExport implements FromCollection, WithHeadings, WithStyles
{
    public function __construct(
        private Collection $data,
        private array $headings
    ) {}

    public function collection(): Collection { return $this->data; }

    public function headings(): array { return $this->headings; }

    public function styles(Worksheet $sheet): array
    {
        return [
            // Bold header row
            1 => ['font' => ['bold' => true]],
        ];
    }
}