<?php

namespace App\Filament\Resources\BarangRusakResource\Pages;

use App\Filament\Resources\BarangRusakResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewBarangRusak extends ViewRecord
{
    protected static string $resource = BarangRusakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn() => auth()->user()->isPimpinan()),
        ];
    }
}
