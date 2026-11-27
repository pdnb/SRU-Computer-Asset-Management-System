<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Services\RoomDeskCardBuilder;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class RoomDashboard extends Page
{
    use InteractsWithRecord;

    protected static string $resource = RoomResource::class;

    /** ใช้ view ของ harvirsidhu/filament-cards โดยตรง */
    protected string $view = 'harvirsidhu-filament-cards::pages.cards-page';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        static::authorizeResourceAccess();
    }

    public function getTitle(): string|Htmlable
    {
        return "แดชบอร์ด — {$this->getRecord()->name}";
    }

    public function getSubheading(): string|Htmlable|null
    {
        $inspector = $this->getRecord()->inspector;

        return 'ผู้รับผิดชอบตรวจห้อง: '.($inspector?->name ?? 'ยังไม่กำหนด');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label('แก้ไขห้อง')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(fn () => RoomResource::getUrl('edit', ['record' => $this->getRecord()]))
                ->color('gray'),
        ];
    }

    public function getBreadcrumbs(): array
    {
        $record = $this->getRecord();

        return [
            RoomResource::getUrl() => 'ห้องเรียน',
            RoomResource::getUrl('edit', ['record' => $record]) => $record->name,
            'แดชบอร์ด',
        ];
    }

    /**
     * ส่งข้อมูลให้ cards-page.blade.php ของ filament-cards
     */
    protected function getViewData(): array
    {
        return [
            'groups' => RoomDeskCardBuilder::groupsForRoom($this->getRecord()),
            'pageColumns' => 4,
            'alignment' => Alignment::Between,
            'isIconInlined' => false,
            'iconSize' => IconSize::Small,
            'iconPosition' => IconPosition::After,
            'isSearchable' => false,
            'searchPlaceholder' => '',
        ];
    }
}
