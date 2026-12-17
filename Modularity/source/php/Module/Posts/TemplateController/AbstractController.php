<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\TemplateController;

use Modularity\Helper\AcfService as AcfServiceHelper;
use Modularity\Helper\WpService as WpServiceHelper;
use Modularity\Module\Posts\Helper\Column as ColumnHelper;
use Modularity\Module\Posts\Helper\DisplayedPostFields;
use Modularity\Module\Posts\Helper\DomainChecker;
use Modularity\Module\Posts\Helper\EventStartTimestampResolver;
use Modularity\Module\Posts\Helper\GetFloatingCallToAction;
use Modularity\Module\Posts\Helper\GetTagsPerSite;
use Modularity\Module\Posts\Helper\RunInPostSite;
use Modularity\Module\Posts\Helper\ViewState\PostViewStateFactory;
use Modularity\Module\Posts\Helper\ViewState\PostViewStates;
use Municipio\Helper\Memoize\MemoizedFunction;
use Municipio\Helper\Post;
use Municipio\Helper\ReadingTime;
use Municipio\Helper\SiteSwitcher\SiteSwitcher;
use Municipio\MirroredPost\PostObject\MirroredPostObject;
use Municipio\PostObject\CallToActionItems\CallToActionItemsResolver;
use Municipio\PostObject\Decorators\PostObjectWithImageVisibility;
use Municipio\PostObject\PostObjectInterface;
use Municipio\PostsList\ViewCallableProviders\GetExcerpt;
use Municipio\PostsList\ViewCallableProviders\GetTagsComponentArguments;
use WpService\WpService;
/**
 * Class AbstractController
 *
 * @package Modularity\Module\Posts\TemplateController
 */
class AbstractController
{
    /** @var array */
    public $data = [];

    /** @var array */
    public $fields = [];

    /** @var \Modularity\Module\Posts\Posts */
    protected $module;

    protected DomainChecker $domainChecker;

    private ?PostViewStates $postViewStates = null;

    /**
     * AbstractController constructor.
     *
     * @param \Modularity\Module\Posts\Posts $module
     */
    public function __construct(\Modularity\Module\Posts\Posts $module)
    {
        $this->module = $module;
        $this->fields = $module->fields;
        $this->domainChecker = $module->domainChecker;
        $this->data = $this->addDataViewData($module->data, $module->fields);
        $this->data['posts'] = $this->preparePosts($module);
        $this->data['postViewStates'] = $this->getPostViewStates();
        $this->data = array_merge($this->data, $this->getPostFieldCallables($this->data['posts']));
        $this->data['getPostDateTimestamp'] = [$this, 'getPostDateTimestamp'];

        $this->data['classList'] = [];
    }

    public function getPostDateTimestamp(PostObjectInterface $post)
    {
        if (($this->fields['posts_data_schema_type'] ?? null) === 'Event') {
            $eventStartTimestamp = (new EventStartTimestampResolver())->getTimestamp($post);
            if ($eventStartTimestamp !== null) {
                return $eventStartTimestamp;
            }
        }

        return $post->getArchiveDateTimestamp();
    }

    /**
     * Get the view callables that resolve the displayed fields of a post, in the site the post comes from.
     *
     * @param PostObjectInterface[] $posts
     * @return array<string, \Closure>
     */
    private function getPostFieldCallables(array $posts): array
    {
        $wpService = $this->getWpService();
        $acfService = AcfServiceHelper::get();
        $runInPostSite = $this->createRunInPostSite();
        $taxonomies = is_array($this->fields['taxonomy_display'] ?? null) ? $this->fields['taxonomy_display'] : [];

        $displayedFields = new DisplayedPostFields(
            $this->data['posts_fields'] ?? [],
            ($this->data['posts_display_as'] ?? null) === 'news' ? 55 : 20,
            \Closure::fromCallable((new GetExcerpt($wpService))->getCallable()),
            static fn(PostObjectInterface $post) => ReadingTime::getReadingTimeFromPostObject(postObject: $post, i18n: true),
        );

        $getTags = new GetTagsPerSite(
            $posts,
            static fn(array $sitePosts) => (new GetTagsComponentArguments($sitePosts, $taxonomies, $wpService, $acfService))->getCallable(),
        );

        return [
            'getPostTitle' => $runInPostSite->wrap($displayedFields->getTitle(...)),
            'getExcerpt' => $runInPostSite->wrap($displayedFields->getExcerpt(...)),
            'getReadingTime' => $runInPostSite->wrap($displayedFields->getReadingTime(...)),
            'getCommentCount' => $runInPostSite->wrap($displayedFields->getCommentCount(...)),
            'getTags' => $runInPostSite->wrap($getTags),
            'getFloatingCallToAction' => $runInPostSite->wrap(new GetFloatingCallToAction(new CallToActionItemsResolver($wpService))),
        ];
    }

    /**
     * Create a runner for callables that should run in the site a post comes from.
     */
    protected function createRunInPostSite(): RunInPostSite
    {
        return new RunInPostSite(new SiteSwitcher($this->getWpService(), AcfServiceHelper::get()), $this->getWpService());
    }

    /**
     * Get the WpService instance.
     *
     * @return \WpService\WpService
     */
    private function getWpService(): WpService
    {
        return WpServiceHelper::get();
    }

    /**
     * Prepare posts for display.
     *
     * @param \Modularity\Module\Posts\Posts $module
     *
     * @return array
     */
    public function preparePosts(\Modularity\Module\Posts\Posts $module)
    {
        $viewStateFactory = $this->createPostViewStateFactory();
        $viewStates = $this->getPostViewStates();

        $stickyPosts = $this->addPostData($module->data['stickyPosts'] ?? []);
        foreach ($stickyPosts as $post) {
            $viewStates->set($post, $viewStateFactory->createSticky($post));
        }

        $posts = $this->addPostData($module->data['posts']);
        foreach ($posts as $index => $post) {
            $viewStates->set($post, $viewStateFactory->create($post, $index));
        }

        return array_merge($stickyPosts, $posts);
    }

    /**
     * Get the view states of the prepared posts.
     */
    protected function getPostViewStates(): PostViewStates
    {
        return $this->postViewStates ??= new PostViewStates();
    }

    /**
     * Create the factory for the view states of the posts, from the module settings.
     */
    private function createPostViewStateFactory(): PostViewStateFactory
    {
        $columnsClass = $this->data['posts_columns'] ?? null;
        $highlightedColumnsClass = $this->data['highlight_first_column'] ?? null;

        return new PostViewStateFactory(
            in_array('image', $this->data['posts_fields'] ?? [], true),
            is_string($columnsClass) && $columnsClass !== '' ? $columnsClass : 'o-grid-12@md',
            is_string($highlightedColumnsClass) && $highlightedColumnsClass !== '' ? $highlightedColumnsClass : null,
            !empty($this->fields['posts_open_links_in_new_tab']),
            $this->domainChecker,
        );
    }

    /**
     * Prepare and set data fields for posts display.
     *
     * @param array $data
     * @param array $fields
     *
     * @return array
     */
    public function addDataViewData(array $data, array $fields)
    {
        $data['posts_columns'] = $this->getWpService()->applyFilters(
            'Modularity/Display/replaceGrid',
            $fields['posts_columns'] ?? [],
        );
        $data['ratio'] = $fields['ratio'] ?? '16:9';

        $data['highlight_first_column_as'] = $fields['posts_display_highlighted_as'] ?? 'block';
        $data['highlight_first_column'] = !empty($fields['posts_highlight_first']) ? ColumnHelper::getFirstColumnSize($data['posts_columns']) : false;
        $data['imagePosition'] = $fields['image_position'] ?? false;
        $data['showDate'] = in_array('date', $fields['posts_fields'] ?? []);

        $data['getOriginalBlogName'] = new MemoizedFunction(
            fn(PostObjectInterface $post): ?string => empty($data['postsSources']) || count($data['postsSources']) <= 1
                ? null
                : $this->getWpService()->getBlogDetails($post->getBlogId())->blogname ?? $this->getWpService()->__(
                    'Unknown Blog',
                    'municipio',
                ),
            fn(PostObjectInterface $post) => $post->getBlogId(),
        );

        return $data;
    }

    /**
     * Create the post objects of the posts.
     *
     * @param \WP_Post[] $posts Array of WP_Post objects
     *
     * @return PostObjectInterface[]
     * TODO: This should require an array, but cant because sometimes it gets null.
     */
    public function addPostData($posts = [])
    {
        $posts = array_map(
            function (\WP_Post $post) {
                $post = clone $post; // Ensure we don't modify the original post object
                $post->post_content = $this->removePostsModuleBlocksFromContent($post->post_content);
                $originalBlogId = (int) ($post->originalBlogId ?? 0);

                if ($originalBlogId === 0) {
                    return Post::convertWpPostToPostObject($post);
                }

                $this->getWpService()->switchToBlog($originalBlogId);
                $postObject = Post::convertWpPostToPostObject($post);
                $this->getWpService()->restoreCurrentBlog();

                return new MirroredPostObject($postObject, $this->getWpService(), $originalBlogId);
            },
            $posts ?? [],
        );

        $displayImage = in_array('image', $this->data['posts_fields'] ?? [], true);

        return array_map(
            static fn(PostObjectInterface $post) => new PostObjectWithImageVisibility($post, $displayImage),
            $posts,
        );
    }

    private function removePostsModuleBlocksFromContent(string $content): string
    {
        // Use regex to remove Modularity Posts blocks from the content
        $pattern = '/<!--\s*wp:acf\/posts\s.*-->/';
        return preg_replace($pattern, '', $content);
    }

    public function postUsesSchemaTypeEvent(object $post): bool
    {
        return $post->getSchemaProperty('@type') === 'Event';
    }
}
