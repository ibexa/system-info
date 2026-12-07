<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\SystemInfo\SystemInfo\Collector;

use Ibexa\Bundle\SystemInfo\SystemInfo\Collector\IbexaSystemInfoCollector;
use Ibexa\Bundle\SystemInfo\SystemInfo\Collector\JsonComposerLockSystemInfoCollector;
use Ibexa\Bundle\SystemInfo\SystemInfo\Collector\SystemInfoCollector;
use Ibexa\Bundle\SystemInfo\SystemInfo\Value\ComposerPackage;
use Ibexa\Bundle\SystemInfo\SystemInfo\Value\ComposerSystemInfo;
use Ibexa\Bundle\SystemInfo\SystemInfo\Value\IbexaSystemInfo;
use Ibexa\Contracts\Core\Ibexa;
use Ibexa\SystemInfo\VersionStability\VersionStabilityChecker;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

final class IbexaSystemInfoCollectorTest extends TestCase
{
    private VersionStabilityChecker & Stub $versionStabilityChecker;

    public function setUp(): void
    {
        $this->versionStabilityChecker = self::createStub(VersionStabilityChecker::class);
    }

    public function testCollect(): void
    {
        $composerCollector = new JsonComposerLockSystemInfoCollector(
            $this->versionStabilityChecker,
            __DIR__ . '/_fixtures/composer.lock',
            __DIR__ . '/_fixtures/composer.json'
        );

        $systemInfoCollector = new IbexaSystemInfoCollector($composerCollector);

        $systemInfo = $systemInfoCollector->collect();

        self::assertSame(IbexaSystemInfo::PRODUCT_NAME_OSS, $systemInfo->name);
        self::assertSame(Ibexa::VERSION, $systemInfo->release);

        // Test that information from the composer.json file is correctly extracted
        self::assertSame('stable', $systemInfo->lowestStability);
    }

    #[TestWith(['ibexa/cohesivo', true], 'Cohesivo')]
    #[TestWith(['ibexa/core', false], 'no edition package')]
    public function testCollectIsEnterprise(
        string $packageName,
        bool $expectedIsEnterprise
    ): void {
        $composerCollector = self::createStub(SystemInfoCollector::class);
        $composerCollector->method('collect')->willReturn(new ComposerSystemInfo([
            'packages' => [$packageName => new ComposerPackage(['name' => $packageName])],
            'minimumStability' => null,
        ]));

        $systemInfo = (new IbexaSystemInfoCollector($composerCollector))->collect();

        self::assertSame($expectedIsEnterprise, $systemInfo->isEnterprise);
    }

    public function testCollectWithInvalidComposerJson(): void
    {
        $composerCollector = new JsonComposerLockSystemInfoCollector(
            $this->versionStabilityChecker,
            __DIR__ . '/_fixtures/corrupted_composer.lock',
            __DIR__ . '/_fixtures/corrupted_composer.json'
        );

        $systemInfoCollector = new IbexaSystemInfoCollector($composerCollector);

        self::expectNotToPerformAssertions();

        $systemInfoCollector->collect();
    }
}
