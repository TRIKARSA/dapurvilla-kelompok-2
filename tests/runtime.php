<?php

foreach (['pdo_pgsql', 'intl', 'gd', 'zip', 'bcmath'] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, "Required runtime extension missing: $extension\n");
        exit(1);
    }
}

if (!gd_info()['WebP Support']) {
    fwrite(STDERR, "GD must support the existing WebP catalogue images\n");
    exit(1);
}

echo "PHP extensions and WebP support verified\n";
