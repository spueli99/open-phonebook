<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Locations;

use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\Locations\Site;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LocationManagementServiceTest extends TestCase
{
    public function testCreatesSiteWithStablePublicIdentifier(): void
    {
        $repository = $this->createMock(
            LocationRepositoryInterface::class
        );

        $repository->expects(self::once())
            ->method('createSite')
            ->with(
                self::callback(
                    static fn (string $value): bool =>
                        preg_match(
                            '/^[0-9a-f-]{36}$/',
                            $value
                        ) === 1
                ),
                'WEG Test'
            )
            ->willReturn(7);

        $repository->expects(self::once())
            ->method('findSite')
            ->with(7)
            ->willReturn(
                new Site(
                    7,
                    '11111111-1111-4111-8111-111111111111',
                    'WEG Test',
                    true
                )
            );

        $service = new LocationManagementService($repository);
        $site = $service->createSite('  WEG Test  ');

        self::assertSame(7, $site->id);
        self::assertSame('WEG Test', $site->name);
    }

    public function testRejectsBuildingCreationForInactiveSite(): void
    {
        $repository = $this->createMock(
            LocationRepositoryInterface::class
        );
        $repository->method('findSite')
            ->with(3)
            ->willReturn(
                new Site(
                    3,
                    '11111111-1111-4111-8111-111111111111',
                    'Inactive site',
                    false
                )
            );
        $repository->expects(self::never())
            ->method('createBuilding');

        $service = new LocationManagementService($repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Site is inactive.');

        $service->createBuilding(3, 'Building', 'H1');
    }

    public function testRejectsControlCharactersInLocationName(): void
    {
        $repository = $this->createMock(
            LocationRepositoryInterface::class
        );
        $repository->expects(self::never())
            ->method('createSite');

        $service = new LocationManagementService($repository);

        $this->expectException(RuntimeException::class);

        $service->createSite("Invalid\nSite");
    }
}
