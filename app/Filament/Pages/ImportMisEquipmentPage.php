<?php

namespace App\Filament\Pages;

use App\Data\MisImportFilters;
use App\Enums\EquipmentCategory;
use App\Filament\Support\EnumOptions;
use App\Filament\Support\MisEquipmentImportSession;
use App\Filament\Support\MisImportFormSchema;
use App\Support\EquipmentPlaceOptions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ImportMisEquipmentPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'นำเข้าครุภัณฑ์อื่นๆ จาก MIS';

    protected static ?string $title = 'นำเข้าครุภัณฑ์อื่นๆ จาก MIS';

    protected static string|UnitEnum|null $navigationGroup = 'ครุภัณฑ์';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $slug = 'import-mis-equipment';

    protected string $view = 'filament.pages.import-mis-equipment';

    public ?string $assetcode = null;

    public ?string $slcode = null;

    public ?string $received_from = null;

    public ?string $received_to = null;

    public ?string $assetstatus = null;

    public ?string $default_status = null;

    public bool $update_existing = true;

    public ?string $category = null;

    public ?string $place = null;

    public function mount(): void
    {
        $this->category = EquipmentCategory::Other->value;
        $this->default_status = MisImportFormSchema::defaultFormState()['default_status'];

        if ($payload = MisEquipmentImportSession::get()) {
            foreach ($payload as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->{$key} = $value;
                }
            }
        }
    }

    public function importForm(Schema $schema): Schema
    {
        return $schema->components([
            MisImportFormSchema::filterSection(),
            Section::make('ปลายทางการนำเข้า')
                ->description('ทุกรายการในรอบนี้จะถูกกำหนดหมวดหมู่และตำแหน่งตามที่เลือก')
                ->schema([
                    Select::make('category')
                        ->label('หมวดหมู่ครุภัณฑ์')
                        ->options(EnumOptions::for(EquipmentCategory::class))
                        ->required()
                        ->native(false),
                    Select::make('place')
                        ->label('ตำแหน่ง (ไม่บังคับ)')
                        ->options(fn (): array => EquipmentPlaceOptions::options())
                        ->searchable()
                        ->placeholder('— ไม่ระบุ (คลัง) —')
                        ->native(false),
                ])
                ->columns(2),
        ]);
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

        MisEquipmentImportSession::store($this->formPayload());

        $this->redirect(ImportMisEquipmentPreviewPage::getUrl(), navigate: true);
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
            'category' => $this->category,
            'place' => $this->place,
        ];
    }
}
