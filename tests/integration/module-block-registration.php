<?php

// Run in a disposable WordPress request with wp eval-file tests/integration/module-block-registration.php.
use Modularity\App;
use Modularity\Editor\ModuleRestController;
use Modularity\Module;
use Modularity\ModuleManager;

class RegistrationExample extends Module
{
    public $slug = 'test-default';

    public function init()
    {
        $this->nameSingular = $this->namePlural = 'Registration example';
        $this->description = 'Test block registration';
    }
}

class LegacyDeclarationExample extends RegistrationExample
{
    public $slug = 'test-declared';
    public $isBlockCompatible = false;
}

class LegacyAssignmentExample extends RegistrationExample
{
    public $slug = 'test-assigned';

    public function init()
    {
        parent::init();
        $this->isBlockCompatible = true;
    }
}

$warnings = [];
add_action('doing_it_wrong_run', static function ($method, $message) use (&$warnings) {
    if ($method === ModuleManager::class . '::register') {
        $warnings[] = $message;
    }
}, 10, 2);
add_filter('doing_it_wrong_trigger_error', static fn($trigger, $method) =>
    $method === ModuleManager::class . '::register' ? false : $trigger, 10, 2);

$modules = [new RegistrationExample(), new LegacyDeclarationExample(), new LegacyAssignmentExample()];
$blocks = clone ModuleManager::$blockManager;
$blocks->classes = [];
ModuleManager::$enabled = [];
foreach ($modules as $module) {
    $type = ModuleManager::prefixSlug($module->slug);
    ModuleManager::$enabled[] = $type;
    App::$moduleManager->register($module);
    $blocks->classes[$module->slug] = $module;
}
$blocks->registerBlocks();

foreach ($modules as $module) {
    $type = $module->moduleSlug;
    if (get_post_type_object($type)?->rest_controller_class !== ModuleRestController::class
        || !acf_block_uses_post_meta(['name' => 'acf/' . $type])
        || !WP_Block_Type_Registry::get_instance()->is_registered('acf/' . $module->slug)) {
        throw new RuntimeException("Missing block support for {$type}");
    }
}
if (count($warnings) !== 2 || !str_contains($warnings[0], LegacyDeclarationExample::class)
    || !str_contains($warnings[1], LegacyAssignmentExample::class)) {
    throw new RuntimeException('Expected one developer notice per obsolete flag.');
}
echo "Module block registration passed.\n";
