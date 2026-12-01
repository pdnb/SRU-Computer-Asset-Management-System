<?php

namespace App\Filament\Pages;

use App\Data\ImportMisPreviewRow;
use App\Data\MisImportFilters;
use App\Enums\EquipmentCategory;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Support\MisEquipmentImportSession;
use App\Services\ImportMisEquipment;
use App\Services\ImportMisEquipmentPreview;
use App\Support\EquipmentPlaceOptions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ImportMisEquipmentPreviewPage extends Page
{
    protected static ?string $navigationLabel = 'Preview นำเข้าครุภัณฑ์อื่นๆ';

    protected static ?string $title = 'Preview นำเข้าครุภัณฑ์อื่นๆ จาก MIS';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $slug = 'import-mis-equipment/preview';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.import-mis-equipment-preview';

    public int $previewPage = 1;

    public int $previewPerPage = 50;

    public function mount(): void
    {
        if (! MisEquipmentImportSession::has()) {
            $this->redirect(ImportMisEquipmentPage::getUrl(), navigate: true);
        }
    }

    public function previewResult(): ImportMisEquipmentPreview
    {
        $payload = MisEquipmentImportSession::get();

        if ($payload === null) {
            return ImportMisEquipmentPreview::empty(no_filter: true);
        }

        return app(ImportMisEquipment::class)->preview(MisImportFilters::fromArray($payload));
    }

    public function totalPreviewPages(): int
    {
        $preview = $this->previewResult();

        if ($preview->rows === []) {
            return 1;
        }

        return (int) max(1, ceil(count($preview->rows) / $this->previewPerPage));
    }

    /**
     * @return list<ImportMisPreviewRow>
     */
    public function paginatedPreviewRows(): array
    {
        $preview = $this->previewResult();
        $offset = ($this->previewPage - 1) * $this->previewPerPage;

        return array_slice($preview->rows, $offset, $this->previewPerPage);
    }

    public function goToPreviewPage(int $page): void
    {
        $this->previewPage = max(1, min($page, $this->totalPreviewPages()));
    }

    public function previousPreviewPage(): void
    {
        $this->goToPreviewPage($this->previewPage - 1);
    }

    public function nextPreviewPage(): void
    {
        $this->goToPreviewPage($this->previewPage + 1);
    }

    public function categoryLabel(): string
    {
        $category = EquipmentCategory::tryFrom((string) (MisEquipmentImportSession::get()['category'] ?? ''));

        return $category?->label() ?? '—';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('แก้ไขตัวกรอง')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(ImportMisEquipmentPage::getUrl()),
            Action::make('confirmImport')
                ->label('ยืนยันนำเข้า')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('ยืนยันนำเข้าครุภัณฑ์อื่นๆ จาก MIS')
                ->modalDescription(fn (): string => $this->previewResult()->summaryText())
                ->disabled(fn (): bool => $this->confirmImportDisabled())
                ->action(fn (ImportMisEquipment $importService) => $this->confirmImport($importService)),
        ];
    }

    public function confirmImportDisabled(): bool
    {
        $preview = $this->previewResult();

        return $preview->hasError()
            || $preview->no_filter
            || ($preview->create_count + $preview->update_count) === 0;
    }

    public function confirmImport(ImportMisEquipment $importService): void
    {
        $payload = MisEquipmentImportSession::get();

        if ($payload === null) {
            $this->redirect(ImportMisEquipmentPage::getUrl(), navigate: true);

            return;
        }

        $category = EquipmentCategory::tryFrom((string) ($payload['category'] ?? '')) ?? EquipmentCategory::Other;
        $place = EquipmentPlaceOptions::resolve($payload['place'] ?? null);

        $result = $importService->import(MisImportFilters::fromArray($payload), $category, $place['room_id'], $place['location_id']);

        MisEquipmentImportSession::forget();

        Notification::make()
            ->title('นำเข้าสำเร็จ')
            ->body($result->successMessage())
            ->success()
            ->send();

        if ($result->errors !== []) {
            Notification::make()
                ->title('พบข้อผิดพลาดบางแถว')
                ->body(implode("\n", array_slice($result->errors, 0, 5)))
                ->warning()
                ->send();
        }

        $this->redirect(EquipmentResource::getUrl('index'), navigate: true);
    }
}
