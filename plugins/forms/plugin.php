<?php

declare(strict_types=1);

// Guide to this file: docs/plugins.md
return [
    'widgets' => [
        'forms' => [
            'label' => t('forms.widget'),
            'fields' => [
                'form' => [
                    'type' => 'select',
                    'label' => t('forms.form'),
                    'options' => ['' => t('forms.choose')] + (new FormsRepository())->names(),
                    'required' => true,
                ],
            ],
            'css' => ['css/forms.css'],
            'js' => ['js/forms.js'],
        ],
    ],
    // Public endpoints below /plugin/forms
    'routes' => [
        'POST /{id}' => [FormsController::class, 'submit'],
        'GET /keep-alive' => [FormsController::class, 'keepAlive'],
    ],
    // Admin pages below /admin/plugins/forms/forms
    'admin' => [
        'forms' => [
            'label' => t('forms.title'),
            'routes' => [
                'GET /' => [FormsAdminController::class, 'index'],
                'GET /create' => [FormsAdminController::class, 'create'],
                'POST /' => [FormsAdminController::class, 'store'],
                'GET /{id}/edit' => [FormsAdminController::class, 'edit'],
                'POST /{id}' => [FormsAdminController::class, 'update'],
                'POST /{id}/delete' => [FormsAdminController::class, 'destroy'],
                'GET /{id}/submissions' => [FormsSubmissionAdminController::class, 'index'],
                'GET /submissions/{id}' => [FormsSubmissionAdminController::class, 'show'],
                'POST /submissions/{id}/delete' => [FormsSubmissionAdminController::class, 'destroy'],
            ],
        ],
    ],
];
