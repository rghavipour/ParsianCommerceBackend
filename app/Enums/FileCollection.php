<?php

namespace App\Enums;

enum FileCollection: string
{
    case Gallery = 'gallery';
    case Datasheet = 'datasheet';
    case Drawing = 'drawing';
    case Certificate = 'certificate';

    public function label(): string
    {
        return (string) __('enums.file_collection.'.$this->value);
    }
}
