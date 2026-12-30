<?php
declare(strict_types=1);
require __DIR__ . '/commun.php'; pme_wordpress(); file_put_contents(dirname(__DIR__) . '/docs/openapi.json', wp_json_encode(PME\Api::openapi(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"); echo count(PME\Api::routes()) . " routes décrites.\n";
