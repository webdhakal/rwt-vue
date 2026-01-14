<?php

namespace App\Enums;

enum UserRoleEnum: string
{
    case SUPERADMIN     = 'superadmin';
    case MANAGER        = 'manager';
    case CONTENTCREATOR = 'content_creator';
    case ADMIN          = 'admin';
        // case VENDOR       = 'vendor';
        // case COMPANY      = 'company';
    case DELIVERY_MAN = 'delivery_man';
    case CUSTOMER     = 'customer';
    case STAFF        = 'staff';

    public static function allAdmins(): array
    {
        return [
            self::SUPERADMIN->value,
            self::ADMIN->value
        ];
    }

    public static function adminRoleUser(): array
    {
        return [
            self::SUPERADMIN->value,
            self::MANAGER->value,
            self::CONTENTCREATOR->value,
            self::DELIVERY_MAN->value
        ];
    }

    public static function admins(): array
    {
        return [
            self::ADMIN->value
        ];
    }

    public static function superAdmin(): array
    {
        return [
            self::SUPERADMIN->value
        ];
    }

    public static function vendors(): array
    {
        return [
            // self::VENDOR->value
        ];
    }

    public static function sites(): array
    {
        return [
            self::ADMIN->value,
        ];
    }

    public static function internalUser(): array
    {
        return [
            self::ADMIN->value,
            self::STAFF->value,
            self::DELIVERY_MAN->value,
        ];
    }

    public static function registeredUser(): array
    {
        return [
            self::CUSTOMER->value,
        ];
    }
}
