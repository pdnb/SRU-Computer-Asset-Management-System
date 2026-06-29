<?php

namespace App\Filament\Resources\QrPrintTemplates;

use App\Filament\Resources\QrPrintTemplates\Pages\CreateQrPrintTemplate;
use App\Filament\Resources\QrPrintTemplates\Pages\EditQrPrintTemplate;
use App\Filament\Resources\QrPrintTemplates\Pages\ListQrPrintTemplates;
use App\Filament\Resources\QrPrintTemplates\Schemas\QrPrintTemplateForm;
use App\Filament\Resources\QrPrintTemplates\Tables\QrPrintTemplatesTable;
use App\Models\QrPrintTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class QrPrintTemplateResource extends Resource
{
    protected static ?string $model = QrPrintTemplate::class;

    protected static ?string $navigationLabel = 'Template พิมพ์ QR';

    protected static ?string $modelLabel = 'Template พิมพ์ QR';

    protected static ?string $pluralModelLabel = 'Template พิมพ์ QR';

    protected static string|UnitEnum|null $navigationGroup = 'การจัดการระบบ';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return QrPrintTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QrPrintTemplatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQrPrintTemplates::route('/'),
            'create' => CreateQrPrintTemplate::route('/create'),
            'edit' => EditQrPrintTemplate::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
