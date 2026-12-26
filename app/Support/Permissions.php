<?php

namespace App\Support;

/** The one place that says what each staff role may do. The admin JavaScript is given a copy. */
class Permissions
{
    public const SUPER = 'super_admin';

    public const ROLES = [
        'super_admin' => ['label' => 'Super admin', 'badge' => 'badge-accent', 'desc' => 'Full access: content, people, settings, audit log, trash.'],
        'editor' => ['label' => 'Editor', 'badge' => 'badge-neutral', 'desc' => 'Creates and publishes content and books. No users, settings or staff.'],
        'moderator' => ['label' => 'Moderator', 'badge' => 'badge-warning', 'desc' => 'Reviews comments and reports, warns and suspends listeners.'],
        'sheikh' => ['label' => 'Sheikh account', 'badge' => 'badge-success', 'desc' => 'Sees and edits only their own lectures, series, books and stats.'],
    ];

    public const ABILITIES = [
        'super_admin' => ['*'],
        'editor' => ['content.view', 'content.edit', 'content.publish', 'content.delete', 'books.manage', 'analytics.view', 'trash.restore', 'comments.view'],
        'moderator' => ['content.view', 'comments.view', 'comments.moderate', 'reports.manage', 'users.view', 'users.warn', 'users.suspend'],
        'sheikh' => ['content.view', 'content.edit', 'content.publish', 'books.manage', 'analytics.view', 'comments.view'],
    ];

    /** Admin page => roles that may open it. A page missing here is closed to everyone but the super admin. */
    public const PAGES = [
        'dashboard' => ['super_admin', 'editor', 'moderator', 'sheikh'],
        'artists' => ['super_admin', 'editor', 'sheikh'],
        'albums' => ['super_admin', 'editor', 'sheikh'],
        'tracks' => ['super_admin', 'editor', 'sheikh'],
        'lecture-editor' => ['super_admin', 'editor', 'sheikh'],
        'books' => ['super_admin', 'editor', 'sheikh'],
        'genres' => ['super_admin', 'editor'],
        'playlists' => ['super_admin', 'editor'],
        'featured' => ['super_admin', 'editor'],
        'users' => ['super_admin', 'moderator'],
        'comments' => ['super_admin', 'editor', 'moderator', 'sheikh'],
        'moderation' => ['super_admin', 'moderator'],
        'reports' => ['super_admin', 'editor', 'sheikh'],
        'downloads' => ['super_admin', 'editor', 'sheikh'],
        'roles' => ['super_admin'],
        'audit' => ['super_admin'],
        'trash' => ['super_admin', 'editor'],
        'settings' => ['super_admin'],
    ];

    public static function canPage(string $role, string $page): bool
    {
        return $role === self::SUPER || in_array($role, self::PAGES[$page] ?? [], true);
    }

    public static function can(string $role, string $ability): bool
    {
        $abilities = self::ABILITIES[$role] ?? [];

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }
}
