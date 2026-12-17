<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Provisioning\BuildingDoorProfileRepository;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Config;
use OpenPhonebook\V2\Storage\LocalV2Installer;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\LocalV2SqliteMigration;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use FilesystemIterator;

final class LocalV2SqliteMigrationTest extends TestCase
{
    /** @var list<string> */
    private array $roots = [];

    /** @var list<string> */
    private array $archives = [];

    public function testEncryptedRoundTripPreservesDataKeyAndProvisioningSettings(): void
    {
        $source = $this->root();
        $target = $this->root();
        $archive = $this->archive();
        (new LocalV2Installer($source))->install('sqlite', [], 'admin', 'correct-password-16plus');

        $app = LocalV2Appliance::boot($source);
        $actions = new SqliteLocalAdminActions($app->database);
        $_POST = ['name' => 'WEG 13180'];
        $actions->execute('create_site', 1);
        $site = (new LocalV2RepositoryFactory($app->database))->overview()->load()->sites[0];
        $_POST = ['site_id' => (string) $site->id, 'name' => 'Haus 5', 'code' => 'H05'];
        $actions->execute('create_building', 1);
        $factory = new LocalV2RepositoryFactory($app->database);
        $building = $factory->overview()->load()->buildings[0];

        $_POST = [
            'building_id' => (string) $building->id,
            'name' => 'Wohnung 08',
            'code' => 'WE08',
        ];
        $actions->execute('create_unit', 1);
        $unit = $factory->overview()->load()->units[0];
        $model = $factory->overview()->load()->models[0];

        $_POST = [
            'building_id' => (string) $building->id,
            'unit_id' => (string) $unit->id,
            'model_id' => $model->id,
            'mac_address' => '02:aa:bb:cc:dd:08',
            'display_name' => 'Innenstation WE08',
        ];
        $actions->execute('register_device', 1);
        $_POST = ['unit_id' => (string) $unit->id, 'targets' => 'sip:we08@10.30.8.20'];
        $actions->execute('call_targets', 1);

        (new BuildingDoorProfileRepository(
            $app->database,
            LocalV2Config::load($source)->key()
        ))->save($building->id, 'sip:door@10.30.30.5', '273849');

        $password = 'strong-migration-passphrase-2026';
        LocalV2SqliteMigration::export($source, $archive, $password);

        $raw = file_get_contents($archive);
        self::assertIsString($raw);
        self::assertStringNotContainsString('WEG 13180', $raw);
        self::assertStringNotContainsString(LocalV2Config::load($source)->key(), $raw);
        self::assertSame(0, fileperms($archive) & 0077);

        LocalV2SqliteMigration::restore($target, $archive, $password);
        $restored = LocalV2Appliance::boot($target);

        $restoredFactory = new LocalV2RepositoryFactory($restored->database);
        $restoredOverview = $restoredFactory->overview()->load();
        self::assertCount(1, $restoredOverview->buildings);
        self::assertCount(1, $restoredOverview->units);
        self::assertCount(1, $restoredOverview->devices);
        self::assertSame('Innenstation WE08', $restoredOverview->devices[0]->displayName);
        self::assertSame(
            'sip:we08@10.30.8.20',
            $restoredFactory->callTargets()->findForUnit($unit->id)?->destinations[0]->uri
        );
        self::assertSame(
            LocalV2Config::load($source)->key(),
            LocalV2Config::load($target)->key()
        );
        $restoredDoor = (new BuildingDoorProfileRepository(
            $restored->database,
            LocalV2Config::load($target)->key()
        ))->forBuilding($building->id);
        self::assertNotNull($restoredDoor);
        self::assertSame('sip:door@10.30.30.5', $restoredDoor['sip_uri']);
        self::assertSame('273849', $restoredDoor['dtmf_code']);

        self::assertTrue(LocalV2Config::load($source)->allowHttpProvisioning());
        self::assertSame(
            LocalV2Config::load($source)->allowHttpProvisioning(),
            LocalV2Config::load($target)->allowHttpProvisioning()
        );
        self::assertNotNull($restored->authentication->authenticate(
            'admin',
            'correct-password-16plus',
            '192.0.2.7'
        ));

        $this->expectException(RuntimeException::class);
        LocalV2SqliteMigration::restore($target, $archive, $password);
    }

    public function testWrongPassphraseCannotInstallAnyFiles(): void
    {
        $source = $this->root();
        $target = $this->root();
        $archive = $this->archive();
        (new LocalV2Installer($source))->install('sqlite', [], 'admin', 'correct-password-16plus');
        LocalV2SqliteMigration::export($source, $archive, 'correct-archive-password-1234');

        try {
            LocalV2SqliteMigration::restore($target, $archive, 'totally-wrong-password-999');
            self::fail('Wrong migration secret was accepted.');
        } catch (RuntimeException) {
            self::assertFileDoesNotExist($target . '/config/weg-intercom.php');
            self::assertFileDoesNotExist($target . '/storage/weg-intercom.installed');
        }
    }

    public function testRejectsArchiveStoredInPublicWebRoot(): void
    {
        $source = $this->root();
        (new LocalV2Installer($source))->install('sqlite', [], 'admin', 'correct-password-16plus');
        $this->expectException(RuntimeException::class);

        LocalV2SqliteMigration::export(
            $source,
            $source . '/public/insecure.weg',
            'correct-archive-password-1234'
        );
    }

    protected function tearDown(): void
    {
        foreach ($this->archives as $archive) {
            if (is_file($archive)) {
                unlink($archive);
            }
        }

        foreach ($this->roots as $root) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $item) {
                if ($item->isDir()) {
                    rmdir($item->getPathname());
                } else {
                    unlink($item->getPathname());
                }
            }

            rmdir($root);
        }

        parent::tearDown();
    }

    private function root(): string
    {
        $root = sys_get_temp_dir() . '/weg-migration-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($root, 0700));
        self::assertTrue(mkdir($root . '/config', 0700));
        self::assertTrue(mkdir($root . '/storage', 0700));
        self::assertTrue(mkdir($root . '/public', 0700));
        $this->roots[] = $root;

        return $root;
    }

    private function archive(): string
    {
        $archive = sys_get_temp_dir() . '/weg-archive-' . bin2hex(random_bytes(8)) . '.weg';
        $this->archives[] = $archive;

        return $archive;
    }
}
