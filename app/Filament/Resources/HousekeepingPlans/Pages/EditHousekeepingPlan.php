<?php

namespace App\Filament\Resources\HousekeepingPlans\Pages;

use App\Filament\Resources\HousekeepingPlans\Actions\PlanReportAction;
use App\Filament\Resources\HousekeepingPlans\HousekeepingPlanResource;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHousekeepingPlan extends EditRecord
{
    protected static string $resource = HousekeepingPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PlanReportAction::preview(),
            PlanReportAction::download(),
            DeleteAction::make(),
            ...SoftDeleteActions::restoreActions(),
        ];
    }
}
