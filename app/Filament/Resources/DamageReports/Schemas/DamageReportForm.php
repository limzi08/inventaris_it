<?php

namespace App\Filament\Resources\DamageReports\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class DamageReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('description')
                ->label('Deskripsi Kerusakan')
                ->disabled()
                ->dehydrated(false),

            Select::make('status')
                ->label('Status')
                ->required()
                ->options([
                    'baru' => 'Baru',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                ]),
        ]);
    }
}
