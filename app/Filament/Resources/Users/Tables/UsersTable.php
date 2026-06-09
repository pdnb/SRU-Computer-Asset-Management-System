<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Filament\Support\EnumOptions;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('ชื่อ-นามสกุล')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('อีเมล')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('role')
                    ->label('บทบาท')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->color(fn (UserRole $state): string => match ($state) {
                        UserRole::Admin => 'danger',
                        UserRole::Staff => 'info',
                        UserRole::User => 'gray',
                    })
                    ->sortable(),
                IconColumn::make('oauth_sub')
                    ->label('OAuth')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => filled($record->oauth_sub))
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label('สร้างเมื่อ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('แก้ไขล่าสุด')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('role')
                    ->label('บทบาท')
                    ->options(EnumOptions::for(UserRole::class)),
                TernaryFilter::make('is_active')
                    ->label('เปิดใช้งาน'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (Collection $records): void {
                            self::guardProtectedUsers($records);
                        }),
                ]),
            ]);
    }

    /**
     * @param  Collection<int, User>  $records
     */
    public static function guardProtectedUsers(Collection $records): void
    {
        $authId = auth()->id();

        if ($records->contains(fn (User $user): bool => $user->id === $authId)) {
            Notification::make()
                ->title('ไม่สามารถลบบัญชีของตนเองได้')
                ->danger()
                ->send();

            throw new Halt;
        }

        $remainingAdmins = User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->whereNotIn('id', $records->pluck('id'))
            ->count();

        if ($remainingAdmins === 0) {
            Notification::make()
                ->title('ต้องมีผู้ดูแลระบบอย่างน้อย 1 คนที่เปิดใช้งาน')
                ->danger()
                ->send();

            throw new Halt;
        }
    }
}
