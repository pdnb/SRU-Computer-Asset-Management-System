<?php

namespace App\Filament\Resources\QrPrintTemplates\Pages;

use App\Filament\Resources\QrPrintTemplates\Concerns\MutatesQrPrintTemplateFormData;
use App\Filament\Resources\QrPrintTemplates\QrPrintTemplateResource;
use App\Filament\Resources\QrPrintTemplates\Support\QrPrintTemplateGuard;
use App\Models\QrPrintTemplate;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditQrPrintTemplate extends EditRecord
{
    use MutatesQrPrintTemplateFormData;

    protected static string $resource = QrPrintTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewPdf')
                ->label('ดู PDF ตัวอย่าง')
                ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                ->url(fn (QrPrintTemplate $record): string => route('qr.print.template.preview', $record))
                ->openUrlInNewTab(),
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
            DeleteAction::make()
                ->before(fn (QrPrintTemplate $record) => QrPrintTemplateGuard::preventDeletingDefaults(collect([$record]))),
            ForceDeleteAction::make()
                ->before(fn (QrPrintTemplate $record) => QrPrintTemplateGuard::preventDeletingDefaults(collect([$record]))),
            RestoreAction::make(),
        ];
    }
}
