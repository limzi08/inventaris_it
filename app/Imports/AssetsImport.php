<?php

namespace App\Imports;

use App\Models\{Asset, Category, Location};
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\{ToModel, WithHeadingRow, WithValidation};

class AssetsImport implements ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row): ?Model
    {
        return new Asset([
            'name' => $row['nama'],
            'category_id' => Category::where('code', $row['kode_kategori'])->value('id'),
            'location_id' => Location::where('name', $row['lokasi'])->value('id'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => 'required',
            'kode_kategori' => 'required|exists:categories,code',
            'lokasi' => 'required|exists:locations,name',
        ];
    }
}
