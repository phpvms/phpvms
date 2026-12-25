<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

it('starts only scripts that exist', function () use ($root): void {
    preg_match_all('#resources/docker/[\w./-]+#', (string) file_get_contents($root.'/railpack.json'), $scripts);

    expect($scripts[0])->not->toBeEmpty()
        ->and(array_filter($scripts[0], fn (string $script): bool => !is_file($root.'/'.$script)))->toBeEmpty();
});

it('pins actions to a commit in every workflow job that can write', function () use ($root): void {
    $unpinned = [];

    foreach (glob($root.'/.github/workflows/*.yml') as $file) {
        foreach (preg_split('/^(?=  [\w-]+:$)/m', (string) file_get_contents($file)) as $job) {
            if (!str_contains($job, ': write')) {
                continue;
            }

            preg_match_all('/uses: (\S+)/', $job, $uses);
            $unpinned = [...$unpinned, ...preg_grep('/@[0-9a-f]{40}$/', $uses[1], PREG_GREP_INVERT)];
        }
    }

    expect($unpinned)->toBeEmpty();
});

it('runs queued jobs from cron on a new site, but not beside the compose worker', function () use ($root): void {
    expect(file_get_contents($root.'/.env.example'))->toContain("\nRUN_QUEUED_JOBS_IN_CRON=true\n")
        ->and(substr_count((string) file_get_contents($root.'/compose.deploy.yml'), 'RUN_QUEUED_JOBS_IN_CRON: "false"'))->toBe(2);
});
