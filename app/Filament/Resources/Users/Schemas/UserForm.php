<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Filament\Support\EnumOptions;
use App\Models\User;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลผู้ใช้งาน')
                    ->schema([
                        TextInput::make('name')
                            ->label('ชื่อ-นามสกุล')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('อีเมล')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('role')
                            ->label('บทบาท')
                            ->options(EnumOptions::for(UserRole::class))
                            ->default(UserRole::User->value)
                            ->required()
                            ->native(false),
                        Toggle::make('is_active')
                            ->label('เปิดใช้งาน')
                            ->default(true),
                        Placeholder::make('oauth_sub')
                            ->label('UApp OAuth')
                            ->content(fn (?User $record): string => filled($record?->oauth_sub)
                                ? 'เชื่อมต่อแล้ว'
                                : 'ยังไม่เชื่อมต่อ')
                            ->visible(fn (?User $record): bool => $record !== null),
                    ])
                    ->columns(2),
                Section::make('รหัสผ่าน')
                    ->description('เว้นว่างได้หากผู้ใช้เข้าสู่ระบบผ่าน UApp OAuth เท่านั้น')
                    ->schema([
                        TextInput::make('password')
                            ->label('รหัสผ่าน')
                            ->password()
                            ->revealable()
                            ->confirmed()
                            ->maxLength(255)
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        TextInput::make('password_confirmation')
                            ->label('ยืนยันรหัสผ่าน')
                            ->password()
                            ->revealable()
                            ->dehydrated(false),
                    ])
                    ->columns(2),
            ]);
    }
}
