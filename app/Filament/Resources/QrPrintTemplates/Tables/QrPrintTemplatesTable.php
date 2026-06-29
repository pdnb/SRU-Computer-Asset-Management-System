<?php

namespace App\Filament\Resources\QrPrintTemplates\Tables;

use App\Enums\QrPrintTemplateType;
use App\Filament\Resources\QrPrintTemplates\QrPrintTemplateResource;
use App\Filament\Resources\QrPrintTemplates\Support\QrPrintTemplateGuard;
use App\Models\QrPrintTemplate;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class QrPrintTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('ชื่อ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('ประเภท')
                    ->formatStateUsing(fn (QrPrintTemplateType $state): string => $state->label())
                    ->badge()
                    ->color(fn (QrPrintTemplateType $state): string => match ($state) {
                        QrPrintTemplateType::Asset => 'info',
                        QrPrintTemplateType::Desk => 'warning',
                    })
                    ->sortable(),
                IconColumn::make('is_default')
                    ->label('Default')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('label_size')
                    ->label('ขนาด label')
                    ->state(fn (QrPrintTemplate $record): string => sprintf(
                        '%s × %s mm',
                        $record->label_width_mm,
                        $record->label_height_mm,
                    )),
                TextColumn::make('sheet_layout')
                    ->label('กระดาษ')
                    ->state(fn (QrPrintTemplate $record): string => sprintf(
                        '%s %s · %s คอล',
                        strtoupper($record->sheet_paper),
                        config('qr_print.sheet_orientations.'.$record->sheet_orientation, $record->sheet_orientation),
                        $record->sheet_columns,
                    )),
                TextColumn::make('updated_at')
                    ->label('แก้ไขล่าสุด')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('type')
            ->filters([
                SelectFilter::make('type')
                    ->label('ประเภท')
                    ->options(collect(QrPrintTemplateType::cases())
                        ->mapWithKeys(fn (QrPrintTemplateType $type): array => [$type->value => $type->label()])
                        ->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('duplicate')
                    ->label('สำเนา')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->action(function (QrPrintTemplate $record, Action $action): void {
                        $copy = $record->replicate(['is_default']);
                        $copy->name = $record->name.' (สำเนา)';
                        $copy->is_default = false;
                        $copy->save();

                        Notification::make()
                            ->title('สร้างสำเนา template แล้ว')
                            ->success()
                            ->send();

                        $action->redirect(QrPrintTemplateResource::getUrl('edit', ['record' => $copy]));
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(fn ($records) => QrPrintTemplateGuard::preventDeletingDefaults($records)),
                    ForceDeleteBulkAction::make()
                        ->before(fn ($records) => QrPrintTemplateGuard::preventDeletingDefaults($records)),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
