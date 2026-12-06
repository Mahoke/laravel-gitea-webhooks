<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

$coverage = require __DIR__.'/../.phpunit.cache/coverage.php';
$report = $coverage->getReport();
$metrics = [
    'Lines' => [$report->numberOfExecutedLines(), $report->numberOfExecutableLines()],
    'Branches' => [$report->numberOfExecutedBranches(), $report->numberOfExecutableBranches()],
    'Paths' => [$report->numberOfExecutedPaths(), $report->numberOfExecutablePaths()],
];
foreach ($metrics as $name => [$executed, $available]) {
    printf("%s: %d/%d\n", $name, $executed, $available);
}
foreach ($metrics as [$executed, $available]) {
    if ($available === 0 || $executed !== $available) {
        exit(1);
    }
}
