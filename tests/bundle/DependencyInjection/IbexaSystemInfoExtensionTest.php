<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\SystemInfo\DependencyInjection;

use Ibexa\Bundle\SystemInfo\DependencyInjection\IbexaSystemInfoExtension;
use Ibexa\Bundle\SystemInfo\EventSubscriber\AddXPoweredByHeader;
use Ibexa\SystemInfo\Service;
use Ibexa\SystemInfo\Service\AggregateServiceProvider;
use Ibexa\SystemInfo\Service\ServiceProviderInterface;
use Ibexa\SystemInfo\Storage\AggregateMetricsProvider;
use Ibexa\SystemInfo\Storage\Metrics;
use Ibexa\SystemInfo\Storage\MetricsProvider;
use Ibexa\Tests\Bundle\SystemInfo\FakeInstalledPackages;
use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;

final class IbexaSystemInfoExtensionTest extends AbstractExtensionTestCase
{
    private const string POWERED_BY_NAME_PARAMETER = 'ibexa.system_info.powered_by.name';

    /**
     * @return PrependExtensionInterface[]
     */
    protected function getContainerExtensions(): array
    {
        return [new IbexaSystemInfoExtension()];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->container->setParameter('kernel.project_dir', dirname(__DIR__) . '/var');
    }

    public function testLoadMetricsServices(): void
    {
        $services = [
            Metrics\PublishedContentObjectsCountMetrics::class => 'published',
            Metrics\UsersCountMetrics::class => 'users',
            Metrics\DraftsCountMetrics::class => 'drafts',
            Metrics\VersionsCountMetrics::class => 'versions',
            Metrics\ContentTypesCountMetrics::class => 'content_types',
        ];

        $this->load([]);

        $this->assertContainerBuilderHasAlias(MetricsProvider::class);
        $this->assertContainerBuilderHasService(AggregateMetricsProvider::class);

        foreach ($services as $serviceId => $identifier) {
            $this->assertContainerBuilderHasServiceDefinitionWithTag(
                $serviceId,
                IbexaSystemInfoExtension::METRICS_TAG,
                ['identifier' => $identifier]
            );
        }
    }

    public function testPoweredByName(): void
    {
        $this->load([]);

        $this->assertContainerBuilderHasParameter(
            self::POWERED_BY_NAME_PARAMETER,
            'Cohesivo CMS'
        );
    }

    public function testPoweredBySubscriberIsRemovedWhenHeaderIsDisabled(): void
    {
        $this->load(['system_info' => ['powered_by' => ['enabled' => false]]]);

        $this->assertContainerBuilderNotHasService(AddXPoweredByHeader::class);
    }

    public function testLoadServiceServices(): void
    {
        $services = [
            Service\SearchEngineServiceInfo::class => 'searchEngine',
            Service\HttpCacheServiceInfo::class => 'httpCacheProxy',
            Service\PersistenceCacheServiceInfo::class => 'persistenceCacheAdapter',
        ];

        $this->load([]);

        $this->assertContainerBuilderHasAlias(ServiceProviderInterface::class);
        $this->assertContainerBuilderHasService(AggregateServiceProvider::class);

        foreach ($services as $serviceId => $identifier) {
            $this->assertContainerBuilderHasServiceDefinitionWithTag(
                $serviceId,
                IbexaSystemInfoExtension::SERVICE_TAG,
                ['identifier' => $identifier]
            );
        }
    }

    /**
     * @param list<string> $packageNames
     */
    #[RunInSeparateProcess]
    #[TestWith([['ibexa/cohesivo-commerce-sdk', 'ibexa/cohesivo'], 'Cohesivo'], 'Cohesivo with Commerce SDK')]
    #[TestWith([['ibexa/cohesivo'], 'Cohesivo'], 'Cohesivo')]
    #[TestWith([['ibexa/commerce', 'ibexa/experience', 'ibexa/headless', 'ibexa/oss'], 'Ibexa Commerce'], 'Commerce')]
    public function testGetNameByPackages(
        array $packageNames,
        string $expectedName
    ): void {
        FakeInstalledPackages::add(array_fill_keys($packageNames, '6.0.9999999.9999999-dev'));

        self::assertSame($expectedName, IbexaSystemInfoExtension::getNameByPackages());
    }
}
