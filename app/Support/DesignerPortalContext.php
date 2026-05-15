<?php

namespace App\Support;

class DesignerPortalContext
{
    public static function contributorUser()
    {
        return auth('photobook_contributor')->user();
    }

    public static function centralUser()
    {
        return auth()->user();
    }

    public static function isCentralSuperUser(): bool
    {
        $user = self::centralUser();

        return (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole(['owner', 'admin']));
    }

    public static function isDesignerAdmin(): bool
    {
        $contributor = self::contributorUser();

        return (bool) ($contributor && $contributor->role === 'admin_desainer');
    }
}
