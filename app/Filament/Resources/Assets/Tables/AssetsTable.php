<?php

namespace App\Filament\Resources\Assets\Tables;

use App\Exports\AssetsExport;
use App\Imports\AssetsImport;
use App\Models\{Asset, User};
use Closure;
use DomainException;
use Filament\Actions\{Action, DeleteAction, EditAction};
use Filament\Forms\Components\{FileUpload, Select, TextInput, Textarea};
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\{Auth, Route, Storage};
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;

class AssetsTable
{
    private static function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private static function jalankan(Closure $aksi): void
    {
        try {
            $aksi();
            Notification::make()->title('Berhasil')->success()->send();
        } catch (DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    private static function staff(): bool
    {
        return (bool) self::currentUser()?->isStaff();
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'location', 'activeAssignment.user']))
            ->headerActions([
                Action::make('ekspor')
                    ->label('Ekspor Excel')
                    ->visible(fn () => self::staff())
                    ->action(fn () => Excel::download(new AssetsExport(), 'aset.xlsx')),

                Action::make('impor')
                    ->label('Impor Excel')
                    ->visible(fn () => self::staff())
                    ->schema([
                        FileUpload::make('file')
                            ->label('File Excel')
                            ->disk('local')
                            ->directory('imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                            ])
                            ->required(),
                    ])
                    ->action(fn (array $data) => self::jalankan(function () use ($data) {
                        $path = (string) $data['file'];

                        try {
                            Excel::import(new AssetsImport(), $path, 'local');
                        } catch (ValidationException $e) {
                            $row = $e->failures()[0]->row() ?? '?';

                            throw new DomainException('Impor gagal di baris ' . $row);
                        } finally {
                            Storage::disk('local')->delete($path);
                        }
                    })),
            ])
            ->columns([
                TextColumn::make('asset_code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Kategori')->sortable(),
                TextColumn::make('location.name')->label('Lokasi')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Asset::STATUSES[$state] ?? $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'tersedia' => 'success',
                        'dipakai' => 'info',
                        'diservis' => 'warning',
                        'dihapuskan' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('activeAssignment.user.name')->label('Pemakai')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')->options(Asset::STATUSES),
                SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name'),
            ])
            ->recordActions([
                Action::make('detail')
                    ->visible(fn () => Route::has('assets.show'))
                    ->url(fn (Asset $record) => route('assets.show', $record)),

                Action::make('serahkan')
                    ->visible(fn (Asset $record) => self::staff() && $record->status === 'tersedia')
                    ->schema([
                        Select::make('user_id')->label('Kepada')->required()->searchable()
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')),
                        TextInput::make('kondisi'),
                        Textarea::make('catatan'),
                    ])
                    ->action(fn (Asset $record, array $data) => self::jalankan(
                        fn () => $record->serahkan(
                            (int) $data['user_id'],
                            $data['kondisi'] ?? null,
                            $data['catatan'] ?? null,
                        ))),

                Action::make('kembalikan')
                    ->visible(fn (Asset $record) => self::staff() && $record->activeAssignment !== null)
                    ->schema([TextInput::make('kondisi')])
                    ->action(fn (Asset $record, array $data) => self::jalankan(
                        fn () => $record->kembalikan($data['kondisi'] ?? null))),

                Action::make('bukaServis')->label('Buka servis')
                    ->visible(fn (Asset $record) => self::staff() && ! in_array($record->status, ['diservis', 'dihapuskan'], true))
                    ->schema([
                        Select::make('type')->label('Jenis')->required()
                            ->options(['rutin' => 'Perawatan rutin', 'perbaikan' => 'Perbaikan']),
                        Textarea::make('problem')->label('Masalah'),
                    ])
                    ->action(fn (Asset $record, array $data) => self::jalankan(function () use ($record, $data) {
                        $userId = self::currentUser()?->id;
                        if ($userId === null) {
                            throw new DomainException('User tidak terautentikasi.');
                        }

                        $record->bukaServis($userId, $data['type'], $data['problem'] ?? null);
                    })),

                Action::make('tutupServis')->label('Tutup servis')
                    ->visible(fn (Asset $record) => self::staff() && $record->status === 'diservis')
                    ->schema([
                        Select::make('result')->label('Hasil')->required()
                            ->options(['baik' => 'Baik', 'rusak' => 'Masih rusak']),
                        Textarea::make('action')->label('Tindakan')->required(),
                        TextInput::make('cost')->label('Biaya')->numeric()->default(0),
                        TextInput::make('vendor'),
                    ])
                    ->action(fn (Asset $record, array $data) => self::jalankan(
                        fn () => $record->tutupServis(
                            $data['result'],
                            $data['action'],
                            (float) ($data['cost'] ?? 0),
                            $data['vendor'] ?? null,
                        ))),

                Action::make('label')
                    ->visible(fn () => self::staff() && Route::has('assets.label'))
                    ->url(fn (Asset $record) => route('assets.label', $record))
                    ->openUrlInNewTab(),

                EditAction::make(),
                DeleteAction::make()->label('Arsipkan')
                    ->visible(fn (Asset $record) => (bool) self::currentUser()?->isAdmin()
                        && ! in_array($record->status, ['dipakai', 'diservis'], true)),
            ]);
    }
}
