<?php

namespace App\Exports;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\{FromQuery, WithHeadings, WithMapping};

class AssetsExport implements FromQuery, WithHeadings, WithMapping
{
    public function query(): Builder
    {
        return Asset::query()->with(['category', 'location', 'activeAssignment.user']);
    }

    public function headings(): array
    {
        return ['Kode', 'Nama', 'Kategori', 'Lokasi', 'Status', 'Pemakai'];
    }

    /**
     * @param  Asset  $asset
     */
    public function map($asset): array
    {
        return [
            $asset->asset_code,
            $asset->name,
            $asset->category?->name ?? '-',
            $asset->location?->name ?? '-',
            Asset::STATUSES[$asset->status] ?? $asset->status,
            $asset->activeAssignment?->user?->name ?? '-',
        ];
    }
}
