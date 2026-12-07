<?php

namespace Municipio\Controller;

use Municipio\Controller\SingularPlace\GetPlaceActions;
use Municipio\Controller\SingularPlace\GetPlaceInfoList;
use Municipio\Controller\SingularPlace\RelatedPostItemFactory;
use Municipio\Helper\ReadingTime;
use Municipio\PostObject\CallToActionItems\CallToActionItemsResolver;
use Municipio\PostObject\PostObjectInterface;
use Municipio\PostsList\ViewCallableProviders\GetExcerpt;
use Municipio\PostsList\ViewCallableProviders\GetTagsComponentArguments;

/**
 * Class SingularPlace
 *
 * Used to represent physical places.
 */
class SingularPlace extends \Municipio\Controller\Singular
{
    public string $view = 'single-schema-place';

    public function init()
    {
        parent::init();

        $pageID = $this->getPageID();

        $this->data['relatedPosts'] = $this->getRelatedPosts($pageID);
        $this->data['relatedPostItems'] = $this->createRelatedPostItems(is_array($this->data['relatedPosts']) ? $this->data['relatedPosts'] : []);
        $this->data['placeInfoList'] = $this->createPlaceInfoList();
        $this->data['placeActions'] = $this->createActions();
    }

    /**
     * Create the view data for the related posts.
     *
     * @param PostObjectInterface[] $relatedPosts
     * @return array
     */
    private function createRelatedPostItems(array $relatedPosts): array
    {
        if ($relatedPosts === []) {
            return [];
        }

        $factory = new RelatedPostItemFactory(
            \Closure::fromCallable((new GetExcerpt($this->wpService))->getCallable()),
            \Closure::fromCallable((new GetTagsComponentArguments(
                $relatedPosts,
                $this->getTaxonomiesToDisplay(),
                $this->wpService,
                $this->acfService
            ))->getCallable()),
            static fn(PostObjectInterface $post) => ReadingTime::getReadingTimeFromPostObject(postObject: $post, i18n: true),
            new CallToActionItemsResolver($this->wpService),
            $this->data['labels']['readMore'] ?? ''
        );

        return array_map($factory->create(...), $relatedPosts);
    }

    /**
     * Get the taxonomies to display for the current post type, as configured for its archive.
     */
    private function getTaxonomiesToDisplay(): array
    {
        $taxonomies = $this->wpService->getThemeMod('archive_' . $this->post->getPostType() . '_taxonomies_to_display', []);

        return is_array($taxonomies) ? array_values(array_filter($taxonomies, 'is_string')) : [];
    }

    private function createActions(): array
    {
        $placeActions = GetPlaceActions::getPlaceActions($this->post);
        return $this->wpService->applyFilters('Municipio/Controller/SingularPlace/actions', $placeActions, $this->post);
    }

    private function createPlaceInfoList(): array
    {
        $placeInfoList = GetPlaceInfoList::getPlaceInfoList($this->post);
        return $this->wpService->applyFilters('Municipio/Controller/SingularPlace/placeInfoList', $placeInfoList, $this->post);
    }
}
