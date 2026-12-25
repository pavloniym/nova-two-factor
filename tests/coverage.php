<?php

declare(strict_types=1);

$report = simplexml_load_file(__DIR__.'/../coverage/php/clover.xml');
$metrics = $report->project->metrics;

foreach (['statements', 'methods'] as $metric) {
    $total = (int) $metrics[$metric];
    $covered = (int) $metrics['covered'.$metric];

    if ($total === 0 || $covered !== $total) {
        fwrite(STDERR, "Expected 100% PHP coverage for {$metric}, covered {$covered}/{$total}.\n");
        exit(1);
    }
}
