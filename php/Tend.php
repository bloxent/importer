<?php

declare(strict_types=1);

namespace Importer;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/** The look of every minute after the imports. It can ask a node, so it is done in the queue, one at a time. */
final class Tend implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;

    public int $tries = 1;

    /** The worker of the panel stops everything after 60 seconds. */
    public int $timeout = 55;

    public int $uniqueFor = 120;

    public string $queue = 'standard';

    public function handle(): void
    {
        // What is not reached in this time comes the next minute.
        Work::tend(microtime(true) + 30);
    }
}
