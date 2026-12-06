<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Filters\TrashedFilter;

/**
 * Kumpulan action soft delete yang dipakai bersama oleh tabel & edit page.
 * Restore dan force-delete hanya ditampilkan untuk super admin.
 */
class SoftDeleteActions
{
    public static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super_admin');
    }

    public static function trashedFilter(): TrashedFilter
    {
        return TrashedFilter::make();
    }

    /**
     * @return array<int, Action>
     */
    public static function recordActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make()->visible(fn (): bool => static::isSuperAdmin()),
            RestoreAction::make()->visible(fn (): bool => static::isSuperAdmin()),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function bulkActions(): array
    {
        return [
            DeleteBulkAction::make(),
            ForceDeleteBulkAction::make()->visible(fn (): bool => static::isSuperAdmin()),
            RestoreBulkAction::make()->visible(fn (): bool => static::isSuperAdmin()),
        ];
    }

    /**
     * @return array<int, BulkActionGroup>
     */
    public static function toolbarActions(): array
    {
        return [
            BulkActionGroup::make(static::bulkActions()),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function restoreActions(): array
    {
        return [
            ForceDeleteAction::make()->visible(fn (): bool => static::isSuperAdmin()),
            RestoreAction::make()->visible(fn (): bool => static::isSuperAdmin()),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function headerActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make()->visible(fn (): bool => static::isSuperAdmin()),
            RestoreAction::make()->visible(fn (): bool => static::isSuperAdmin()),
        ];
    }
}
