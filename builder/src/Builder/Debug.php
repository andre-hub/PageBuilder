<?php

declare(strict_types=1);

function showLog(string $output): void {
	echo '<p>' . $output . "</p>\n";
}

function showRunTimer(float $startTime): void {
	if (DEBUG === true) {
		$elapsed = max(0.0, microtime(true) - $startTime);
		echo '<h3>Debug Info</h3><p>rendering time: ' . round($elapsed, 4) . ' sec</p>';
	}
}
