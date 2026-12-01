<?php

namespace App\Filament\Resources\RepairTickets;

use App\Filament\Resources\RepairTickets\Pages\EditRepairTicket;
use App\Filament\Resources\RepairTickets\Pages\ListRepairTickets;
use App\Filament\Resources\RepairTickets\Tables\RepairTicketsTable;
use App\Models\RepairTicket;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RepairTicketResource extends Resource
{
    protected static ?string $model = RepairTicket::class;

    protected static ?string $navigationLabel = 'ใบงานซ่อม';

    protected static ?string $modelLabel = 'ใบงานซ่อม';

    protected static ?string $pluralModelLabel = 'ใบงานซ่อม';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $recordTitleAttribute = 'ticket_no';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return RepairTicketsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRepairTickets::route('/'),
            // 'edit'  => EditRepairTicket::route('/{record}/edit'),
        ];
    }
}
