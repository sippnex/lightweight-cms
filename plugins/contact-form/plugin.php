<?php

declare(strict_types=1);

// Guide to this file: docs/plugins.md
return [
    'widgets' => [
        'contact-form' => [
            'label' => t('contact-form.widget'),
            'css' => ['css/contact-form.css'],
        ],
    ],
    // Public endpoints below /plugin/contact-form
    'routes' => [
        'POST /submit' => [ContactFormController::class, 'submit'],
    ],
    // Admin pages below /admin/plugins/contact-form/messages
    'admin' => [
        'messages' => [
            'label' => t('contact-form.messages'),
            'routes' => [
                'GET /' => [ContactFormAdminController::class, 'index'],
                'GET /{id}' => [ContactFormAdminController::class, 'show'],
                'POST /{id}/delete' => [ContactFormAdminController::class, 'destroy'],
            ],
        ],
    ],
];
