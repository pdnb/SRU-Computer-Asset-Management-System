<?php

namespace App\Filament\Pages;

use App\Data\MisImportFilters;
use App\Filament\Support\MisImportFormSchema;
use App\Filament\Support\MisImportSession;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ImportMisAssetsPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'นำเข้าจาก MIS';

    protected static ?string $title = 'นำเข้าครุภัณฑ์จาก MIS';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $slug = 'import-mis-assets';

    protected string $view = 'filament.pages.import-mis-assets';

    public ?string $assetcode = null;

    public ?string $slcode = null;

    public ?string $received_from = null;

    public ?string $received_to = null;

    public ?string $assetstatus = null;

    public ?string $default_status = null;

    public bool $update_existing = true;

    public ?string $split_mode = null;

    public ?string $single_type = null;

    /** @var list<string> */
    public array $case_keywords = [];

    /** @var list<string> */
    public array $monitor_keywords = [];

    public ?string $unmatched_policy = null;

    public function mount(): void
    {
        foreach (MisImportFormSchema::defaultFormState() as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }

        if ($payload = MisImportSession::get()) {
            foreach ($payload as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->{$key} = $value;
                }
            }
        }
    }

    public function importForm(Schema $schema): Schema
    {
        return $schema->components(MisImportFormSchema::sections());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('ดู Preview')
                ->icon(Heroicon::OutlinedEye)
                ->color('primary')
                ->action(fn () => $this->submitPreview()),
        ];
    }

    public function submitPreview(): void
    {
        $filters = MisImportFilters::fromArray($this->formPayload());

        if (! $filters->hasAnyFilter()) {
            Notification::make()
                ->title('กรุณาระบุตัวกรองก่อน')
                ->body('ต้องระบุตัวกรองอย่างน้อย 1 ตัว เพื่อป้องกันการดึงข้อมูลทั้งหมดจาก MIS')
                ->warning()
                ->send();

            return;
        }

        MisImportSession::store($this->formPayload());

        $this->redirect(ImportMisAssetsPreviewPage::getUrl(), navigate: true);
    }

    /**
     * @return array<string, mixed>
     */
    public function formPayload(): array
    {
        return [
            'assetcode' => $this->assetcode,
            'slcode' => $this->slcode,
            'received_from' => $this->received_from,
            'received_to' => $this->received_to,
            'assetstatus' => $this->assetstatus,
            'default_status' => $this->default_status,
            'update_existing' => $this->update_existing,
            'split_mode' => $this->split_mode,
            'single_type' => $this->single_type,
            'case_keywords' => $this->case_keywords,
            'monitor_keywords' => $this->monitor_keywords,
            'unmatched_policy' => $this->unmatched_policy,
        ];
    }
}
