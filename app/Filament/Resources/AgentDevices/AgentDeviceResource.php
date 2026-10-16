<?php

namespace App\Filament\Resources\AgentDevices;

use App\Filament\Resources\AgentDevices\Pages\ListAgentDevices;
use App\Filament\Resources\AgentDevices\Pages\ViewAgentDevice;
use App\Filament\Resources\AgentDevices\RelationManagers\CommandsRelationManager;
use App\Filament\Resources\AgentDevices\RelationManagers\SoftwareRelationManager;
use App\Filament\Resources\AgentDevices\Schemas\AgentDeviceInfolist;
use App\Filament\Resources\AgentDevices\Tables\AgentDevicesTable;
use App\Models\AgentDevice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AgentDeviceResource extends Resource
{
    protected static ?string $model = AgentDevice::class;

    protected static ?string $navigationLabel = 'มอนิเตอร์เครื่องคอมพิวเตอร์';

    protected static ?string $modelLabel = 'เครื่องคอมพิวเตอร์';

    protected static ?string $pluralModelLabel = 'มอนิเตอร์เครื่องคอมพิวเตอร์';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $recordTitleAttribute = 'hostname';

    protected static ?string $slug = 'agent-devices';

    public static function infolist(Schema $schema): Schema
    {
        return AgentDeviceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgentDevicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'commands' => CommandsRelationManager::class,
            'software' => SoftwareRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAgentDevices::route('/'),
            'view' => ViewAgentDevice::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $offline = AgentDevice::query()->offline()->whereNull('revoked_at')->count();

        return $offline > 0 ? (string) $offline : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'เครื่องที่ออฟไลน์';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }
}
