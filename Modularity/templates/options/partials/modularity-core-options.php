<?php

use Modularity\Editor\ModuleEditors;

?>
<fieldset class="modularity-form-group">
    <?php foreach (ModuleEditors::labels() as $key => $label): ?>
        <p>
            <input type="hidden" name="<?php echo esc_attr($this->getFieldName($key)); ?>" value="off">
            <label>
                <input type="checkbox" name="<?php echo esc_attr($this->getFieldName($key)); ?>" value="on"
                    <?php checked(ModuleEditors::enabled($key)); ?>>
                <?php echo esc_html($label); ?>
            </label>
        </p>
    <?php endforeach; ?>
</fieldset>
