#!/bin/php
<?php
// Only allow run from cli.
if (php_sapi_name() !== 'cli') {
    exit(0);
}

/* Parameters:
 --no-composer      Does not install vendors. Just create the autoloader.
 --cleanup          Remove removeables.
 --release          Keep only the bundled runtime files when cleaning up.
*/

// Any command needed to run and build plugin assets when newly cheched out of repo.
$buildCommands = [];

//Add composer build, if flag --no-composer is undefined.
//Dump autloader.
//Only if composer.json exists.
if (file_exists('composer.json')) {
    if (is_array($argv) && !in_array('--no-composer', $argv)) {
        $buildCommands[] = 'composer install --prefer-dist --no-progress --no-dev';
    }
    $buildCommands[] = 'composer dump-autoload';
}

// The npm build builds Styleguide before Municipio and Modularity.
if (file_exists('package.json') && file_exists('package-lock.json')) {
	$buildCommands[] = 'npm ci --no-progress --no-audit';
    $buildCommands[] = 'npm run build';
} elseif (file_exists('package.json') && !file_exists('package-lock.json')) {
	$buildCommands[] = 'npm install --no-progress --no-audit';
    $buildCommands[] = 'npm run build';
}


// Files and directories not suitable for prod to be removed.
// /!\ Be careful! This part currently contains paths that are not standard. /!\
$removables = [
    '.gitignore',
    '.github',
    '.gitattributes',
    'build.php',
    'build.js',
    '.npmrc',
    //'composer.json',
    'composer.lock',
    'env-example',
    'webpack.config.js',
    'package-lock.json',
    'package.json',
    'phpunit.xml.dist',
    'README.md',
    './node_modules/',
    './source/sass/',
    './source/js/',
    'LICENSE',
    'babel.config.js',
    'yarn.lock',
    '.devcontainer',
    'Modularity/.gitignore',
    'Modularity/webpack.config.js',
    'Modularity/package-lock.json',
    'Modularity/package.json',
    'Modularity/README.md',
    'Modularity/node_modules/',
    'Modularity/source/sass/',
    'Modularity/source/js/',
    'Modularity/LICENSE',
    'Modularity/babel.config.js'
];

$dirName = basename(dirname(__FILE__));

// Run all build commands.
$output   = '';
$exitCode = 0;
foreach ($buildCommands as $buildCommand) {
    print "---- Running build command '$buildCommand' for $dirName. ----\n";
    $timeStart = microtime(true);
    $exitCode  = executeCommand($buildCommand);
    $buildTime = round(microtime(true) - $timeStart);
    print "---- Done build command '$buildCommand' for $dirName.  Build time: $buildTime seconds. ----\n";
    if ($exitCode > 0) {
        exit($exitCode);
    }
}

// Remove files and directories if '--cleanup' argument is supplied to save local developers from disasters.
if (is_array($argv) && in_array('--cleanup', $argv)) {
    if (in_array('--release', $argv)) {
        $removables = array_merge(
            $removables,
            ['build/docs', 'ComponentLibrary/source/php/Renderer/views'],
            getReleaseRemovables('ComponentLibrary', [
                'component-library.php' => true,
                'Public.php' => true,
                'LICENSE' => true,
                'source' => true,
            ]),
            getReleaseRemovables('Styleguide', [
                'LICENSE' => true,
                'component-design-tokens.json' => true,
                'source' => ['data' => ['design-tokens.json' => true]],
            ]),
        );

        $componentFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator('ComponentLibrary/source/php', FilesystemIterator::SKIP_DOTS),
        );
        foreach ($componentFiles as $file) {
            if (str_ends_with($file->getFilename(), 'Test.php')) {
                $removables[] = $file->getPathname();
            }
        }
    }

    foreach ($removables as $removable) {
        if (file_exists($removable)) {
            print "Removing $removable from $dirName\n";
            $exitCode = executeCommand('rm -rf -- ' . escapeshellarg($removable));
            if ($exitCode !== 0) {
                exit($exitCode);
            }
        }
    }
}

/**
 * Collect paths outside the release allowlist. A value of true keeps the whole entry.
 */
function getReleaseRemovables(string $directory, array $keep): array
{
    $paths = [];
    foreach (new FilesystemIterator($directory) as $entry) {
        $allowed = $keep[$entry->getFilename()] ?? false;
        if ($allowed === false) {
            $paths[] = $entry->getPathname();
        } elseif (is_array($allowed)) {
            array_push($paths, ...getReleaseRemovables($entry->getPathname(), $allowed));
        }
    }

    return $paths;
}

/**
 * Better shell script execution with live output to STDOUT and status code return.
 * @param  string $command Command to execute in shell.
 * @return int             Exit code.
 */
function executeCommand($command)
{
    $fullCommand = '';
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $fullCommand = "cmd /v:on /c \"$command 2>&1 & echo Exit status : !ErrorLevel!\"";
    } else {
        $fullCommand = "$command 2>&1 ; echo Exit status : $?";
    }

    $proc = popen($fullCommand, 'r');

    $liveOutput     = '';
    $completeOutput = '';

    while (!feof($proc)) {
        $liveOutput     = fread($proc, 4096);
        $completeOutput = $completeOutput . $liveOutput;
        print $liveOutput;
        @ flush();
    }

    pclose($proc);

    // Get exit status.
    preg_match('/[0-9]+$/', $completeOutput, $matches);

    // Return exit status.
    return intval($matches[0]);
}
