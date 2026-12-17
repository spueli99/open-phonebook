<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use RuntimeException;

/**
 * Whitelist-only release builder: no v0.1 code, config or public endpoints.
 */
final class LocalV2DistributionBuilder
{
    /** @var list<string> */
    private const SOURCE_DIRECTORIES = [
        'src/V2/Storage',
        'src/V2/Devices',
        'src/V2/Telephony',
        'src/V2/Provisioning',
        'src/Locations',
        'src/Audit',
    ];

    /** @var list<string> */
    private const REQUIRED_FILES = [
        'src/V2/Admin/AdminOverview.php',
        'src/V2/Admin/AdminOverviewRepositoryInterface.php',
        'src/V2/Admin/MariaDbAdminOverviewRepository.php',
        'src/V2/Admin/SqliteAdminOverviewRepository.php',
        'src/V2/Admin/SqliteLocalAdminActions.php',
        'src/V2/Admin/TwoNBuildingPlanView.php',
        'src/V2/Admin/FanvilI506wAdminView.php',
        'src/V2/Admin/YealinkT54wAdminView.php',
        'src/V2/Admin/IntercomTopologyView.php',
        'src/V2/Admin/LocalAdminFormView.php',
        'src/V2/Admin/LocalAdminLocationsView.php',
        'src/V2/Admin/LocalAdminModelsView.php',
        'src/V2/Admin/LocalAdminDevicesView.php',
        'src/V2/Admin/LocalAdminDeviceRegistrationView.php',
        'src/V2/Admin/LocalAdminCallTargetsView.php',
        'src/V2/Admin/LocalAdminShellView.php',
        'bin/weg-yealink-t54w-export-diff.php',
        'bin/weg-yealink-t54w-door-lab.php',
        'bin/weg-fanvil-i506w-export-diff.php',
        'bin/weg-migrate.php',
        'bin/weg-2n-export-diff.php',
        'src/Application/UuidV4.php',
        'src/Database/ConnectionFactory.php',
        'src/Setup/LocalConfigWriter.php',
        'src/Security/Session.php',
        'src/Security/CsrfToken.php',
        'src/Web/Request.php',
        'src/Web/SecurityHeaders.php',
        'standalone/weg/README.md',
        'standalone/weg/public/install/index.php',
        'standalone/weg/public/admin/index.php',
        'standalone/weg/public/provision/index.php',
        'standalone/weg/public/provision/.htaccess',
        'standalone/weg/src/V2/Admin/SqliteLocalAdminView.php',
        'public/v2/assets/admin.css',
        'public/v2/assets/weg-theme.js',
        'public/v2/assets/.htaccess',
        'docs/v2-standalone-installation.md',
        'docs/de/v2-standalone-installation.md',
        'docs/de/intercom-topologie-und-monitor-design.md',
        'docs/de/weg-systemexport-und-umzug.md',
        'docs/de/yealink-t54w-export-bewertung.md',
        'docs/weg-2n-export-preparation.md',
        'docs/de/weg-2n-exportvorbereitung.md',
        'docs/weg-fanvil-i506w-preparation.md',
        'docs/de/weg-fanvil-i506w-vorbereitung.md',
        'docs/weg-yealink-t54w-preparation.md',
        'docs/de/weg-yealink-t54w-vorbereitung.md',
    ];

    public static function build(string $sourceRoot, string $outputRoot): void
    {
        $source = realpath($sourceRoot);

        if ($source === false || !is_dir($source) || is_link($outputRoot)) {
            throw new RuntimeException('Invalid distribution source or destination.');
        }

        $targetParent = realpath(dirname($outputRoot));

        if (
            $targetParent === false
            || $targetParent === $source
            || str_starts_with($targetParent . '/', $source . '/')
            || is_file($outputRoot)
            || is_dir($outputRoot)
        ) {
            throw new RuntimeException('Distribution target must be an empty new directory outside the source.');
        }

        if (!mkdir($outputRoot, 0755)) {
            throw new RuntimeException('Cannot create distribution directory.');
        }

        $sourceFiles = self::REQUIRED_FILES;

        foreach (self::SOURCE_DIRECTORIES as $directory) {
            $files = glob($source . '/' . $directory . '/*.php');

            if ($files === false || $files === []) {
                throw new RuntimeException('Missing v0.2 source classes.');
            }

            foreach ($files as $file) {
                $sourceFiles[] = substr($file, strlen($source) + 1);
            }
        }

        $sourceFiles[] = 'standalone/weg/composer.json';

        foreach (array_unique($sourceFiles) as $path) {
            $input = $source . '/' . $path;

            if (!is_file($input) || is_link($input)) {
                throw new RuntimeException('Required standalone source file is missing.');
            }

            $relative = match ($path) {
                'standalone/weg/composer.json' => 'composer.json',
                'standalone/weg/README.md' => 'README.md',
                'standalone/weg/public/install/index.php' => 'public/install/index.php',
                'standalone/weg/public/admin/index.php' => 'public/admin/index.php',
                'standalone/weg/public/provision/index.php' => 'public/provision/index.php',
                'standalone/weg/public/provision/.htaccess' => 'public/provision/.htaccess',
                'standalone/weg/src/V2/Admin/SqliteLocalAdminView.php'
                    => 'src/V2/Admin/SqliteLocalAdminView.php',
                'public/v2/assets/admin.css' => 'public/assets/admin.css',
                'public/v2/assets/weg-theme.js' => 'public/assets/weg-theme.js',
                'public/v2/assets/.htaccess' => 'public/assets/.htaccess',
                default => $path,
            };
            $destination = $outputRoot . '/' . $relative;
            $parent = dirname($destination);

            if (!is_dir($parent) && !mkdir($parent, 0755, true)) {
                throw new RuntimeException('Cannot create distribution subdirectory.');
            }

            if (str_ends_with($relative, '.php')) {
                $sourceCode = file_get_contents($input);

                if (!is_string($sourceCode)) {
                    throw new RuntimeException('Cannot read standalone PHP source.');
                }

                // Rebrand the distributed PHP namespace without modifying
                // the original Open Phonebook application in this repository.
                $standaloneCode = str_replace(
                    'OpenPhonebook' . chr(92),
                    'WegIntercom' . chr(92),
                    $sourceCode
                );
                // The independent package starts with its own WEG-only schema,
                // rather than carrying v0.2 table identifiers forward.
                $standaloneCode = str_replace('v2_', 'weg_', $standaloneCode);

                if (file_put_contents($destination, $standaloneCode) === false) {
                    throw new RuntimeException('Cannot write standalone PHP source.');
                }
            } elseif (!copy($input, $destination)) {
                throw new RuntimeException('Cannot copy standalone source file.');
            }
        }

        foreach (['storage', 'config'] as $directory) {
            if (!mkdir($outputRoot . '/' . $directory, 0700)) {
                throw new RuntimeException('Cannot create private application directory.');
            }
        }

        $redirect = <<<'PHP'
<?php

declare(strict_types=1);

$installed = is_file(dirname(__DIR__) . '/storage/weg-intercom.installed');
header('Location: ' . ($installed ? '/admin/' : '/install/'), true, 302);
exit;
PHP;
        if (file_put_contents($outputRoot . '/public/index.php', $redirect . "\n") === false) {
            throw new RuntimeException('Cannot write standalone entry point.');
        }
    }

    private function __construct()
    {
    }
}
