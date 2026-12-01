<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

ExtensionManagementUtility::addTypoScriptSetup(
    "@import 'EXT:solradmin/Configuration/TypoScript/setup.typoscript'"
);
