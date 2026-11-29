<?php

namespace App\Filament\App\Resources\HsseMonthlyInspections\Pages;

use App\Filament\App\Resources\HsseMonthlyInspections\HsseMonthlyInspectionResource;
use App\Filament\Resources\HsseMonthlyInspections\Schemas\HsseMonthlyInspectionInfolist;
use App\Models\HsseMonthlyInspection;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

class ViewHsseMonthlyInspection extends ViewRecord
{
    protected static string $resource = HsseMonthlyInspectionResource::class;

    public function resolveRecord(int|string $key): HsseMonthlyInspection
    {
        return HsseMonthlyInspectionResource::getEloquentQuery()
            ->with(['approvedBy', 'finalApprovedBy', 'generatedBy'])
            ->findOrFail($key);
    }

    public function infolist(Schema $schema): Schema
    {
        return HsseMonthlyInspectionInfolist::configure($schema);
    }
}
