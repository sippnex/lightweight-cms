<?php

declare(strict_types=1);

// Guide to this file: docs/plugins.md
return [
    'widgets' => [
        'calendar' => [
            'label' => t('calendar.widget'),
            'fields' => [
                'compact' => ['type' => 'checkbox', 'label' => t('calendar.compact')],
                'limit' => ['type' => 'number', 'label' => t('calendar.limit'), 'default' => 4, 'min' => 1],
                'more_href' => ['type' => 'url', 'label' => t('calendar.more_link'), 'hint' => '/page/events'],
            ],
            'css' => ['css/calendar.css'],
            'js' => ['js/calendar.js'],
        ],
    ],
    'collections' => [
        'events' => [
            'label' => t('calendar.events'),
            'sort' => 'date',
            'fields' => [
                'date' => ['type' => 'date', 'label' => t('calendar.event_date'), 'required' => true],
                'title' => ['label' => t('calendar.event_title'), 'required' => true],
                'location' => ['label' => t('calendar.event_location')],
            ],
        ],
    ],
];
