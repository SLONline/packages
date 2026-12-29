<?php

/*
 * Copyright (c) SLONline
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace Terramar\Packages\Plugin\Satis;

use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\ProcessBuilder;
use Terramar\Packages\Job\ContainerAwareJob;

/**
 * Rebuilds the whole Satis repository.
 *
 * Unlike UpdateAndBuildJob, this job is not scoped to a single repository. It
 * is used when a package disappears from the configuration, so that it is also
 * dropped from the generated packages.json.
 */
class BuildJob extends ContainerAwareJob
{
    public function run($args)
    {
        $finder = new PhpExecutableFinder();
        $builder = new ProcessBuilder([
            'bin/console',
            'satis:build',
        ]);

        $builder->setEnv('HOME', $this->getContainer()->getParameter('app.root_dir'));
        $builder->setPrefix($finder->find());
        $builder->setWorkingDirectory($this->getContainer()->getParameter('app.root_dir'));
        $builder->setTimeout(null);

        echo $builder->getProcess()->getCommandLine() . "\n";

        $process = $builder->getProcess();
        $process->run(function ($type, $message) {
            echo $message;
        });

        if (!$process->isSuccessful()) {
            throw new \RuntimeException('satis:build failed with exit code ' . $process->getExitCode());
        }
    }
}
