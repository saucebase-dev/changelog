<?php

use Saucebase\Core\Facades\Navigation;
use Saucebase\Core\Navigation\Section;

Navigation::add('Changelog', fn () => route('changelog.index'), function (Section $section) {
    $section->attributes([
        'group' => 'landing',
        'slug' => 'changelog',
        'icon' => 'changelog',
        'order' => 3,
        'active' => fn () => request()->routeIs('changelog.*'),
    ]);
});
