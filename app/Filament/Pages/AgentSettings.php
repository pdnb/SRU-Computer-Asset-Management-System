<?php

namespace App\Filament\Pages;

use App\Services\AgentSettingsPin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use RuntimeException;
use UnitEnum;

/** ตั้งค่ากลางของ SRU Asset Agent — ตอนนี้มี PIN สำหรับเข้าหน้าตั้งค่าในไอคอน tray */
class AgentSettings extends Page
{
    protected static ?string $navigationLabel = 'ตั้งค่า Agent';

    protected static ?string $title = 'ตั้งค่า Agent';

    protected static string|UnitEnum|null $navigationGroup = 'การจัดการระบบ';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $slug = 'agent-settings';

    protected string $view = 'filament.pages.agent-settings';

    public ?string $pin = null;

    public ?string $pin_confirmation = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function pinForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('PIN หน้าตั้งค่าในไอคอน tray')
                    ->description('เจ้าหน้าที่ใช้ PIN นี้ที่เครื่องลูกเพื่อเปลี่ยนรหัสครุภัณฑ์ / URL เซิร์ฟเวอร์ — เครื่องจะได้รับ PIN ใหม่ภายในประมาณ 15 วินาทีเมื่อออนไลน์ และจำไว้ใช้ได้แม้ต่อเซิร์ฟเวอร์ไม่ได้')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->schema([
                        Text::make(fn (): string => $this->pinStatusText())
                            ->color(fn (): string => AgentSettingsPin::hash() ? 'gray' : 'warning')
                            ->columnSpanFull(),
                        TextInput::make('pin')
                            ->label('PIN ใหม่')
                            ->password()
                            ->revealable()
                            ->required()
                            ->regex('/^\d{4,8}$/')
                            ->validationMessages(['regex' => 'PIN ต้องเป็นตัวเลข 4–8 หลัก'])
                            ->extraInputAttributes(['inputmode' => 'numeric', 'autocomplete' => 'new-password']),
                        TextInput::make('pin_confirmation')
                            ->label('ยืนยัน PIN')
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('pin')
                            ->validationMessages(['same' => 'PIN ทั้งสองช่องไม่ตรงกัน'])
                            ->extraInputAttributes(['inputmode' => 'numeric', 'autocomplete' => 'new-password']),
                    ])
                    ->columns(2)
                    ->footerActions([
                        Action::make('savePin')
                            ->label('บันทึก PIN')
                            ->icon(Heroicon::OutlinedCheck)
                            ->action(fn () => $this->savePin()),
                    ]),
            ]);
    }

    public function pinStatusText(): string
    {
        $updatedAt = AgentSettingsPin::updatedAt();

        if (! $updatedAt) {
            return 'ยังไม่ได้ตั้ง PIN — หน้าตั้งค่าในเครื่องจะใช้ PIN ที่กำหนดตอนติดตั้ง (ถ้ามี)';
        }

        $updatedBy = AgentSettingsPin::updatedBy();

        return 'เปลี่ยนล่าสุด '.$updatedAt->timezone(config('app.timezone'))->format('d/m/Y H:i')
            .($updatedBy ? " โดย {$updatedBy->name}" : '');
    }

    public function savePin(): void
    {
        $this->validate([
            'pin' => ['required', 'regex:/^\d{4,8}$/'],
            'pin_confirmation' => ['required', 'same:pin'],
        ], [
            'pin.regex' => 'PIN ต้องเป็นตัวเลข 4–8 หลัก',
            'pin_confirmation.same' => 'PIN ทั้งสองช่องไม่ตรงกัน',
        ]);

        try {
            AgentSettingsPin::set($this->pin, auth()->user());
        } catch (RuntimeException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        $this->reset('pin', 'pin_confirmation');

        Notification::make()
            ->title('บันทึก PIN แล้ว')
            ->body('เครื่องที่ออนไลน์จะได้รับ PIN ใหม่ภายในประมาณ 15 วินาที')
            ->success()
            ->send();
    }
}
