<?php

namespace Municipio\Controller;

use DateTime;
use Modularity\Integrations\Component\ImageResolver;
use Municipio\PostsList\Block\PostsListEventsBlockRender\PostsListEventsBlockRender;
use Municipio\PostsList\Config\AppearanceConfig\DefaultAppearanceConfig;
use Municipio\PostsList\Config\AppearanceConfig\PostDesign;
use Municipio\PostsList\Config\FilterConfig\DefaultFilterConfig;
use Municipio\PostsList\Config\GetPostsConfig\DefaultGetPostsConfig;
use Municipio\PostsList\Config\GetPostsConfig\OrderDirection;
use Municipio\PostsList\PostsList;
use Municipio\PostsList\PostsListFactory;
use Municipio\SchemaData\Utils\SchemaToPostTypesResolver\SchemaToPostTypeResolver;

/**
 * Class SingularEvent
 */
class SingularEvent extends \Municipio\Controller\Singular
{
    protected object $postMeta;
    public string $view = 'single-schema-event';

    public const CURRENT_OCCASION_GET_PARAM = 'startDate';
    public const CURRENT_OCCASION_DATE_FORMAT = 'Y-m-d_H:i';
    private const RELATED_EVENTS_MAX_RESULTS = 6;

    /**
     * @inheritDoc
     */
    public function init()
    {
        parent::init();

        $this->populateLanguageObject();

        $event = $this->post->getSchema();

        $this->data['description'] = (new SingularEvent\Mappers\MapDescription($this->wpService))->map($event);
        $this->data['scheduleDescription'] = (new SingularEvent\Mappers\MapScheduleDescription($this->wpService, $this->tryGetCurrentDateFromGetParam()))->map($event);
        $this->data['priceListItems'] = (new SingularEvent\Mappers\MapPriceList($this->wpService))->map($event);
        $this->data['organizers'] = (new SingularEvent\Mappers\MapOrganizers($this->wpService))->map($event);
        $this->data['eventIsInThePast'] = (new SingularEvent\Mappers\MapEventIsInthePast($this->tryGetCurrentDateFromGetParam()))->map($event);
        $this->data['accessibilityFeatures'] = (new SingularEvent\Mappers\MapPhysicalAccessibilityFeatures())->map($event);
        $this->data['place'] = (new SingularEvent\Mappers\MapPlace())->map($event);
        $this->data['onlineAttendance'] = (new SingularEvent\Mappers\MapOnlineAttendance($this->wpService))->map($event);
        $this->data['occasions'] = (new SingularEvent\Mappers\MapOccasions($this->post->getPermalink(), $this->tryGetCurrentDateFromGetParam()))->map($event);
        $this->data['currentOccasion'] = (new SingularEvent\Mappers\MapCurrentOccasion(...$this->data['occasions']))->map($event);
        $this->data['icsUrl'] = (new SingularEvent\Mappers\MapIcsUrlFromOccasion($this->data['currentOccasion'], $this->wpService))->map($event);
        $this->data['galleryComponentAttributes'] = (new SingularEvent\Mappers\MapGallery(new ImageResolver(), $this->getFeaturedImageId()))->map($event);
        $this->data['bookingLink'] = (new SingularEvent\Mappers\MapBookingLink($this->tryGetCurrentDateFromGetParam()))->map($event);
        $this->data['relatedEventsBlock'] = $this->getPostsListData();

        // Ensure we are visiting a singular occasion if occasions exist
        (new SingularEvent\EnsureVisitingSingularOccasion\EnsureVisitingSingularOccasion(
            new SingularEvent\EnsureVisitingSingularOccasion\Redirect\Redirect($this->wpService),
            $this->tryGetCurrentDateFromGetParam(),
            ...$this->data['occasions'],
        ))->ensureVisitingSingularOccasion();

        $this->trySetHttpStatusHeader($this->data['eventIsInThePast']);
    }

    private function getPostsListData(): ?string
    {
        $relatedEventIds = $this->getRelatedEventsIds();

        if (count($relatedEventIds) === 0) {
            return null;
        }

        $eventsBlockRenderer = new PostsListEventsBlockRender($this->wpService, new SchemaToPostTypeResolver(\Municipio\Helper\PostTypeSettings::get(), $this->wpService));

        return $eventsBlockRenderer->render([
            'includedPostIds' => $relatedEventIds,
        ]);
    }

    /**
     * Get related events ids based on shared taxonomies
     *
     * @return int[]
     */
    public function getRelatedEventsIds(): array
    {
        $wpdb = $this->getWpDb();

        $terms = $this->post->getTerms(['event_keywords_name']);
        $termIds = array_map(fn($term) => $term->term_id, $terms);

        if (empty($termIds)) {
            return [];
        }

        $termIdsSql = implode(',', array_map('intval', $termIds));
        $maxResults = self::RELATED_EVENTS_MAX_RESULTS;

        $results = $wpdb->get_results($wpdb->prepare(
            "
            SELECT p.ID, COUNT(*) AS shared_terms
            FROM {$wpdb->posts} AS p
            INNER JOIN {$wpdb->term_relationships} AS tr ON p.ID = tr.object_id
            INNER JOIN {$wpdb->term_taxonomy} AS tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
            WHERE tt.term_id IN ($termIdsSql)
            AND p.post_status = 'publish'
            AND p.post_type = %s
            AND p.ID != %d
            GROUP BY p.ID
            ORDER BY shared_terms DESC, p.post_date DESC
            LIMIT {$maxResults}
            ",
            $this->post->getPostType(),
            $this->post->getId(),
        ));

        return array_map(fn($post) => (int) $post->ID, $results ?? []);
    }

    /**
     * Populate the language object.
     */
    private function populateLanguageObject(): void
    {
        $this->data['lang']->description = $this->wpService->__('Description', 'municipio');
        $this->data['lang']->addToCalendar = $this->wpService->__('Add to calendar', 'municipio');
        $this->data['lang']->bookingTitle = $this->wpService->__('Tickets & registration', 'municipio');
        $this->data['lang']->bookingButton = $this->wpService->__('Go to booking page', 'municipio');
        $this->data['lang']->bookingDisclaimer = $this->wpService->__('Tickets are sold according to the reseller.', 'municipio');
        $this->data['lang']->occasionsTitle = $this->wpService->__('Date and time', 'municipio');
        $this->data['lang']->moreOccasions = $this->wpService->__('More occasions', 'municipio');
        $this->data['lang']->placeTitle = $this->wpService->__('Place', 'municipio');
        $this->data['lang']->directionsLabel = $this->wpService->__('Get directions', 'municipio');
        $this->data['lang']->priceTitle = $this->wpService->__('Price', 'municipio');
        $this->data['lang']->organizersTitle = $this->wpService->__('Organizers', 'municipio');
        $this->data['lang']->accessibilityTitle = $this->wpService->__('Accessibility', 'municipio');
        $this->data['lang']->expiredEventNotice = $this->wpService->__('This event has already taken place.', 'municipio');
        $this->data['lang']->relatedEventsTitle = $this->wpService->__('Related events', 'municipio');
        $this->data['lang']->readMore = $this->wpService->__('Read more', 'municipio');
        $this->data['lang']->linksTitle = $this->wpService->__('Links', 'municipio');
        $this->data['lang']->galleryLabel = $this->wpService->_x('Gallery', 'Event', 'municipio');
    }

    /**
     * Try to set HTTP status header
     * If the event is in the past, set 410 Gone
     */
    private function trySetHttpStatusHeader(bool $eventIsInThePast): void
    {
        if ($eventIsInThePast) {
            $this->wpService->statusHeader(410);
        }
    }

    /**
     * Try to get the current date from the GET parameter
     */
    private function tryGetCurrentDateFromGetParam(): ?DateTime
    {
        $startDateParam = $_GET[self::CURRENT_OCCASION_GET_PARAM] ?? null;

        if (empty($startDateParam)) {
            return null;
        }

        return DateTime::createFromFormat(
            self::CURRENT_OCCASION_DATE_FORMAT,
            $startDateParam,
            $this->wpService->wpTimezone(),
        ) ?: null;
    }

    /**
     * Get the id of the featured image, if any
     */
    private function getFeaturedImageId(): ?int
    {
        return (int) $this->wpService->getPostThumbnailId($this->post->getId()) ?: null;
    }

    private function getWpDb(): \wpdb
    {
        return \Municipio\Helper\Wpdb::get();
    }
}
