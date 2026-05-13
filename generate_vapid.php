<?php
require __DIR__ . '/vendor/autoload.php';

use Minishlink\WebPush\VAPID;

$vapid = VAPID::createVapidKeys();

echo "PUBLIC KEY:\n";
echo $vapid['publicKey'] . "\n\n";

echo "PRIVATE KEY:\n";
echo $vapid['privateKey'] . "\n";
