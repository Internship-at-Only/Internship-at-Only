<?php

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses(
    'review.field',
    [
        'Review\\Field\\ReviewCProp' => 'lib/field/reviewcprop.php',
        'Review\\Field\\UserField\\ReviewUF' => 'lib/userfield/reviewuf.php',
    ]
);