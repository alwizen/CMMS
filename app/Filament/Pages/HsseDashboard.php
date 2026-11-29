<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\HsseRecentInspectionsWidget;
use App\Filament\Widgets\HsseStatsOverviewWidget;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class HsseDashboard extends BaseDashboard
{
    use HasPageShield;

    protected static string $routePath = 'hsse-dashboard';

    protected static ?string $title = 'HSSE Dashboard';

    protected static ?string $navigationLabel = 'HSSE Dashboard';

    protected static string|UnitEnum|null $navigationGroup = 'HSSE';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['spv_hsse', 'ftm', 'super_admin']) ?? false;
    }

    public function getTitle(): string|Htmlable
    {
        return 'HSSE Dashboard';
    }

    public function getHeading(): string|Htmlable
    {
        return 'HSSE Dashboard';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Inspection bulanan HSSE — '.now()->translatedFormat('F Y');
    }

    public function getWidgets(): array
    {
        return [
            HsseRecentInspectionsWidget::class,
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            HsseStatsOverviewWidget::class,
        ];
    }
}
