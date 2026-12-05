<?php

namespace App\Enums;

enum CategorySegment: string
{
    case Industrial = 'industrial';
    case Automotive = 'automotive';

    public function label(): string
    {
        return (string) __('enums.category_segment.'.$this->value);
    }
}
