<?php
// Existing installations retain their machine-local configuration unchanged.
if (getenv('APP_CONTAINER') !== '1') return require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/models/ContainerSettings.php';
return ContainerSettings::load();
