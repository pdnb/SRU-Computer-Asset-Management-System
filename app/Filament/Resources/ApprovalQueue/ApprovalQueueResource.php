<?php

namespace App\Filament\Resources\ApprovalQueue;

use App\Filament\Resources\ApprovalQueue\Pages\ListApprovalQueue;
use App\Filament\Resources\ApprovalQueue\Tables\ApprovalQueueTable;
use App\Models\ApprovalQueueEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ApprovalQueueResource extends Resource
{
    protected static ?string $model = ApprovalQueueEntry::class;

    protected static ?string $navigationLabel = 'คิวอนุมัติ';

    protected static ?string $modelLabel = 'คำขออนุมัติ';

    protected static ?string $pluralModelLabel = 'คิวอนุมัติ';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $slug = 'approval-queue';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return ApprovalQueueTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApprovalQueue::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ApprovalQueueEntry::pendingQuery()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
