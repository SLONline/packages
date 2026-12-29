<?php

/*
 * Copyright (c) SLONline
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace Terramar\Packages\Tests\Helper;

class ResqueHelperTest extends \PHPUnit_Framework_TestCase
{
    /**
     * @param array $queuedArgs
     *
     * @return \Terramar\Packages\Helper\ResqueHelper|\PHPUnit_Framework_MockObject_MockObject
     */
    private function helperWithQueuedJob($queuedArgs)
    {
        $helper = $this->getMock('Terramar\Packages\Helper\ResqueHelper', ['getJobs', 'enqueue']);
        $helper->expects($this->any())->method('getJobs')->will($this->returnValue([
            new \Resque_Job('default', ['class' => 'Job', 'args' => [$queuedArgs], 'id' => 'queued']),
        ]));
        $helper->expects($this->any())->method('enqueue')->will($this->returnValue('new'));

        return $helper;
    }

    public function testEnqueueOnceSkipsTheSameJob()
    {
        $helper = $this->helperWithQueuedJob(['package_id' => 362]);

        $this->assertEquals('queued', $helper->enqueueOnce('default', 'Job', ['package_id' => 362]));
    }

    public function testEnqueueOnceSkipsTheSameJobWithoutArguments()
    {
        $helper = $this->helperWithQueuedJob(null);

        $this->assertEquals('queued', $helper->enqueueOnce('default', 'Job'));
    }

    public function testEnqueueOnceKeepsJobsOfOtherPackages()
    {
        $helper = $this->helperWithQueuedJob(['package_id' => 362]);

        $this->assertEquals('new', $helper->enqueueOnce('default', 'Job', ['package_id' => 407]));
    }
}
