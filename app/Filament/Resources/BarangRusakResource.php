<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BarangRusakResource\Pages;
use App\Models\Asset;
use App\Models\BarangRusak;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BarangRusakResource extends Resource
{
    protected static ?string $model = BarangRusak::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'Barang Rusak';

    protected static ?string $modelLabel = 'Barang Rusak';

    protected static ?string $pluralModelLabel = 'Barang Rusak';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'barang-rusak';

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Detail Barang Rusak')
                ->schema([
                    Infolists\Components\TextEntry::make('date')
                        ->label('Tanggal Rusak')
                        ->date('d/m/Y'),
                    Infolists\Components\TextEntry::make('asset.code')
                        ->label('Kode Aset'),
                    Infolists\Components\TextEntry::make('asset.name')
                        ->label('Nama Aset'),
                    Infolists\Components\TextEntry::make('qty')
                        ->label('Jumlah Rusak')
                        ->badge()
                        ->color('warning'),
                    Infolists\Components\TextEntry::make('location')
                        ->label('Lokasi Penyimpanan')
                        ->placeholder('-'),
                    Infolists\Components\TextEntry::make('creator.name')
                        ->label('Diinput oleh'),
                    Infolists\Components\TextEntry::make('notes')
                        ->label('Catatan')
                        ->placeholder('-')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Infolists\Components\Section::make('Serial Number yang Rusak')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('serialNumbers')
                        ->label('')
                        ->schema([
                            Infolists\Components\TextEntry::make('serial_number')->label('Serial Number'),
                        ])
                        ->columns(1),
                ])
                ->visible(fn($record) => $record->serialNumbers()->count() > 0)
                ->collapsible(),
        ]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('asset_id')
                ->label('Aset')
                ->relationship('asset', 'name')
                ->getOptionLabelFromRecordUsing(fn(Asset $record) => "{$record->code} — {$record->name} (stok: {$record->qty})")
                ->searchable(['code', 'name'])
                ->preload()
                ->required()
                ->live()
                ->disabled(fn(?BarangRusak $record) => $record !== null)
                ->afterStateUpdated(fn(Set $set) => $set('serial_number_ids', [])),

            Forms\Components\DatePicker::make('date')
                ->label('Tanggal Rusak')
                ->required()
                ->default(now()),

            Forms\Components\TextInput::make('location')
                ->label('Lokasi Penyimpanan')
                ->maxLength(255),

            Forms\Components\Select::make('serial_number_ids')
                ->label('Pilih Serial Number yang rusak')
                ->multiple()
                ->options(function (Get $get) {
                    $assetId = $get('asset_id');
                    if (! $assetId) {
                        return [];
                    }

                    $asset = Asset::find($assetId);
                    if (! $asset) {
                        return [];
                    }

                    $currentRecordId = request()->route('record');

                    return $asset->serialNumbers()
                        ->where(function ($q) use ($currentRecordId) {
                            $q->where('status', 'in');

                            if ($currentRecordId) {
                                $q->orWhere('barang_rusak_id', $currentRecordId);
                            }
                        })
                        ->pluck('serial_number', 'id');
                })
                ->live()
                ->afterStateUpdated(fn(Set $set, ?array $state) => $set('qty', count($state ?? [])))
                ->visible(fn(Get $get) => static::assetHasSerial($get('asset_id')))
                ->helperText('Hanya SN dengan status "tersedia" yang muncul.'),

            Forms\Components\TextInput::make('qty')
                ->label('Jumlah Rusak')
                ->numeric()
                ->minValue(1)
                ->required()
                ->live()
                ->disabled(fn(Get $get) => static::assetHasSerial($get('asset_id')))
                ->dehydrated(true)
                ->helperText(fn(Get $get) => static::assetHasSerial($get('asset_id'))
                    ? 'Otomatis mengikuti jumlah SN yang dipilih.'
                    : 'Tidak boleh melebihi stok yang tersedia.'),

            Forms\Components\Textarea::make('notes')
                ->label('Catatan')
                ->columnSpanFull(),
        ]);
    }

    protected static function assetHasSerial(?int $assetId): bool
    {
        if (! $assetId) {
            return false;
        }

        return (bool) Asset::find($assetId)?->has_serial_number;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')->label('Tanggal')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('asset.code')->label('Kode Aset'),
                Tables\Columns\TextColumn::make('asset.name')->label('Nama Aset'),
                Tables\Columns\TextColumn::make('qty')->label('Qty')->badge()->color('warning'),
                Tables\Columns\TextColumn::make('location')->label('Lokasi')->placeholder('-'),
                Tables\Columns\TextColumn::make('creator.name')->label('Diinput oleh'),
            ])
            ->filters([
                Filter::make('rentang_tanggal')
                    ->label('Rentang Tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('date_to')
                            ->label('Sampai Tanggal')
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['date_from'] ?? null, fn($q, $v) => $q->whereDate('date', '>=', $v))
                            ->when($data['date_to'] ?? null, fn($q, $v) => $q->whereDate('date', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators[] = 'Dari: ' . \Carbon\Carbon::parse($data['date_from'])->format('d/m/Y');
                        }
                        if ($data['date_to'] ?? null) {
                            $indicators[] = 'Sampai: ' . \Carbon\Carbon::parse($data['date_to'])->format('d/m/Y');
                        }
                        return $indicators;
                    }),

                SelectFilter::make('asset_id')
                    ->label('Aset')
                    ->relationship('asset', 'name')
                    ->getOptionLabelFromRecordUsing(fn(Asset $record) => "{$record->code} — {$record->name}")
                    ->preload()
                    ->placeholder('Semua Aset'),

                SelectFilter::make('location')
                    ->label('Lokasi')
                    ->options(fn() => BarangRusak::whereNotNull('location')
                        ->where('location', '!=', '')
                        ->distinct()
                        ->orderBy('location')
                        ->pluck('location', 'location')
                        ->toArray())
                    ->placeholder('Semua Lokasi'),
            ])
            ->filtersLayout(Tables\Enums\FiltersLayout::AboveContent)
            ->headerActions([
                Tables\Actions\Action::make('cetak_laporan')
                    ->label('Cetak Laporan')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(function ($livewire) {
                        $filters = $livewire->tableFilters ?? [];
                        $params = [];

                        if (! empty($filters['rentang_tanggal']['date_from'])) {
                            $params['date_from'] = $filters['rentang_tanggal']['date_from'];
                        }
                        if (! empty($filters['rentang_tanggal']['date_to'])) {
                            $params['date_to'] = $filters['rentang_tanggal']['date_to'];
                        }
                        if (! empty($filters['asset_id']['value'])) {
                            $params['asset_id'] = $filters['asset_id']['value'];
                        }
                        if (! empty($filters['location']['value'])) {
                            $params['location'] = $filters['location']['value'];
                        }

                        return route('laporan.barang-rusak', $params);
                    })
                    ->openUrlInNewTab(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat'),
                Tables\Actions\EditAction::make()
                    ->visible(fn() => auth()->user()->isPimpinan()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn() => auth()->user()->isPimpinan()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn() => auth()->user()->isPimpinan()),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBarangRusaks::route('/'),
            'create' => Pages\CreateBarangRusak::route('/create'),
            'edit' => Pages\EditBarangRusak::route('/{record}/edit'),
            'view' => Pages\ViewBarangRusak::route('/{record}'),
        ];
    }

    public static function canEdit($record): bool
    {
        return auth()->user()->isPimpinan();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()->isPimpinan();
    }
}
