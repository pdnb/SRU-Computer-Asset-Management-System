<?php

namespace App\Services;

use App\Filament\Resources\Desks\DeskResource;
use App\Models\Desk;
use App\Models\Room;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Harvirsidhu\FilamentCards\CardGroup;
use Harvirsidhu\FilamentCards\CardItem;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class RoomDeskCardBuilder
{
    /**
     * สร้าง Collection ของ CardGroup 3 กลุ่ม: สรุปสถานะ / โต๊ะผู้สอน / โต๊ะผู้เรียน
     *
     * @return Collection<int, CardGroup>
     */
    public static function groupsForRoom(Room $room): Collection
    {
        $layout = RoomDeskGridLayout::forRoom($room);

        $all = collect();
        if ($layout['instructor']) {
            $all->push($layout['instructor']);
        }
        $all = $all->merge($layout['students']);

        $counts = RoomDeskGridLayout::summaryCounts($all);

        return collect([
            static::summaryGroup($counts),
            static::instructorGroup($layout['instructor']),
            static::studentsGroup($layout['students'], $room),
        ]);
    }

    /**
     * กลุ่มสรุปสถานะ 4 การ์ด (disabled, ไม่มีลิงก์)
     *
     * @param  array{green: int, yellow: int, red: int, gray: int}  $counts
     */
    public static function summaryGroup(array $counts): CardGroup
    {
        $items = [
            CardItem::make('javascript:void(0);')
                ->label('พร้อมใช้')
                ->badge((string) $counts['green'])
                ->badgeColor('success')
                ->color('success')
                ->alignment(Alignment::Center),

            CardItem::make('javascript:void(0);')
                ->label('มีปัญหา')
                ->badge((string) $counts['yellow'])
                ->badgeColor('warning')
                ->color('warning')
                ->alignment(Alignment::Center),

            CardItem::make('javascript:void(0);')
                ->label('วิกฤต')
                ->badge((string) $counts['red'])
                ->badgeColor('danger')
                ->color('danger')
                ->alignment(Alignment::Center),

            CardItem::make('javascript:void(0);')
                ->label('ว่าง / ไม่ครบ')
                ->badge((string) $counts['gray'])
                ->badgeColor('gray')
                ->color('gray')
                ->alignment(Alignment::Center),
        ];

        return CardGroup::make('สรุปสถานะ')
            ->schema($items)
            ->columns(4)
            ->compact();
    }

    /**
     * กลุ่มโต๊ะผู้สอน (desk_number = 0) หรือ placeholder ถ้าไม่มี
     */
    public static function instructorGroup(?Desk $desk): CardGroup
    {
        $schema = $desk
            ? [static::deskCard($desk)]
            : [
                CardItem::make('javascript:void(0);')
                    ->label('ไม่มีโต๊ะ 0')
                    ->description('ยังไม่มีโต๊ะผู้สอนในห้องนี้')
                    ->disabled()
                    ->alignment(Alignment::Center),
            ];

        return CardGroup::make('โต๊ะผู้สอน')
            ->schema($schema);
    }

    /**
     * กลุ่มโต๊ะผู้เรียน (desk_number > 0) responsive grid
     *
     * @param  Collection<int, Desk>  $students
     */
    public static function studentsGroup(Collection $students, Room $room): CardGroup
    {
        $schema = $students->map(fn (Desk $desk) => static::deskCard($desk))->all();

        $label = "โต๊ะผู้เรียน ({$students->count()} โต๊ะ)";

        return CardGroup::make($label)
            ->description('จุดซ้าย = เคส  |  จุดขวา = จอ  ·  คลิกโต๊ะเพื่อแก้ไข')
            ->schema($schema);
    }

    /**
     * สร้าง CardItem แสดงหมายเลขโต๊ะ + สถานะเคส/จอ ลิงก์ไปหน้าแก้ไขโต๊ะ
     */
    public static function deskCard(Desk $desk): CardItem
    {
        $caseLabel = $desk->caseAsset?->status->label()    ?? 'ไม่มีเคส';
        $monLabel  = $desk->monitorAsset?->status->label() ?? 'ไม่มีจอ';
        $color     = static::trafficLightToFilamentColor($desk->aggregateTrafficLightColor());

        return CardItem::make(DeskResource::getUrl('edit', ['record' => $desk]))
            ->label("โต๊ะ {$desk->desk_number}")
            ->description("เคส: {$caseLabel} | จอ: {$monLabel}")
            ->color($color)
            ->openUrlInNewTab()
            ->alignment(Alignment::Justify);
    }

    /**
     * แปลงสีไฟจราจรของโต๊ะเป็น Filament color string
     */
    public static function trafficLightToFilamentColor(string $color): string
    {
        return match ($color) {
            'green'  => 'success',
            'yellow' => 'warning',
            'red'    => 'danger',
            default  => 'gray',
        };
    }
}
