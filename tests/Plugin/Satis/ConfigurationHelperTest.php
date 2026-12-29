<?php

/*
 * Copyright (c) SLONline
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace Terramar\Packages\Tests\Plugin\Satis;

use Terramar\Packages\Plugin\Satis\ConfigurationHelper;

class ConfigurationHelperTest extends \PHPUnit_Framework_TestCase
{
    public function testConfigurationIsPrivateAndNotPrinted()
    {
        $query = $this->getMockBuilder('Doctrine\ORM\AbstractQuery')->disableOriginalConstructor()
            ->setMethods(['getResult', 'getSQL', '_doExecute'])->getMock();
        $query->expects($this->any())->method('getResult')->will($this->returnValue([]));

        $queryBuilder = $this->getMockBuilder('Doctrine\ORM\QueryBuilder')->disableOriginalConstructor()->getMock();
        foreach (['join', 'where', 'andWhere'] as $method) {
            $queryBuilder->expects($this->any())->method($method)->will($this->returnSelf());
        }
        $queryBuilder->expects($this->any())->method('getQuery')->will($this->returnValue($query));

        $repository = $this->getMockBuilder('Doctrine\ORM\EntityRepository')->disableOriginalConstructor()->getMock();
        $repository->expects($this->any())->method('createQueryBuilder')->will($this->returnValue($queryBuilder));

        $entityManager = $this->getMockBuilder('Doctrine\ORM\EntityManager')->disableOriginalConstructor()->getMock();
        $entityManager->expects($this->any())->method('getRepository')->will($this->returnValue($repository));

        $cacheDir = sys_get_temp_dir() . '/' . uniqid('packages', true);
        $helper = new ConfigurationHelper(
            $entityManager,
            $this->getMock('Nice\Router\UrlGeneratorInterface'),
            $cacheDir,
            $cacheDir,
            ['name' => 'Test', 'homepage' => 'https://example.com', 'output_dir' => sys_get_temp_dir()]
        );

        $this->expectOutputString('');
        $filename = $helper->generateConfiguration();
        $mode = fileperms($filename) & 0777;
        $data = json_decode(file_get_contents($filename), true);

        unlink($filename);
        rmdir($cacheDir . '/satis');
        rmdir($cacheDir);

        $this->assertEquals(0600, $mode);
        $this->assertEquals('Test', $data['name']);
    }
}
