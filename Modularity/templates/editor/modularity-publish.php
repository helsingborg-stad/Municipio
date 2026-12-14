<?php
$pageId = (int) (\Modularity\Editor::$isEditing['id'] ?? 0);
if ($pageId && \Modularity\Editor\FrontendEditor::canEdit($pageId) && get_permalink($pageId)) : ?>
    <p><a class="button" href="<?php echo esc_url(add_query_arg('frontend-edit', 'true', get_permalink($pageId))); ?>">
        <?php esc_html_e('The new editing experience', 'municipio'); ?>
    </a><br><small><?php esc_html_e('Layout changes save immediately.', 'municipio'); ?></small></p>
<?php endif; ?>
<p>
    <ul>
        <!-- Page -->
        <li>
            <strong><?php _e('Page:', 'modularity'); ?></strong>
            <?php echo \Modularity\Editor::$isEditing['title']; ?>
            <?php if (isset(\Modularity\Editor::$isEditing['id']) && !is_null(\Modularity\Editor::$isEditing['id'])) : ?>
                (ID: <?php echo \Modularity\Editor::$isEditing['id']; ?>)
            <?php endif; ?>
        </li>

        <!-- Template -->
        <li>
            <strong><?php _e('Using template:', 'modularity'); ?></strong>
            <?php echo \Modularity\Editor::$isEditing['template']; ?>
        </li>
    </ul>
</p>

<div id="major-publishing-actions" style="margin: 0px -12px -12px;">
    <div id="publishing-action">
        <span class="spinner"></span>
        <input type="submit" value="<?php _e('Save', 'modularity'); ?>" class="button button-primary button-large" id="publish" name="publish">
    </div>
    <div class="clear"></div>
</div>
