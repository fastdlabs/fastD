<?php

$bootstrap = require __DIR__ . '/swoole.php';
$bootstrap['swoole'] = __DIR__ . '/../ws/config/swoole.php';

return $bootstrap;
