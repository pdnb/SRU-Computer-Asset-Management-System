<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (User $record): void {
                    UsersTable::guardProtectedUsers(collect([$record]));
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        /** @var User $record */
        $record = $this->getRecord();

        if ($record->is(auth()->user()) && ! ($this->data['is_active'] ?? true)) {
            Notification::make()
                ->title('ไม่สามารถระงับบัญชีของตนเองได้')
                ->danger()
                ->send();

            throw new Halt;
        }

        if (
            $record->role === UserRole::Admin
            && ($this->data['role'] ?? null) !== UserRole::Admin->value
            && $this->wouldRemoveLastActiveAdmin($record)
        ) {
            Notification::make()
                ->title('ต้องมีผู้ดูแลระบบอย่างน้อย 1 คนที่เปิดใช้งาน')
                ->danger()
                ->send();

            throw new Halt;
        }

        if (
            $record->role === UserRole::Admin
            && ($this->data['is_active'] ?? true) === false
            && $this->wouldRemoveLastActiveAdmin($record)
        ) {
            Notification::make()
                ->title('ต้องมีผู้ดูแลระบบอย่างน้อย 1 คนที่เปิดใช้งาน')
                ->danger()
                ->send();

            throw new Halt;
        }
    }

    private function wouldRemoveLastActiveAdmin(User $record): bool
    {
        return User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->whereKeyNot($record->id)
            ->doesntExist();
    }
}
