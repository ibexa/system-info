<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\SystemInfo;

use Composer\InstalledVersions;

/**
 * Makes {@see InstalledVersions} report extra packages next to the really installed ones.
 *
 * Changes global state, so use it only in tests running in a separate process.
 */
final class FakeInstalledPackages
{
    /**
     * @param array<string, string> $versions normalized versions keyed by package name
     */
    public static function add(array $versions): void
    {
        InstalledVersions::reload([
            'root' => [
                'name' => 'ibexa/fake-root',
                'pretty_version' => 'dev-main',
                'version' => 'dev-main',
                'reference' => null,
                'type' => 'project',
                'install_path' => __DIR__,
                'aliases' => [],
                'dev' => true,
            ],
            'versions' => array_map(
                static fn (string $version): array => [
                    'pretty_version' => $version,
                    'version' => $version,
                    'reference' => null,
                    'type' => 'metapackage',
                    'install_path' => __DIR__,
                    'aliases' => [],
                    'dev_requirement' => false,
                ],
                $versions
            ),
        ]);
    }
}
