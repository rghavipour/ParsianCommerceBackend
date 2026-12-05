<?php

namespace App\Filament\Resources\Users\Pages;

use App\Exceptions\DomainException;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use App\Support\Text\PersianNormalizer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['mobile']) && is_string($data['mobile'])) {
            $data['mobile'] = PersianNormalizer::normalizeMobile($data['mobile']);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $actor */
        $actor = auth()->user();

        /** @var User $target */
        $target = $record;

        try {
            return app(UserAdminService::class)->updateUser($actor, $target, $data);
        } catch (DomainException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            $this->halt();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('revoke_tokens')
                ->label((string) __('admin.actions.revoke_tokens'))
                ->icon(Heroicon::OutlinedArrowRightOnRectangle)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription((string) __('admin.actions.revoke_tokens_confirm'))
                ->action(function (User $record): void {
                    $count = app(UserAdminService::class)->revokeAllTokens($record);

                    Notification::make()
                        ->success()
                        ->title((string) __('admin.notifications.tokens_revoked', ['count' => $count]))
                        ->send();
                }),
        ];
    }
}
