<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.0.4 leaves the search and its preview to SuperAdmin only.
 * Settings stay as they are.
 */
function upgrade_module_1_0_4($module)
{
    $module->sendInstallNotice('upgrade');

    return true;
}
