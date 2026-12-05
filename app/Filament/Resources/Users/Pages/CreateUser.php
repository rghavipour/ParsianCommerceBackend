<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Support\Text\PersianNormalizer;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['mobile']) && is_string($data['mobile'])) {
            $data['mobile'] = PersianNormalizer::normalizeMobile($data['mobile']);
        }

        return $data;
    }
}
