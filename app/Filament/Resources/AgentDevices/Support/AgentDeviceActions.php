<?php

namespace App\Filament\Resources\AgentDevices\Support;

use App\Enums\AssetType;
use App\Models\AgentDevice;
use App\Models\Asset;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/** action ที่ใช้ร่วมกันทั้งในตารางและหน้าดูรายละเอียดเครื่อง */
class AgentDeviceActions
{
    public static function linkAsset(): Action
    {
        return Action::make('linkAsset')
            ->label('ผูกครุภัณฑ์')
            ->icon(Heroicon::OutlinedLink)
            ->color('gray')
            ->modalHeading('ผูกเครื่องกับครุภัณฑ์ (เคส)')
            ->fillForm(fn (AgentDevice $record): array => ['asset_id' => $record->asset_id])
            ->schema([
                Select::make('asset_id')
                    ->label('ครุภัณฑ์')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, AgentDevice $record): array => Asset::query()
                        ->where('type', AssetType::CaseUnit)
                        ->where(fn (Builder $q) => $q
                            ->where('asset_code', 'like', "%{$search}%")
                            ->orWhere('serial_number', 'like', "%{$search}%"))
                        ->where(fn (Builder $q) => $q
                            ->whereDoesntHave('agentDevice')
                            ->orWhere('id', $record->asset_id))
                        ->orderBy('asset_code')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Asset $asset) => [$asset->id => "{$asset->asset_code} — {$asset->brand} {$asset->model}"])
                        ->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Asset::find($value)?->asset_code)
                    ->placeholder('— ไม่ผูก —')
                    ->helperText('ค้นหาด้วยรหัสครุภัณฑ์หรือหมายเลขเครื่อง'),
            ])
            ->action(function (AgentDevice $record, array $data): void {
                $record->update(['asset_id' => $data['asset_id'] ?: null]);

                Notification::make()->title('บันทึกการผูกครุภัณฑ์แล้ว')->success()->send();
            });
    }

    public static function revoke(): Action
    {
        return Action::make('revoke')
            ->label('เพิกถอนสิทธิ์')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('เครื่องนี้จะส่งข้อมูลเข้าระบบไม่ได้อีก และลงทะเบียนซ้ำไม่ได้จนกว่าจะลบรายการเครื่องออก')
            ->visible(fn (AgentDevice $record): bool => ! $record->isRevoked())
            ->action(function (AgentDevice $record): void {
                $record->update(['revoked_at' => now()]);

                Notification::make()->title('เพิกถอนสิทธิ์เครื่องแล้ว')->success()->send();
            });
    }

    public static function delete(): DeleteAction
    {
        return DeleteAction::make()
            ->label('ลบรายการเครื่อง')
            ->modalDescription('ลบข้อมูลเครื่อง ประวัติการใช้งาน และรายการซอฟต์แวร์ — agent จะลงทะเบียนใหม่ได้เมื่อรีสตาร์ท service');
    }
}
