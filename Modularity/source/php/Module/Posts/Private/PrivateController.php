<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Private;

use Modularity\Module\Posts\Helper\ViewState\PostViewStates;
use Modularity\Module\Posts\Posts;
use Municipio\PostObject\PostObjectInterface;

class PrivateController
{
    private string $userMetaKey = 'privatePostsModule';

    public function __construct(
        private Posts $postsInstance,
    ) {
        add_filter('acf/prepare_field/key=field_678665cc4cc6e', [$this, 'onlyShowCustomMetaKeyFieldIfAdministrator']);

        add_filter('acf/update_value/key=field_678665cc4cc6e', [$this, 'checkForChangedMetaKeyValue'], 10, 4);

        $this->registerMeta();

        if ($this->postsInstance->postStatus === 'private') {
            $this->postsInstance->cacheTtl = 0;
            add_filter('Modularity/Module/Posts/template', [$this, 'checkIfModuleCanBeEditedByUser'], 999, 4);
        }
    }

    public function checkIfModuleCanBeEditedByUser($view, $instance, $data, $fields)
    {
        if (!$this->allowsUserModification($fields)) {
            return $view;
        }

        return 'private.blade.php';
    }

    public function decorateData(array $data, array $fields): array
    {
        if (!$this->allowsUserModification($fields)) {
            return $data;
        }

        $user = wp_get_current_user();
        $data['userMetaKey'] = $this->userMetaKey;
        $data['currentUser'] = $user->ID;
        $data['privateModuleMetaKey'] = $this->getPrivateMetaKey($fields);
        $data['userCanEditPosts'] = true;

        $hiddenPostIds = $this->getHiddenPostIds($data['currentUser'], (string) $data['privateModuleMetaKey']);
        $data['isPostChecked'] = static fn(PostObjectInterface $post): bool => !in_array($post->getId(), $hiddenPostIds, true);

        if (($data['postViewStates'] ?? null) instanceof PostViewStates) {
            $this->hidePosts($data['posts'], $hiddenPostIds, $data['postViewStates']);
        }

        return $data;
    }

    private function getPrivateMetaKey(array $fields): string|int
    {
        $privateModuleMetaKey = null;

        if (!empty($fields['save_as_custom_meta_key'])) {
            $privateModuleMetaKey = sanitize_title($fields['save_as_custom_meta_key']);
        }

        return !empty($privateModuleMetaKey) ? $privateModuleMetaKey : $this->postsInstance->ID;
    }

    /**
     * Get the IDs of the posts the user has chosen to hide.
     *
     * @return int[]
     */
    private function getHiddenPostIds(int $currentUser, string $privateModuleMetaKey): array
    {
        $userPosts = get_user_meta($currentUser, $this->userMetaKey, true);
        $visibilityByPostId = is_array($userPosts) && is_array($userPosts[$privateModuleMetaKey] ?? null)
            ? $userPosts[$privateModuleMetaKey]
            : [];

        return array_map('intval', array_keys(array_filter($visibilityByPostId, static fn($isVisible) => empty($isVisible))));
    }

    /**
     * Hide the posts the user has chosen to hide.
     *
     * @param PostObjectInterface[] $posts
     * @param int[] $hiddenPostIds
     */
    private function hidePosts(array $posts, array $hiddenPostIds, PostViewStates $viewStates): void
    {
        foreach ($posts as $post) {
            if (!in_array($post->getId(), $hiddenPostIds, true)) {
                continue;
            }

            $viewStates->set($post, $viewStates->get($post)->withClass('u-display--none'));
        }
    }

    private function allowsUserModification(array $fields): bool
    {
        return (
            $this->postsInstance->postStatus === 'private'
            && !empty($fields['allow_user_modification'])
            && is_user_logged_in()
        );
    }

    private function registerMeta(): void
    {
        register_meta('user', $this->userMetaKey, [
            'type' => 'object',
            'show_in_rest' => [
                'schema' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'type' => 'object',
                        'properties' => [
                            'key' => [
                                'type' => 'bool',
                            ],
                        ],
                        'additionalProperties' => true,
                    ],
                ],
            ],
            'single' => true,
        ]);
    }

    /**
     * Checks if the meta key value has changed and updates the user meta accordingly.
     *
     * @param mixed $value The new value of the meta key.
     * @param int $postId The ID of the post.
     * @param array $field The field array containing the key.
     * @param mixed $originalValue The original value of the meta key.
     * @return mixed The updated value of the meta key.
     */
    public function checkForChangedMetaKeyValue($value, $postId, $field, $originalValue)
    {
        $oldKey = get_field($field['key'], $postId);
        $oldKey = sanitize_title(empty($oldKey) ? $postId : $oldKey);

        $newKey = sanitize_title(empty($value) ? $postId : $value);

        if ($oldKey === $newKey) {
            return $value;
        }

        $user = wp_get_current_user();

        $userMeta = get_user_meta($user->ID, $this->userMetaKey, true);

        if (isset($userMeta[$oldKey])) {
            $userMeta[$newKey] = $userMeta[$oldKey];
            unset($userMeta[$oldKey]);

            update_user_meta($user->ID, $this->userMetaKey, $userMeta);
        }

        return $value;
    }

    /**
     * Determines if the custom meta key field should be shown only for administrators.
     *
     * @param mixed $field The field to be checked.
     *
     * @return mixed Returns the field if the current user is an administrator, otherwise returns false.
     */
    public function onlyShowCustomMetaKeyFieldIfAdministrator($field)
    {
        $user = wp_get_current_user();

        if (!$user->caps || !in_array('administrator', $user->caps)) {
            $field['wrapper']['class'] = 'acf-hidden';
        }

        return $field;
    }
}
