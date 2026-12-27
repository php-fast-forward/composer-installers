<?php

declare(strict_types=1);

/** Test actual Composer plugin lifecycle hooks using local-only disposable packages. */
function writeFixture(string $path, string $value): void
{
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }
    file_put_contents($path, $value);
}

function writeConfiguration(string $path, array $configuration): void
{
    writeFixture($path, json_encode($configuration, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}

function readConfiguration(string $path): array
{
    verify(is_file($path), 'Expected JSON file: ' . $path);
    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

/** Fail independently of zend.assertions settings. */
function verify(bool $result, string $message): void
{
    if (!$result) {
        throw new RuntimeException($message);
    }
}

/** Merge output streams and avoid inheriting Composer settings or credentials. */
function runCommand(array $command, string $cwd, array $environment = []): array
{
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
        $pipes,
        $cwd,
        ['PATH' => (string) getenv('PATH'), 'LC_ALL' => 'C', ...$environment],
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start ' . $command[0]);
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    return [proc_close($process), $output];
}

/** Use the installed Composer CLI and the consumer's explicit plugin approval. */
function runComposer(string $consumer, array $arguments, bool $success = true): string
{
    $runtime = dirname($consumer);
    [$status, $output] = runCommand(
        ['composer', '--no-interaction', '--no-ansi', ...$arguments, '--no-scripts', '--no-progress'],
        $consumer,
        [
            'COMPOSER_HOME' => $runtime . '/home',
            'COMPOSER_CACHE_DIR' => $runtime . '/cache',
            'COMPOSER_DISABLE_NETWORK' => '1',
            ...('1' === getenv('COMPOSER_ALLOW_SUPERUSER') ? ['COMPOSER_ALLOW_SUPERUSER' => '1'] : []),
        ],
    );
    verify(($status === 0) === $success, 'composer ' . implode(' ', $arguments) . ' returned ' . $status . ': ' . $output);
    return $output;
}

function pluginRepository(string $path): array
{
    return ['type' => 'path', 'url' => $path, 'options' => ['symlink' => true, 'versions' => ['fast-forward/composer-installers' => '0.5.0']]];
}

function manifestPath(string $consumer): string
{
    return $consumer . '/vendor/fast-forward/.composer-installers/example_assets.json';
}

/** Provide a local bundle with no registry fallback and only our plugin allowed. */
function consumerConfiguration(string $repository, string $mapping): array
{
    return [
        'name' => 'example/consumer', 'type' => 'project', 'license' => 'MIT',
        'repositories' => [
            pluginRepository($repository),
            ['type' => 'path', 'url' => '../bundle', 'options' => ['symlink' => false]],
            ['packagist.org' => false],
        ],
        'require' => ['fast-forward/composer-installers' => '^0.5', 'example/assets' => '^1.0'],
        'config' => ['allow-plugins' => ['fast-forward/composer-installers' => true]],
        'extra' => ['installer-paths' => [$mapping => ['example/assets']]],
    ];
}

function bundleConfiguration(string $policy = 'mutable'): array
{
    return [
        'name' => 'example/assets', 'version' => '1.0.0', 'type' => 'fast-forward-resource-bundle', 'license' => 'MIT',
        'extra' => ['fast-forward-bundle' => ['payload-path' => 'payload', 'install-policy' => $policy]],
    ];
}

$repository = dirname(__DIR__);
$run = $repository . '/tmp/composer-lifecycle-' . bin2hex(random_bytes(6));

foreach (['relative', 'absolute-inside', 'absolute-outside', 'posix-colon', 'custom-vendor', 'absolute-vendor'] as $kind) {
    if ($kind === 'posix-colon' && DIRECTORY_SEPARATOR !== '/') {
        continue;
    }
    $directory = $run . '/' . $kind;
    $consumer = $directory . '/consumer';
    $target = $kind === 'absolute-outside' ? $directory . '/external' : $consumer . '/generated';
    $mapping = $kind === 'relative' ? 'generated/' : $target . '/';
    $vendor = $consumer . '/vendor';
    if ($kind === 'posix-colon') {
        $target = $consumer . '/a:generated';
        $mapping = 'a:generated';
    }
    if ($kind === 'custom-vendor' || $kind === 'absolute-vendor') {
        $vendor = $consumer . '/dependencies/packages';
        $target = $consumer . '/dependencies/generated/example/assets';
        $mapping = '{$vendor-dir}/../generated/{$vendor}/{$name}/';
    }
    $configuration = consumerConfiguration($repository, $mapping);
    if ($vendor !== $consumer . '/vendor') {
        $configuration['config']['vendor-dir'] = $kind === 'custom-vendor' ? 'dependencies/packages' : $vendor;
    }
    $recordedTarget = $kind === 'absolute-outside' ? $target : substr($target, strlen($consumer) + 1);
    $format = $kind === 'absolute-outside' ? 'absolute' : 'project-relative';
    $bundle = bundleConfiguration();
    unset($bundle['extra']['fast-forward-bundle']['install-policy']); // Exercise the default policy.
    writeConfiguration($directory . '/bundle/composer.json', $bundle);
    writeConfiguration($consumer . '/composer.json', $configuration);
    writeFixture($directory . '/bundle/payload/a.txt', 'first');
    writeFixture($directory . '/bundle/payload/stale.txt', 'stale');
    writeFixture($directory . '/bundle/payload/steady.txt', 'steady');
    writeFixture($directory . '/bundle/payload/section', 'initial file');
    writeFixture($directory . '/bundle/root-only.txt', 'not payload');
    writeFixture($target . '/consumer.txt', 'keep target');
    runComposer($consumer, ['update', '--no-install']);
    runComposer($consumer, ['install']);
    verify(file_get_contents($target . '/a.txt') === 'first' && !is_link($target . '/a.txt'), $kind . ': payload was not copied.');
    verify(is_file($vendor . '/example/assets/root-only.txt') && !file_exists($target . '/root-only.txt'), $kind . ': package root did not stay in vendor-dir.');
    $manifestPath = manifestPath($consumer);
    $record = readConfiguration($manifestPath);
    verify($record['target-path-format'] === $format && $record['target-path'] === $recordedTarget, $kind . ': incorrect manifest identity.');
    if ($kind === 'absolute-outside') {
        writeFixture($consumer . '/' . ltrim($target, '/') . '/a.txt', 'keep project-relative decoy');
    }

    $bundle['version'] = '1.0.1';
    // Equivalent spellings must retain ownership through real update hooks.
    $configuration['extra']['installer-paths'] = [$target . '//./' => ['example/assets']];
    writeConfiguration($consumer . '/composer.json', $configuration);
    writeConfiguration($directory . '/bundle/composer.json', $bundle);
    writeFixture($directory . '/bundle/payload/a.txt', 'updated');
    unlink($directory . '/bundle/payload/stale.txt');
    writeFixture($directory . '/bundle/payload/added.txt', 'added');
    unlink($directory . '/bundle/payload/section');
    writeFixture($directory . '/bundle/payload/section/child.txt', 'replacement child');
    runComposer($consumer, ['update', 'example/assets']);
    verify(file_get_contents($target . '/a.txt') === 'updated', $kind . ': plugin did not update payload.');
    verify(!file_exists($target . '/stale.txt'), $kind . ': plugin left stale managed entry.');
    $record = readConfiguration($manifestPath);
    verify($record['target-path-format'] === $format && $record['target-path'] === $recordedTarget, $kind . ': equivalent target changed manifest identity.');
    verify(
        array_keys($record['entries']) === ['a.txt', 'added.txt', 'section', 'section/child.txt', 'steady.txt'],
        $kind . ': manifest did not refresh owned entries.',
    );

    verify(
        is_dir($target . '/section') && file_get_contents($target . '/section/child.txt') === 'replacement child',
        $kind . ': file-to-directory update failed.',
    );
    $bundle['version'] = '1.0.2';
    writeConfiguration($directory . '/bundle/composer.json', $bundle);
    unlink($directory . '/bundle/payload/section/child.txt');
    rmdir($directory . '/bundle/payload/section');
    writeFixture($directory . '/bundle/payload/section', 'replacement file');
    runComposer($consumer, ['update', 'example/assets']);
    verify(
        is_file($target . '/section') && file_get_contents($target . '/section') === 'replacement file',
        $kind . ': directory-to-file update failed.',
    );

    $manifest = file_get_contents($manifestPath);
    $configuration['extra']['installer-paths'] = ['new/' => ['example/assets']];
    writeConfiguration($consumer . '/composer.json', $configuration);
    foreach (['a', 'added', 'steady'] as $name) {
        writeFixture($consumer . '/new/' . $name . '.txt', 'consumer ' . $name);
    }
    $bundle['version'] = '1.0.3';
    writeConfiguration($directory . '/bundle/composer.json', $bundle);
    unlink($directory . '/bundle/payload/added.txt');
    writeFixture($directory . '/bundle/payload/a.txt', 'third');
    $output = runComposer($consumer, ['update', 'example/assets'], false);
    verify(str_contains($output, 'target changed'), $kind . ': missing retarget diagnostic.');
    verify(file_get_contents($manifestPath) === $manifest, $kind . ': failed update replaced manifest.');
    foreach (['a' => 'updated', 'added' => 'added', 'steady' => 'steady'] as $name => $contents) {
        verify(file_get_contents($target . '/' . $name . '.txt') === $contents, $kind . ': failed update touched old ' . $name);
        verify(file_get_contents($consumer . '/new/' . $name . '.txt') === 'consumer ' . $name, $kind . ': failed update touched new ' . $name);
    }

    // Restore the old mapping and deliberately remove that bundle before retargeting.
    $configuration['extra']['installer-paths'] = [$mapping => ['example/assets']];
    writeConfiguration($consumer . '/composer.json', $configuration);
    runComposer($consumer, ['remove', 'example/assets']);
    verify(!is_dir($vendor . '/example/assets'), $kind . ': Composer did not remove the bundle package.');
    verify(!file_exists($manifestPath), $kind . ': plugin did not remove manifest.');
    verify(!file_exists($target . '/section'), $kind . ': plugin did not remove the replacement file.');
    verify(file_get_contents($target . '/consumer.txt') === 'keep target', $kind . ': plugin removed old consumer file.');
    foreach (['a', 'added', 'steady'] as $name) {
        verify(!file_exists($target . '/' . $name . '.txt'), $kind . ': plugin did not clean old managed file ' . $name);
        verify(file_get_contents($consumer . '/new/' . $name . '.txt') === 'consumer ' . $name, $kind . ': cleanup touched new target.');
    }
    if ($kind === 'absolute-outside') {
        verify(file_get_contents($consumer . '/' . ltrim($target, '/') . '/a.txt') === 'keep project-relative decoy', $kind . ': removal touched the project-relative decoy.');
    }
    echo 'PASS Composer path install/update/rejected-retarget/remove: ' . $kind . PHP_EOL;
    if ($kind === 'relative') {
        $configuration = readConfiguration($consumer . '/composer.json');
        $configuration['extra']['installer-paths'] = ['new/' => ['example/assets']];
        writeConfiguration($consumer . '/composer.json', $configuration);
        unlink($directory . '/bundle/payload/section');
        writeFixture($directory . '/bundle/payload/fresh.txt', 'fresh');
        runComposer($consumer, ['require', 'example/assets:^1.0']);
        $record = readConfiguration($manifestPath);
        verify($record['target-path-format'] === 'project-relative' && $record['target-path'] === 'new', 'Explicit relocation did not record the new target.');
        verify(array_keys($record['entries']) === ['fresh.txt'], 'Explicit relocation reused old ownership.');
        verify(file_get_contents($consumer . '/new/fresh.txt') === 'fresh', 'Explicit relocation did not copy the new entry.');
        verify(file_get_contents($consumer . '/new/a.txt') === 'consumer a', 'Explicit relocation overwrote a consumer file.');
        verify(!file_exists($target . '/fresh.txt'), 'Explicit relocation wrote into the old target.');
        echo 'PASS Composer path explicit relocation after cleanup' . PHP_EOL;
    }
}

foreach (['mutable', 'authoritative'] as $policy) {
    $directory = $run . '/recovery-' . $policy;
    $consumer = $directory . '/consumer';
    $target = $consumer . '/generated';
    writeConfiguration($directory . '/bundle/composer.json', bundleConfiguration($policy));
    writeConfiguration($consumer . '/composer.json', consumerConfiguration($repository, 'generated/'));
    foreach (['matching', 'divergent', 'new'] as $name) {
        writeFixture($directory . '/bundle/payload/' . $name . '.txt', 'bundle ' . $name);
    }
    writeFixture($target . '/matching.txt', 'bundle matching');
    writeFixture($target . '/divergent.txt', 'consumer divergent');
    writeFixture($target . '/unrelated.txt', 'keep unrelated');
    runComposer($consumer, ['update', '--no-install']);
    verify(!file_exists(manifestPath($consumer)), $policy . ': recovery fixture must start without a manifest.');
    $output = runComposer($consumer, ['install']);
    $authoritative = $policy === 'authoritative';
    $record = readConfiguration(manifestPath($consumer));
    $owned = $authoritative ? ['divergent.txt', 'matching.txt', 'new.txt'] : ['matching.txt', 'new.txt'];
    verify($record['install-policy'] === $policy && array_keys($record['entries']) === $owned, $policy . ': rebuilt manifest claimed the wrong files.');
    foreach ($owned as $filename) {
        verify(file_get_contents($target . '/' . $filename) === 'bundle ' . basename($filename, '.txt'), $policy . ': wrong owned bytes for ' . $filename);
        verify($record['entries'][$filename]['hash'] === hash_file('sha256', $target . '/' . $filename), $policy . ': incorrect manifest hash for ' . $filename);
    }
    if (!$authoritative) {
        verify(str_contains($output, 'Skipped consumer-owned path "generated/divergent.txt"'), $policy . ': missing conflict diagnostic.');
        verify(file_get_contents($target . '/divergent.txt') === 'consumer divergent', $policy . ': install overwrote a customization.');
    }
    runComposer($consumer, ['remove', 'example/assets']);
    foreach ($owned as $filename) {
        verify(!file_exists($target . '/' . $filename), $policy . ': uninstall did not remove ' . $filename);
    }
    verify(!file_exists(manifestPath($consumer)), $policy . ': uninstall left the rebuilt manifest.');
    verify(file_get_contents($target . '/unrelated.txt') === 'keep unrelated', $policy . ': uninstall touched an unrelated file.');
    if (!$authoritative) {
        verify(file_get_contents($target . '/divergent.txt') === 'consumer divergent', $policy . ': uninstall touched a customization.');
    }
    echo 'PASS Composer path recovery without manifest: ' . $policy . PHP_EOL;
}

// Exercise the shipped example and plugin from the Git distribution archive.
$archivePath = $run . '/distribution.tar';
[$status, $output] = runCommand(['git', 'archive', '--format=tar', '--output=' . $archivePath, 'HEAD'], $repository);
verify($status === 0, 'Could not archive HEAD: ' . $output);
$archive = new PharData($archivePath);
verify(!isset($archive['tests']) && !isset($archive['composer.lock']), 'Distribution archive must omit tests and the development lockfile.');
$distribution = $run . '/distribution';
$archive->extractTo($distribution);
$examples = $distribution . '/resources/skills/fast-forward-composer-installers/examples';
$directory = $run . '/archived-example';
$consumer = $directory . '/consumer';
$configuration = readConfiguration($examples . '/consumer/composer.json');
$configuration['repositories'] = [pluginRepository($distribution), ...$configuration['repositories'], ['packagist.org' => false]];
writeConfiguration($consumer . '/composer.json', $configuration);
foreach (['composer.json', 'payload/banner.txt'] as $file) {
    verify(is_file($examples . '/bundle/' . $file), 'Missing archived bundle example: ' . $file);
    writeFixture($directory . '/bundle/' . $file, file_get_contents($examples . '/bundle/' . $file));
}
runComposer($consumer, ['install']);
[$status, $output] = runCommand([PHP_BINARY, $examples . '/verify.php', $consumer], $consumer);
verify($status === 0 && trim($output) === 'fast-forward-composer-installers: ok', 'Archived consumer example failed: ' . $output);
echo 'PASS Composer archived consumer example' . PHP_EOL;
echo 'Synthetic consumers: ' . $run . PHP_EOL;
