<?php

declare(strict_types=1);

use Sng\Solradmin\Controller\AdminController;

return [
    'system_solradmin' => [
        'parent' => 'system',
        'extensionName' => 'solradmin',
        'labels' => [
            'title' => 'LLL:EXT:solradmin/Resources/Private/Language/locallang.xlf:module.title',
        ],
        'iconIdentifier' => 'solradmin-main',
        'controllerActions' => [
            AdminController::class => 'list,detail,delete',
        ],
    ],
];
