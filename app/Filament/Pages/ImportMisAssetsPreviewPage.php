<?php

namespace App\Filament\Pages;

use App\Data\ImportMisPreviewRow;
use App\Data\MisImportFilters;
use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Support\MisImportFormSchema;
use App\Filament\Support\MisImportSession;
use App\Services\ImportMisAssets;
use App\Services\ImportMisAssetsPreview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ImportMisAssetsPreviewPage extends Page
{
    protected static ?string $navigationLabel = 'Preview นำเข้า MIS';

    protected static ?string $title = 'Preview นำเข้าจาก MIS';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $slug = 'import-mis-assets/preview';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.import-mis-assets-preview';

    public int $previewPage = 1;

    public int $previewPerPage = 50;

    public function mount(): void
    {
        if (! MisImportSession::has()) {
            $this->redirect(ImportMisAssetsPage::getUrl(), navigate: true);
        }
    }

    public function previewResult(): ImportMisAssetsPreview
    {
        $payload = MisImportSession::get();

        if ($payload === null) {
            return ImportMisAssetsPreview::empty(no_filter: true);
        }

        return app(ImportMisAssets::class)->preview(
            MisImportFilters::fromArray($payload),
            MisImportFormSchema::splitConfigFromForm($payload),
        );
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('แก้ไขตัวกรอง')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(ImportMisAssetsPage::getUrl()),
            Action::make('confirmImport')
                ->label('ยืนยันนำเข้า')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('ยืนยันนำเข้าครุภัณฑ์จาก MIS')
                ->modalDescription(fn (): string => $this->previewResult()->summaryText())
                ->disabled(fn (): bool => $this->confirmImportDisabled())
                ->action(fn (ImportMisAssets $importService) => $this->confirmImport($importService)),
        ];
    }

    public function confirmImportDisabled(): bool
    {
        $preview = $this->previewResult();

        return $preview->hasError()
            || $preview->no_filter
            || ($preview->create_count + $preview->update_count) === 0;
    }

    public function confirmImport(ImportMisAssets $importService): void
    {
        $payload = MisImportSession::get();

        if ($payload === null) {
            $this->redirect(ImportMisAssetsPage::getUrl(), navigate: true);

            return;
        }

        $result = $importService->import(
            MisImportFilters::fromArray($payload),
            MisImportFormSchema::splitConfigFromForm($payload),
        );

        MisImportSession::forget();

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

        $this->redirect(AssetResource::getUrl('index'), navigate: true);
    }
}
