<?php

/*
 * Copyright (c) SLONline
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace Terramar\Packages\Helper;

use Doctrine\ORM\EntityManager;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Terramar\Packages\Entity\Package;
use Terramar\Packages\Entity\Remote;
use Terramar\Packages\Event\PackageEvent;
use Terramar\Packages\Event\RemoteEvent;
use Terramar\Packages\Events;

/**
 * Removes packages and remotes, giving plugins a chance to clean up first.
 */
class DeleteHelper
{
    /**
     * @var EntityManager
     */
    private $entityManager;

    /**
     * @var EventDispatcherInterface
     */
    private $dispatcher;

    /**
     * Constructor.
     *
     * @param EntityManager $entityManager
     * @param EventDispatcherInterface $dispatcher
     */
    public function __construct(EntityManager $entityManager, EventDispatcherInterface $dispatcher)
    {
        $this->entityManager = $entityManager;
        $this->dispatcher = $dispatcher;
    }

    /**
     * Schedule the given Package for removal.
     *
     * Any webhook installed on the remote host is removed first, then plugins
     * are asked to drop their own configuration for the package.
     *
     * The caller is responsible for flushing the EntityManager.
     *
     * @param Package $package
     */
    public function deletePackage(Package $package)
    {
        if ($package->isEnabled()) {
            $this->dispatcher->dispatch(Events::PACKAGE_DISABLE, new PackageEvent($package));
            $package->setEnabled(false);
        }

        $this->dispatcher->dispatch(Events::PACKAGE_DELETE, new PackageEvent($package));

        $this->entityManager->remove($package);
    }

    /**
     * Schedule the given Remote and all of its packages for removal.
     *
     * The caller is responsible for flushing the EntityManager.
     *
     * @param Remote $remote
     */
    public function deleteRemote(Remote $remote)
    {
        $packages = $this->entityManager->getRepository('Terramar\Packages\Entity\Package')
            ->findBy(['remote' => $remote]);

        foreach ($packages as $package) {
            $this->deletePackage($package);
        }

        $this->dispatcher->dispatch(Events::REMOTE_DELETE, new RemoteEvent($remote));

        $this->entityManager->remove($remote);
    }
}
