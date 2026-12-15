<?php

declare(strict_types=1);

use Modularity\ModuleBlockContent;

// Run with php tests/integration/module-block-roundtrip.php /path/to/wordpress
$core = $argv[1] ?? '';
if (!is_file($core . '/wp-includes/blocks.php')) {
    throw new RuntimeException('Pass the path to a WordPress installation.');
}

function apply_filters($name, $value, ...$args) { return $value; }
function wp_json_encode($data, $flags = 0, $depth = 512) { return json_encode($data, $flags, $depth); }

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require $core . '/wp-includes/class-wp-block-parser.php';
require $core . '/wp-includes/blocks.php';

$classic = "<figure><img src=\"photo.jpg\"></figure>\r\n[caption]Å &amp; B[/caption]";
$heading = '<!-- wp:heading --><h2 class="wp-block-heading">Title</h2><!-- /wp:heading -->';
foreach ([
    ['mod-image', '', []],
    ['mod-posts-list', '', []],
    ['mod-posts-list', '<!-- wp:municipio/posts-list-block {"postType":"page","postsPerPage":4,"paginationEnabled":false,"terms":[12,34]} /-->', []],
    ['mod-text', 'Plain text', ['core/paragraph']],
    ['mod-text', "<p>First</p>\r\n\r\n<strong>Second</strong>", ['core/paragraph', 'core/paragraph']],
    ['mod-text', $classic, ['core/freeform']],
    ['mod-text', $heading, ['core/heading']],
] as [$type, $body, $expected]) {
    $content = ModuleBlockContent::upgrade($type, $body);
    $blocks = parse_blocks($content);
    if (!ModuleBlockContent::matches($type, $blocks)
        || ModuleBlockContent::forRender($type, $body) !== $blocks[0]
        || ModuleBlockContent::forRender($type, $content) !== $blocks[0]
        || isset($blocks[0]['attrs']['data'])
        || array_column($blocks[0]['innerBlocks'], 'blockName') !== $expected
        || serialize_blocks($blocks) !== $content
        || ModuleBlockContent::upgrade($type, $content) !== $content) {
        throw new RuntimeException("Invalid or non-idempotent migration for {$type}.");
    }
    if ($body === $classic && $blocks[0]['innerBlocks'][0]['innerHTML'] !== $classic) {
        throw new RuntimeException('Classic HTML changed during migration.');
    }
}

if (ModuleBlockContent::forRender('mod-text', '<!-- wp:acf/mod-image /-->') !== null
    || ModuleBlockContent::upgrade('mod-image', 'Unexpected content') !== null
    || ModuleBlockContent::upgrade('mod-text', 'Before ' . $heading) !== null
    || ModuleBlockContent::upgrade('mod-text', '<!-- wp:acf/mod-image /-->') !== null) {
    throw new RuntimeException('Unsafe conversions must be skipped.');
}
echo "Module content round trips passed.\n";

// Exercise the Municipio batch boundary with real block parsing and no live writes.
function acf_block_uses_post_meta(array $block): bool { return $block['name'] === 'acf/mod-text'; }
function is_wp_error($result): bool { return false; }

class wpdb
{
    public string $posts = 'wp_posts';
    public string $last_error = '';
    public array $writes = [];

    public function prepare(string $sql, ...$args): array { return $args; }

    public function get_results(array $query): array
    {
        [, $after, $limit] = $query[0];
        $rows = [];
        for ($id = $after + 1; $id <= min(101, $after + $limit); ++$id) {
            $rows[] = (object) ['ID' => $id, 'post_type' => 'mod-text', 'post_content' => 'Test'];
        }
        return $rows;
    }

    public function query(array $update): int
    {
        [$content, $id, $type, $original] = $update;
        if ($original !== 'Test' || !ModuleBlockContent::matches($type, parse_blocks($content))) {
            throw new RuntimeException('Unexpected update.');
        }
        $this->writes[] = $id;
        return 1;
    }
}

$db = new wpdb();
$service = new WpService\Implementations\FakeWpService([
    'getPostTypes' => ['mod-text'],
    'getOption' => static function () use (&$service) {
        return $service->methodCalls['updateOption'][0][1] ?? 0;
    },
    'updateOption' => true,
    'deleteOption' => true,
    'wpSavePostRevision' => 1,
    'cleanPostCache' => true,
]);
$migration = new Municipio\Upgrade\V75\Version75($service, $db);
$migration->upgradeToVersion();
if (!$migration->hasMore() || $db->writes !== range(1, 100)) {
    throw new RuntimeException('First batch did not stop at the checkpoint.');
}
$migration->upgradeToVersion();
if ($migration->hasMore() || $db->writes !== range(1, 101) || count($service->methodCalls['deleteOption']) !== 1) {
    throw new RuntimeException('The final batch failed to resume or clear the checkpoint.');
}
echo "Municipio module batch migration passed.\n";
