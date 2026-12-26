<?php

// Menu entries for the shared layouts.
return [
    'primary' => [
        ['id' => 'home', 'label' => 'Home', 'path' => '', 'icon' => 'home'],
        ['id' => 'discover', 'label' => 'Discover', 'path' => 'discover', 'icon' => 'compass'],
        ['id' => 'browse', 'label' => 'Browse', 'path' => 'search', 'icon' => 'grid'],
        ['id' => 'new-releases', 'label' => 'New Lectures', 'path' => 'discover#new', 'icon' => 'sparkle'],
        ['id' => 'trending', 'label' => 'Trending', 'path' => 'discover#trending', 'icon' => 'trendingUp'],
        ['id' => 'genres', 'label' => 'Topics', 'path' => 'discover#genres', 'icon' => 'tag'],
        ['id' => 'books', 'label' => 'Books', 'path' => 'books', 'icon' => 'book'],
    ],
    'library' => [
        ['id' => 'library', 'label' => 'My Library', 'path' => 'library', 'icon' => 'library'],
        ['id' => 'liked', 'label' => 'Liked Lectures', 'path' => 'liked', 'icon' => 'heart'],
        ['id' => 'albums', 'label' => 'Series', 'path' => 'library#albums', 'icon' => 'disc'],
        ['id' => 'my-books', 'label' => 'My Books', 'path' => 'library#books', 'icon' => 'book'],
        ['id' => 'following', 'label' => 'Following', 'path' => 'following', 'icon' => 'userPlus'],
        ['id' => 'playlists', 'label' => 'Collections', 'path' => 'library#playlists', 'icon' => 'layers'],
        ['id' => 'downloads', 'label' => 'Downloads & storage', 'path' => 'downloads', 'icon' => 'download'],
        ['id' => 'offline', 'label' => 'Offline Lectures', 'path' => 'offline', 'icon' => 'cloudOff'],
        ['id' => 'history', 'label' => 'Recently Played', 'path' => 'history', 'icon' => 'clock'],
    ],
    'mobile' => [
        ['id' => 'home', 'label' => 'Home', 'path' => '', 'icon' => 'home'],
        ['id' => 'discover', 'label' => 'Discover', 'path' => 'discover', 'icon' => 'compass'],
        ['id' => 'search', 'label' => 'Search', 'path' => 'search', 'icon' => 'search'],
        ['id' => 'library', 'label' => 'Library', 'path' => 'library', 'icon' => 'library'],
        ['id' => 'profile', 'label' => 'Profile', 'path' => 'profile', 'icon' => 'users'],
    ],
    'admin' => [
        'Overview' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'path' => 'admin/dashboard', 'icon' => 'grid'],
        ],
        'Content' => [
            ['id' => 'artists', 'label' => 'Sheikhs', 'path' => 'admin/artists', 'icon' => 'users'],
            ['id' => 'albums', 'label' => 'Series', 'path' => 'admin/albums', 'icon' => 'disc'],
            ['id' => 'tracks', 'label' => 'Lectures', 'path' => 'admin/tracks', 'icon' => 'layers'],
            ['id' => 'books', 'label' => 'Books', 'path' => 'admin/books', 'icon' => 'book', 'badge' => 'draftBooks'],
            ['id' => 'genres', 'label' => 'Topics', 'path' => 'admin/genres', 'icon' => 'tag'],
            ['id' => 'playlists', 'label' => 'Collections', 'path' => 'admin/playlists', 'icon' => 'library'],
            ['id' => 'featured', 'label' => 'Featured Content', 'path' => 'admin/featured', 'icon' => 'star'],
        ],
        'Community' => [
            ['id' => 'users', 'label' => 'Users', 'path' => 'admin/users', 'icon' => 'users'],
            ['id' => 'comments', 'label' => 'Comments', 'path' => 'admin/comments', 'icon' => 'message'],
            ['id' => 'moderation', 'label' => 'Moderation', 'path' => 'admin/moderation', 'icon' => 'flag', 'badge' => 'moderation'],
        ],
        'Insights' => [
            ['id' => 'reports', 'label' => 'Analytics', 'path' => 'admin/reports', 'icon' => 'bar'],
            ['id' => 'downloads', 'label' => 'Downloads & storage', 'path' => 'admin/downloads', 'icon' => 'download'],
        ],
        'System' => [
            ['id' => 'roles', 'label' => 'Staff & roles', 'path' => 'admin/roles', 'icon' => 'lock'],
            ['id' => 'audit', 'label' => 'Audit log', 'path' => 'admin/audit', 'icon' => 'clock'],
            ['id' => 'trash', 'label' => 'Trash', 'path' => 'admin/trash', 'icon' => 'trash', 'badge' => 'trash'],
            ['id' => 'settings', 'label' => 'Settings', 'path' => 'admin/settings', 'icon' => 'settings'],
        ],
    ],
];
