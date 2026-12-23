<?php

namespace App\Filament\Resources\Assets\Schemas;

use Filament\Forms\Components\{DatePicker, KeyValue, Select, TextInput};
use Filament\Schemas\Schema;

class AssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama')
                ->required()
                ->maxLength(255),

            Select::make('category_id')
                ->label('Kategori')
                ->relationship('category', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->disabledOn('edit'),

            Select::make('location_id')
                ->label('Lokasi')
                ->relationship('location', 'name')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('brand')
                ->label('Merek')
                ->maxLength(120),

            TextInput::make('model')
                ->label('Model')
                ->maxLength(120),

            TextInput::make('serial_number')
                ->label('Nomor Seri')
                ->maxLength(120)
                ->unique(ignoreRecord: true),

            DatePicker::make('purchase_date')
                ->label('Tanggal beli'),

            DatePicker::make('warranty_until')
                ->label('Garansi sampai')
                ->afterOrEqual('purchase_date'),

            KeyValue::make('specs')
                ->label('Spesifikasi')
                ->helperText('Jangan menyimpan password perangkat atau Wi-Fi.'),
        ]);
    }
}
