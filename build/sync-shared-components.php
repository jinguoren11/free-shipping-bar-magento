<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 *
 * The announcements and the usage check-in are the SAME components the Personalizer and Social plugins use (the dropshipkit repository is
 * the original). They are shipped here as GENERATED COPIES with this module's namespace. Never edit a copy: change the original and run
 *   php build/sync-shared-components.php <path to dropshipkit checkout>          (writes)
 *   php build/sync-shared-components.php <path to dropshipkit checkout> --check  (exit 1 when a copy is stale)
 */
declare(strict_types=1);

const MAP = [
    'src/Announcements/AnnouncementsFeed.php' => ['Model/Announcements/AnnouncementsFeed.php', 'Announcements'],
    'src/Announcements/AnnouncementsBox.php' => ['Model/Announcements/AnnouncementsBox.php', 'Announcements'],
    'src/License/SignedResponse.php' => ['Model/Announcements/SignedResponse.php', 'License'],
    'magento/app/code/DropshipKit/Personalizer/Model/Usage/UsagePayload.php' => ['Model/Usage/UsagePayload.php', 'Usage'],
    'magento/app/code/DropshipKit/Personalizer/Model/Usage/UsageReporter.php' => ['Model/Usage/UsageReporter.php', 'Usage'],
    'magento/app/code/DropshipKit/Personalizer/Model/Usage/UsageContext.php' => ['Model/Usage/UsageContext.php', 'Usage'],
    'magento/app/code/DropshipKit/Personalizer/Model/Usage/UsageState.php' => ['Model/Usage/UsageState.php', 'Usage'],
];

/** @return array<string,string> target => generated text */
function generate(string $source, string $root): array
{
    $out = [];
    foreach (MAP as $from => [$to, $kind]) {
        $text = (string) file_get_contents($source . '/' . $from);
        if ($text === '') {
            throw new RuntimeException('missing ' . $from);
        }
        $ns = 'GetDropFlow\\FreeShippingBar\\Model\\' . ($kind === 'Usage' ? 'Usage' : 'Announcements');
        $text = preg_replace('/^namespace [^;]+;/m', 'namespace ' . $ns . ';', $text, 1);
        $text = str_replace(['use DropshipKit\\License\\SignedResponse;' . "\n\n", 'use DropshipKit\\Personalizer\\Model\\License\\SignedResponse;' . "\n\n"], '', $text);
        $text = preg_replace('/<\?php\n\ndeclare\(strict_types=1\);\n/', "<?php\n/**\n * Copyright (c) GetDropFlow. Licensed under the MIT License.\n * GENERATED COPY of " . $from . " (dropshipkit) by build/sync-shared-components.php. Do not edit here: change the original and run the script.\n */\ndeclare(strict_types=1);\n", $text, 1);
        $out[$root . '/' . $to] = $text;
    }
    return $out;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $source = rtrim($argv[1] ?? '', '/');
    if ($source === '' || !is_dir($source)) {
        fwrite(STDERR, "usage: php build/sync-shared-components.php <dropshipkit checkout> [--check]\n");
        exit(2);
    }
    $root = dirname(__DIR__);
    $stale = false;
    foreach (generate($source, $root) as $path => $text) {
        if (in_array('--check', $argv, true)) {
            if (!is_file($path) || file_get_contents($path) !== $text) {
                fwrite(STDERR, 'stale: ' . $path . PHP_EOL);
                $stale = true;
            }
            continue;
        }
        file_put_contents($path, $text);
        echo 'written: ' . substr($path, strlen($root) + 1) . PHP_EOL;
    }
    exit($stale ? 1 : 0);
}
