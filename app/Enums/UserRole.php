<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Vendor = 'vendor';
    case Finance = 'finance';
    case Admin = 'admin';

    public function label(): string
    {
        return (string) __('enums.user_role.'.$this->value);
    }

    public function isStaff(): bool
    {
        return in_array($this, [self::Vendor, self::Finance, self::Admin], true);
    }

    public function canManageCatalog(): bool
    {
        return in_array($this, [self::Vendor, self::Admin], true);
    }

    public function canReviewReceipts(): bool
    {
        return in_array($this, [self::Finance, self::Admin], true);
    }
}
