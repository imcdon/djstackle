<?php

declare(strict_types=1);

/**
 * Print a random order_print_hmac_secret for shop-config.php
 */
echo bin2hex(random_bytes(32)) . PHP_EOL;