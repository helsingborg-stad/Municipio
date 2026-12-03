<?php

namespace Municipio\Controller;

use AcfService\AcfService;
use Municipio\Controller\Header\HeaderFactory;
use Municipio\Controller\Header\Helper\LogoScrollShrinkSettings;
use Municipio\Controller\Header\Helper\HeaderComponents;
use Municipio\Controller\Navigation\Config\MenuConfig;
use Municipio\Controller\Navigation\MenuBuilderInterface;
use Municipio\Controller\Navigation\MenuDirector;
use Municipio\Helper\CurrentPostId;
use Municipio\Helper\FormatObject;
use Municipio\Helper\SiteSwitcher\SiteSwitcherInterface;
use Municipio\Helper\TranslatedLabels;
use Municipio\Helper\User\User;
use Municipio\ImagePreload\Header\HeroImageContractResolver;
use Municipio\ImagePreload\Header\HeroImageModuleProvider;
use Municipio\ImagePreload\Header\HeroImagePreloadResolver;
use Municipio\ImagePreload\Header\HeroSidebarModuleProvider;
use Municipio\ImagePreload\Header\HeroWidgetModuleProvider;
use Municipio\PostObject\PostObjectInterface;
use Municipio\Styleguide\Customize\ResolvePostTypeScope;
use Municipio\Theme\Footer\FooterAreas;
use WpService\WpService;

/**
 * This class serves as the base controller for all controllers in the theme.
 */
class BaseController
{
    /**
     * Holds the view's data
     * @var array
     */
    public $data = [];

    /**
     * WordPress Global states
     * @var object
     */
    protected $wpQuery = null;

    /**
     * WordPress Posts object
     * @var object
     */
    protected $posts = null;

    /**
     * @var null $db The database connection object.
     */
    protected $db = null;

    /**
     * @var int $pageId The current page id.
     */
    protected ?int $pageId = null;

    /**
     * @var array $standardMenuDecorators The standard menu decorators.
     */
    protected array $standardMenuDecorators = [];

    /**
     * Init data fetching
     * @var object
     */
    public function __construct(
        protected MenuBuilderInterface $menuBuilder,
        protected MenuDirector $menuDirector,
        protected WpService $wpService,
        protected AcfService $acfService,
        protected SiteSwitcherInterface $siteSwitcher,
        protected User $userHelper,
    ) {
        //Store globals
        $this->globalToLocal('wp_query', 'wpQuery');
        $this->globalToLocal('posts');
        $this->globalToLocal('wpdb', 'db');

        //Send globals to view
        $this->data['wpQuery'] = $this->wpQuery;

        $this->data['heroImagePreload'] = (new HeroImagePreloadResolver(
            new HeroImageModuleProvider(
                new HeroSidebarModuleProvider(),
                new HeroWidgetModuleProvider($this->wpService),
            ),
            new HeroImageContractResolver($this->acfService),
        ))->resolve();

        //Basic
        $this->data['ajaxUrl'] = $this->getAjaxUrl();
        $this->data['bodyClass'] = $this->getBodyClass();
        $this->data['languageAttributes'] = $this->getLanguageAttrs();
        $this->data['homeUrl'] = $this->getHomeUrl();
        $this->data['adminUrl'] = $this->getAdminUrl();
        $this->data['homeUrlPath'] = $this->getHomeUrlPath();
        $this->data['siteName'] = $this->getSiteName();

        // Feeds
        $this->data['rssFeedUrls'] = $this->getAllPublicPostTypeRssFeeds();

        //View porperties
        $this->data['isFrontPage'] = is_front_page() || is_home() ? true : false;
        $this->data['isArchive'] = is_archive();
        $this->data['isSingular'] = is_singular();
        $this->data['isSingle'] = is_single();
        $this->data['isSticky'] = is_sticky();
        $this->data['hasBlocks'] = $this->hasBlocks();

        //Post data
        $this->data['pageTitle'] = $this->getPageTitle();
        $this->data['pagePublished'] = $this->getPagePublished();
        $this->data['pageModified'] = $this->getPageModified();
        $this->data['pageID'] = CurrentPostId::get();
        $this->data['pageParentID'] = $this->getPageParentID();

        //Customization data
        $this->data['customizer'] = apply_filters('Municipio/Controller/Customizer', []);
        $this->data['styleguideCustomizeMarkup'] = $this->wpService->applyFilters('Municipio/Styleguide/CustomizeMarkup', null);

        //Logotypes
        $this->data['logotype'] = $this->getLogotype($this->data['customizer']->headerLogotype ?? 'standard', true);
        $this->data['footerLogotype'] = $this->getLogotype($this->data['customizer']->footerLogotype ?? 'negative');
        $this->data['subfooterLogotype'] = $this->getSubfooterLogotype($this->data['customizer']->footerSubfooterLogotype ?? false);
        $this->data['footerBackgroundImageStyle'] = $this->getFooterBackgroundImageStyle();
        $this->data['preFooterImageUrl'] = $this->getPreFooterImageUrl();
        $this->data['preFooterImageStyle'] = $this->getPreFooterImageStyle();
        $this->data['preFooterImageClassList'] = $this->getPreFooterImageClassList();
        $this->data['emblem'] = $this->getEmblem();
        $this->data['showEmblemInHero'] = $this->data['customizer']->showEmblemInHero ?? true;
        $brandTextOption = get_option('brand_text', '');
        $this->data['brandText'] = $this->getMultilineTextAsArray(is_string($brandTextOption) ? $brandTextOption : '');
        $this->data['headerBrandEnabled'] = $this->data['customizer']?->headerBrandEnabled && !empty($this->data['brandText']);

        // Footer
        [$footerColumns, $footerAreas] = $this->getFooterSettings();
        $this->data['footerColumns'] = $footerColumns;
        $this->data['footerGridSize'] = floor(12 / $footerColumns);
        $this->data['footerAreas'] = $footerAreas;

        // Header
        $flexibleHeader = new \Municipio\Controller\Header\Flexible(
            new HeaderFactory(
                $this->data['customizer']
            ),
            new LogoScrollShrinkSettings($this->data['customizer'])
        );

        $this->data['headerData'] = $flexibleHeader->getHeaderData();

        $logoScrollShrinkSettings = $flexibleHeader->getLogoScrollShrinkSettings($this->wpService->isCustomizePreview());
        $this->data['logoScrollShrinkEnabled'] = $logoScrollShrinkSettings['enabled'];
        $this->data['logoScrollShrinkOverlapMultiplier'] = $logoScrollShrinkSettings['overlapMultiplier'];
        $this->data['logoScrollShrinkAspectRatio'] = $logoScrollShrinkSettings['aspectRatio'];

        $this->data['hasSeparateBrandText'] = $this->getHeaderComponents()->has('brand-text');
        $this->data['hasMegaMenu'] = $this->getHeaderComponents()->has('mega-menu');
        $this->data['hasSearchModal'] = $this->getHeaderComponents()->has('search-modal');

        $this->menuDirector->setBuilder($this->menuBuilder);

        // Accessibility menu
        $accessibilityMenuConfig = new MenuConfig(
            'accessibility',
            '',
        );

        $this->menuBuilder->setConfig($accessibilityMenuConfig);
        $this->menuDirector->buildAccessibilityMenu();
        $this->data['accessibilityMenu'] = $this->menuBuilder->getMenu()->getMenu();

        if (!$this->wpService->is404()) {
            // Breadcrumb menu
            $breadcrumbMenuConfig = new MenuConfig(
                'breadcrumb',
                '',
            );

            $this->menuBuilder->setConfig($breadcrumbMenuConfig);
            $this->menuDirector->buildBreadcrumbMenu();
            $this->data['breadcrumbMenu'] = $this->menuBuilder->getMenu()->getMenu();
        }

        // Mobile menu
        $mobileMenuConfig = new MenuConfig(
            'mobile',
            'secondary-menu',
            false,
            false,
            $this->isMenuPagetreeFallbackEnabled('mobile'),
        );

        $this->menuBuilder->setConfig($mobileMenuConfig);
        $mobileMenuConfig->getFallbackToPageTree() ? $this->menuDirector->buildMixedPageTreeMenu(true) : $this->menuDirector->buildStandardMenu();
        $this->data['mobileMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Primary menu
        $primaryMenuConfig = new MenuConfig(
            'primary',
            'main-menu',
            isset($this->data['customizer']->primaryMenuDropdown) ? !$this->data['customizer']->primaryMenuDropdown : false,
            false,
            $this->isMenuPagetreeFallbackEnabled('primary'),
        );

        $this->menuBuilder->setConfig($primaryMenuConfig);
        $primaryMenuConfig->getFallbackToPageTree() ? $this->menuDirector->buildStandardWithPageTreeFallbackMenu() : $this->menuDirector->buildStandardMenu();
        $this->data['primaryMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Mobile secondary menu
        $mobileMenuSecondaryConfig = new MenuConfig(
            'mobile-secondary',
            'mobile-drawer',
        );

        $this->menuBuilder->setConfig($mobileMenuSecondaryConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['mobileSecondaryMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Mega menu
        $megaMenuConfig = new MenuConfig(
            'mega-menu',
            'mega-menu',
            false,
            false,
            $this->isMenuPagetreeFallbackEnabled('mega'),
        );

        $this->menuBuilder->setConfig($megaMenuConfig);
        $megaMenuConfig->getFallbackToPageTree() ? $this->menuDirector->buildMixedPageTreeMenu() : $this->menuDirector->buildStandardMenu();
        $this->data['megaMenu'] = $this->menuBuilder->getMenu()->getMenu();

        $quicklinksMenuConfig = new MenuConfig(
            'quicklinks',
            'quicklinks-menu',
            true,
        );

        // Quicklinks menu
        $this->menuBuilder->setConfig($quicklinksMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['quicklinksMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Tab menu
        $tabMenuConfig = new MenuConfig(
            'tab',
            'header-tabs-menu',
        );

        $this->menuBuilder->setConfig($tabMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['tabMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Help menu
        // TODO: Find out what it does
        $helpMenuConfig = new MenuConfig(
            'help',
            'help-menu',
        );

        $this->menuBuilder->setConfig($helpMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['helpMenuItems'] = $this->menuBuilder->getMenu()->getMenu()['items'] ?? [];

        // Dropdown menu
        // TODO: Find out what it does
        $dropdownMenuConfig = new MenuConfig(
            'dropdown',
            'dropdown-links-menu',
        );

        $this->menuBuilder->setConfig($dropdownMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['dropdownMenuItems'] = $this->menuBuilder->getMenu()->getMenu()['items'] ?? [];

        // Floating menu
        $floatingMenuConfig = new MenuConfig(
            'floating',
            'floating-menu',
            true,
        );

        $this->menuBuilder->setConfig($floatingMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['floatingMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // App mode tab bar
        $this->data['isAppMode'] = (bool) apply_filters('Municipio/AppMode/isActive', false);
        if ($this->data['isAppMode']) {
            $this->menuBuilder->setConfig(new MenuConfig('app-tab', \Municipio\AppMode\AppMode::MENU_LOCATION, true));
            $this->menuDirector->buildStandardMenu();

            $appNavigation = new \Municipio\AppMode\AppNavigation(
                $this->menuBuilder->getMenu()->getMenu()['items'] ?? [],
                (string) ($_SERVER['REQUEST_URI'] ?? '/'),
                home_url('/'),
                $this->getAppBarFallbackTitle(),
            );

            $this->data['appTabMenu'] = $appNavigation->getTabs();
            $this->data['appBar']     = $appNavigation->getBar();
        }

        // Language menu
        $languageMenuConfig = new MenuConfig(
            'language',
            'language-menu',
        );

        $this->menuBuilder->setConfig($languageMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['languageMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Site selector menu
        $siteselectorMenuConfig = new MenuConfig(
            'siteselector',
            'siteselector-menu',
            true,
        );

        $this->menuBuilder->setConfig($siteselectorMenuConfig);
        $this->menuDirector->buildStandardMenu();
        $this->data['siteselectorMenu'] = $this->menuBuilder->getMenu()->getMenu();

        // Sidebar menu
        $secondaryMenuPostTypeConfig = new MenuConfig(
            'sidebar',
            $this->wpService->getPostType() . '-secondary-menu',
        );

        $secondaryMenuConfig = new MenuConfig(
            'sidebar',
            'secondary-menu',
            false,
            empty($this->data['primaryMenu']['items']) ? false : true,
            $this->isMenuPagetreeFallbackEnabled('secondary'),
        );

        $this->menuBuilder->setConfig($secondaryMenuPostTypeConfig);
        $this->menuDirector->buildStandardMenu();
        $secondaryMenu = $this->menuBuilder->getMenu()->getMenu();

        if (empty($secondaryMenu['items'])) {
            $this->menuBuilder->setConfig($secondaryMenuConfig);
            $secondaryMenuConfig->getFallbackToPageTree() ? $this->menuDirector->buildMixedPageTreeMenu() : $this->menuDirector->buildStandardMenu();
            $secondaryMenu = $this->menuBuilder->getMenu()->getMenu();
        }

        $this->data['secondaryMenu'] = $secondaryMenu;

        //Helper nav placement
        $this->data['helperNavBeforeContent'] = apply_filters('Municipio/Partials/Navigation/HelperNavBeforeContent', true);

        //Get labels for menu
        $this->data['floatingMenuLabels'] = $this->getFloatingMenuLabels();
        $this->data['floatingMenuLabelsCustomize'] = $this->getFloatingMenuLabelsCustomize();
        $this->data['quicklinksOptions'] = $this->getQuicklinksOptions();
        $this->data['megaMenuLabels'] = $this->getmegaMenuLabels();

        //Get language menu options
        $this->data['languageMenuOptions'] = $this->getLanguageMenuOptions();

        // Show sidebars if not set to false in template controllers
        $this->data['showSidebars'] = true;

        // Get date & time formats
        $this->data['dateTimeFormat'] = \Municipio\Helper\DateFormat::getDateFormat('date-time');
        $this->data['dateFormat'] = \Municipio\Helper\DateFormat::getDateFormat('date');
        $this->data['timeFormat'] = \Municipio\Helper\DateFormat::getDateFormat('time');

        //User is authenticated
        $this->data['user'] = $this->wpService->wpGetCurrentUser();
        $this->data['isAuthenticated'] = $this->wpService->isUserLoggedIn();
        $this->data['isAdminBarShowing'] = $this->wpService->isAdminBarShowing();
        $this->data['loginUrl'] = $this->wpService->wpLoginUrl(
            $this->getCurrentUrl(['loggedin' => 'true']),
        );
        $this->data['logoutUrl'] = $this->wpService->wpLogoutUrl(
            $this->getCurrentUrl(['loggedout' => 'true']),
        );

        // User basic details
        $this->data['userDetails'] = $this->getUserDetails();

        //User role
        $this->data['userRole'] = $this->getUserRole(); //TODO: MOVE TO USER HELPER CLASS

        //User group
        $this->data['userGroup'] = $this->wpService->isUserLoggedIn()
            ? (object) [
                'group' => $this->userHelper->getUserGroup(),
                'url' => $this->userHelper->getUserGroupUrl(),
                'shortname' => $this->userHelper->getUserGroupShortname(),
            ]
            : null;

        //Show admin notices
        $this->data['showAdminNotices'] = $this->showAdminNotices(); //TODO: MOVE TO USER HELPER CLASS

        //Search
        $this->data['showHeaderSearchDesktop'] = $this->showSearchForm('header');
        $this->data['showHeaderSearchMobile'] = $this->showSearchForm('mobile');
        $this->data['showNavigationSearch'] = $this->showSearchForm('navigation');
        $this->data['showQuicklinksSearch'] = $this->showSearchForm('quicklinks');
        $this->data['showMegaMenuSearch'] = $this->showSearchForm('mega-menu');
        $this->data['showHeroSearch'] = $this->showSearchForm('hero');
        $this->data['showMobileSearchDrawer'] = $this->showSearchForm('mobile-drawer');
        $this->data['searchQuery'] = get_search_query();

        // Current posttype
        $this->data['postTypeDetails'] = \Municipio\Helper\PostType::postTypeDetails();
        $this->data['postType'] = $this->data['postTypeDetails']->name ?? '';
        $this->data['postTypeScope'] = (new ResolvePostTypeScope())->resolve(
            $this->data['postType'],
            $this->data['isSingle'],
            $this->data['isArchive'],
        );

        // Get page template
        $this->data['pageTemplate'] = $this->getPageTemplate();

        // Skip links
        $this->data['skipToMainContentLink'] = $this->setSkipLinkValue();
        $this->data['hasSideMenu'] = $this->hasSideMenu();
        $this->data['hasMainMenu'] = $this->hasMainMenu();
        $this->data['skipToMainMenuLink'] = $this->hasPrimaryMenu()
            ? '#main-menu'
            : '#mobile-menu-trigger-open';

        $this->data['structuredData'] = \Municipio\Helper\Data::normalizeStructuredData([]);

        //Notice storage
        $this->data['notice'] = [];

        //Column sizes
        $this->data['leftColumnSize'] = $this->getColumnSize('left', $this->data['customizer']);
        $this->data['rightColumnSize'] = $this->getColumnSize('right', $this->data['customizer']);

        //Language
        $this->data['lang'] = TranslatedLabels::getLang(
            [
                'searchFor' => ucfirst(strtolower($this->data['postTypeDetails']->labels->search_items ?? __('Search for content', 'municipio'))),
                'noResult' => $this->data['postTypeDetails']->labels->not_found ?? __('No items found at this query.', 'municipio'),
                'logout' => __('Logout', 'municipio'),
                'login' => __('Login', 'municipio'),
                'close' => __('Close', 'municipio'),
            ],
        );

        $this->data['labels'] = (array) $this->data['lang'];

        //Drawer "You are here" badge
        $this->data['drawerCurrentBadgeClass'] = $this->isDrawerCurrentBadgeEnabled() ? 's-drawer-menu--current-badge' : '';
        $this->data['drawerCurrentBadgeStyle'] = $this->getDrawerCurrentBadgeStyle();

        add_filter(
            'ComponentLibrary/Component/Lang',
            function ($obj) {
                static $langByLocale = [];
                $locale = get_locale();

                if (!isset($langByLocale[$locale])) {
                    $langByLocale[$locale] = [
                        'visit' => __('Visit', 'municipio'),
                        'email' => __('Email', 'municipio'),
                        'call' => __('Call', 'municipio'),
                        'address' => __('Address', 'municipio'),
                        'visitingAddress' => __('Visiting address', 'municipio'),
                        'goToHomepage' => __('Go to homepage', 'municipio'),
                    ];
                }

                return (object) array_merge((array) $obj, $langByLocale[$locale]);
            },
            10,
            1,
        );

        if (!empty($_SERVER['HTTP_HOST'])) {
            add_filter(
                'ComponentLibrary/Component/Attribute',
                function ($attributes) {
                    if (!empty($attributes['href'])) {
                        $parsedUrl = parse_url($attributes['href']);

                        if (!empty($parsedUrl['host']) && $parsedUrl['host'] !== (empty($_SERVER['HTTP_HOST']) ? '' : $_SERVER['HTTP_HOST'])) {
                            $attributes['data-js-original-link'] = $attributes['href'];
                        }
                    }

                    return $attributes;
                },
                10,
                1,
            );
        }

        //Wordpress hooks
        $this->data['hook'] = (object) array(
            'innerLoopStart' => $this->hook('inner_loop_start'),
            'innerLoopEnd' => $this->hook('inner_loop_end'),
            'articleContentBefore' => $this->hook('article_content_before'),
            'articleContentAfter' => $this->hook('article_content_after'),
            'signatureBefore' => $this->hook('signature_before'),
            'signatureAfter' => $this->hook('signature_after'),
            'loopStart' => $this->hook('loop_start'),
            'loopEnd' => $this->hook('loop_end'),
            'secondaryLoopStart' => $this->hook('secondary_loop_start'),
            'secondaryLoopEnd' => $this->hook('secondary_loop_end'),
        );

        $this->data['quicklinksPlacement'] = $this->wpService->applyFilters(
            'Municipio/QuickLinksPlacement',
            $this->acfService->getField('quicklinks_placement', $this->data['pageID']),
            $this->data['pageID'],
        );

        // Add filters to add emblem on blocks and cards with placeholders
        add_filter('ComponentLibrary/Component/Icon/Data', [$this, 'componentDataEmblemFilter'], 10, 1);

        $googleTranslate = new \Municipio\Helper\GoogleTranslate();

        $this->init();

        // Template-specific asset requirements are declared from init(). Capture
        // WordPress output only afterwards so their styles reach the document head.
        $this->data['wpHeader'] = $this->getWpHeader();
        $this->data['wpFooter'] = $this->getWpFooter();
    }

    /**
     * Get the current user details
     *
     * @return object
     */
    private function getUserDetails(): ?object
    {
        $user = $this->wpService->wpGetCurrentUser();

        if (!$user) {
            return null;
        }

        $firstName = trim((string) $user->first_name);
        $lastName = trim((string) $user->last_name);
        $displayName = trim((string) $user->display_name);
        $username = trim((string) $user->user_login);

        $fullName = trim($firstName . ' ' . $lastName);

        $resolvedDisplayName = $fullName !== '' ? $fullName : ($displayName !== '' ? $displayName : $username);
        $resolvedFirstName = $firstName !== '' ? $firstName : ($displayName !== '' ? $displayName : $username);
        $resolvedLastName = $lastName !== '' ? $lastName : $username;

        return (object) [
            'id' => $user->ID,
            'email' => strtolower($user->user_email),
            'displayname' => ucwords($resolvedDisplayName),
            'firstname' => ucwords($resolvedFirstName),
            'lastname' => ucwords($resolvedLastName),
        ];
    }

    /**
     * Get the current URL with optional query parameters.
     *
     * @param array $queryParam Key-value pairs to add or override in the query string.
     * @return string The full URL.
     */
    private function getCurrentUrl(array $queryParam = []): string
    {
        $permalink = urldecode($this->wpService->getPermalink(\Municipio\Helper\CurrentPostId::get()));
        $permalink = add_query_arg($queryParam, $permalink);
        return urldecode($permalink ?? '');
    }

    /**
     * Get the emblem to use
     *
     * @param array $data
     * @return array
     */
    public function componentDataEmblemFilter($data)
    {
        $contexts = isset($data['context']) ? (array) $data['context'] : [];
        if (in_array('component.image.placeholder.icon', $contexts)) {
            $data['label'] = __('Emblem', 'municipio');
            $data['icon'] = $this->getEmblem();
        }
        return $data;
    }

    /**
     * Run WordPress hooks
     *
     * @param string $hookKey
     *
     * @return mixed Returns the output of the hook, mixed values.
     */
    public function hook($hookKey): string
    {
        ob_start();
        do_action($hookKey);
        return apply_filters('Municipio/Hook/' . \Municipio\Helper\FormatObject::camelCase($hookKey), ob_get_clean());
    }

    /**
     * Get WordPress site name
     *
     * @return string
     */
    public function getSiteName(): string
    {
        $siteName = get_bloginfo('name');
        if (!is_string($siteName) || $siteName === null) {
            $siteName = '';
        }
        $filtered = apply_filters('Municipio/SiteName', $siteName);
        return is_string($filtered) ? $filtered : '';
    }

    /**
     * Get WordPress header
     *
     * @return string
     */
    public function getWpHeader(): string
    {
        ob_start();
        wp_head();
        $header = apply_filters('Municipio/HeaderHTML', ob_get_clean());
        return is_string($header) ? $header : '';
    }

    /**
     * Get WordPress footer
     *
     * @return string
     */
    public function getWpFooter(): string
    {
        ob_start();
        wp_footer();
        $footer = apply_filters('Municipio/FooterHTML', ob_get_clean());
        return is_string($footer) ? $footer : '';
    }

    /**
     * Get current page ID
     */
    public function getPageID(): int
    {
        return CurrentPostId::get();
    }

    /**
     * Get current parent ID
     *
     * @return integer
     */
    public function getPageParentID(): int
    {
        $parentId = wp_get_post_parent_id(CurrentPostId::get());
        return is_int($parentId) ? $parentId : 0;
    }

    /**
     * Should show admin notices
     */
    public function showAdminNotices()
    {
        if (is_user_logged_in() && current_user_can('edit_themes')) {
            return true;
        }
        return false;
    }

    /**
     * Detect use of gutenberg editor on current page
     */
    public function hasBlocks()
    {
        //Backwards compability with old versions of wp
        if (!function_exists('has_blocks')) {
            return false;
        }

        return has_blocks(CurrentPostId::get());
    }

    /**
     * Get floating menu labels
     *
     * @return object
     */
    public function getFloatingMenuLabels(): object
    {
        $menuObject = wp_get_nav_menu_object(get_nav_menu_locations()['floating-menu'] ?? '');

        return (object) apply_filters(
            'Municipio/FloatingMenuLabels',
            [
                'heading' => get_field('floating_popup_heading', $menuObject),
                'buttonLabel' => get_field('floating_toggle_button_label', $menuObject),
                'buttonIcon' => get_field('toggle_button_icon', $menuObject),
            ],
        );
    }

    public function getFloatingMenuLabelsCustomize(): object
    {
        return (object) apply_filters(
            'Municipio/FloatingMenuLabelsCustomize',
            [
                'buttonLabel' => __('Design', 'municipio') ?? '',
            ],
        );
    }

    /**
     * Get mega menu labels
     *
     * @return object
     */
    public function getmegaMenuLabels(): object
    {
        $menuObject = wp_get_nav_menu_object(get_nav_menu_locations()['mega-menu'] ?? '');

        return (object) apply_filters(
            'Municipio/MegaMenuLabels',
            [
                'buttonLabel' => get_field('mega_menu_button_label', $menuObject),
                'buttonIcon' => get_field('mega_menu_button_icon', $menuObject),
                'iconAfterLabel' => get_field('mega_menu_icon_after_label', $menuObject),
            ],
        );
    }

    /**
     * Get language menu options
     *
     * @return object
     */
    public function getLanguageMenuOptions(): object
    {
        $options = wp_get_nav_menu_object(get_nav_menu_locations()['language-menu'] ?? '');

        $options = [
            'headline' => __('Choose language', 'municipio'),
            'moreLanguageLinkLabel' => __('More languages', 'municipio'),
            'disclaimer' => get_field('language_menu_disclaimer', $options),
            'moreLanguageLink' => get_field('language_menu_more_languages', $options),
            'displayCurrentLanguage' => get_field('display_current_language', $options) ?? false,
            'currentLanguage' => null,
        ];

        // IF displayCurrentLanguage is set to true, we will get the current language
        if ($options['displayCurrentLanguage'] === true) {
            $locale = \get_locale();
            $getCurrentLang = fn() => class_exists('Locale') ? (function_exists('mb_ucfirst') ? mb_ucfirst(\Locale::getDisplayLanguage($locale, $locale)) : ucfirst(\Locale::getDisplayLanguage($locale, $locale))) : $locale;
            $options['currentLanguage'] = $getCurrentLang();
        }

        return (object) $options;
    }

    /**
     * Get quicklinks menu options
     *
     * @return object
     */
    public function getQuicklinksOptions(): object
    {
        $options = wp_get_nav_menu_object(get_nav_menu_locations()['quicklinks-menu'] ?? '');

        $options = [
            'backgroundColor' => get_field('quicklinks_background_color', $options),
            'textColor' => get_field('quicklinks_text_color', $options),
        ];

        return (object) $options;
    }

    /**
     * Get current user role
     * @return mixed    String or false with role
     */
    public function getUserRole()
    {
        //Check login
        if (!is_user_logged_in()) {
            return false;
        }

        //Return user role
        if ($userRoles = wp_get_current_user()->roles) {
            if (is_array($userRoles) && !empty($userRoles)) {
                return array_pop($userRoles);
            }
        }

        return false;
    }

    /**
     * Get page template
     */
    public function getPageTemplate()
    {
        $type = get_page_template_slug();
        if ($type === '') {
            return false;
        }
        return $type;
    }

    /**
     * Create skip to main content link
     */
    protected function setSkipLinkValue()
    {
        if ($this->data['pageTemplate'] === 'one-page.blade.php') {
            return apply_filters('Municipio/Controller/SkipToMainContentLinkOnePage', '#main-content');
        }
        return apply_filters('Municipio/Controller/SkipToMainContentLinkDefaultValue', '#article');
    }

    /**
     * Check if page has side menu
     */
    protected function hasSideMenu()
    {
        if (!empty($this->data['secondaryMenu']['items']) && $this->data['pageTemplate'] !== 'one-page.blade.php') {
            return true;
        }
        return false;
    }

    /**
     * Check if page has main menu
     */
    protected function hasMainMenu()
    {
        return $this->hasPrimaryMenu() || $this->hasDrawerMenu();
    }

    /**
     * Check if the primary menu is rendered in the header.
     */
    protected function hasPrimaryMenu(): bool
    {
        if (empty($this->data['primaryMenu']['items'])) {
            return false;
        }

        return $this->getHeaderComponents()->has('primary');
    }

    /**
     * Check if the drawer menu is rendered in the header.
     */
    protected function hasDrawerMenu(): bool
    {
        return !empty($this->data['mobileMenu']['items'])
            && $this->getHeaderComponents()->has('drawer');
    }

    /**
     * Get the components placed in the rendered headers.
     */
    protected function getHeaderComponents(): HeaderComponents
    {
        return new HeaderComponents($this->data['headerData'] ?? []);
    }

    /**
     * Check if any posts in the given array has an image
     */
    protected function anyPostHasImage(array $posts)
    {
        foreach ($posts as $post) {
            if ($post instanceof PostObjectInterface && $post->getImage() !== null) {
                return true;
            }
        }
        return false;
    }

    /**
     * Retrieves the footer settings.
     *
     * All footer areas are always returned; the column count only decides the layout.
     *
     * @return array An array containing the number of footer columns and footer areas.
     */
    protected function getFooterSettings()
    {
        $footerAreas = new FooterAreas($this->wpService);

        return [$footerAreas->getColumnCount(), $footerAreas->getAreaIds()];
    }

    /**
     * Determine if search boxes should be displayed
     *
     * @param string $location
     * @return boolean
     */
    protected function showSearchForm($location = null)
    {
        $customizer = $this->data['customizer'] ?? null;
        $enabledLocations = $customizer->searchDisplay ?? null;

        // Return true if no customizer data exists
        if (is_null($customizer) || empty($enabledLocations)) {
            return false;
        }

        switch ($location) {
            case 'hero':
                return is_front_page() && in_array($location, $enabledLocations);

            case 'mobile-drawer':
                return in_array('mobile', $enabledLocations);

            case 'header':
                if (is_search()) {
                    return false;
                }
                return is_front_page() ? in_array('header', $enabledLocations) : in_array('header_sub', $enabledLocations);
            case 'mobile':
                if (is_search()) {
                    return false;
                }
                return is_front_page() ? in_array('header_mobile', $enabledLocations) : in_array('header_mobile_sub', $enabledLocations);

            case 'navigation':
                return !is_search() && in_array('mainmenu', $enabledLocations);

            case 'mega-menu':
                return in_array('mega_menu', $enabledLocations);

            case 'quicklinks':
                return in_array('quicklinks', $enabledLocations);

            default:
                return false;
        }
    }

    /**
     * Get getPostTypeDetails
     * @return string
     */
    protected function getPostTypeDetails(): object
    {
        return apply_filters('Municipio/postTypeDetails', (object) get_post_type_object(get_post_type()));
    }

    /**
     * Get the appropriate home URL, considering multisite and subdirectory setups.
     *
     * @return string
     */
    protected function getHomeUrl(): string
    {
        if (is_multisite() && !is_subdomain_install() && !is_main_site()) {
            $homeUrl = $this->siteSwitcher->runInSite(
                $this->wpService->getMainSiteId(),
                function () {
                    return $this->getHomeUrl();
                },
            );
        } else {
            $homeUrl = get_home_url();
        }

        // Ensure $homeUrl is always a string
        if (!is_string($homeUrl) || $homeUrl === null) {
            $homeUrl = '';
        }

        $filtered = apply_filters('Municipio/homeUrl', esc_url($homeUrl));
        return is_string($filtered) ? $filtered : '';
    }

    /**
     * Get home url path
     * @return string
     */
    public function getHomeUrlPath(): string
    {
        $homeUrl = $this->getHomeUrl();
        $parsedUrl = wp_parse_url($homeUrl);
        return $parsedUrl['path'] ?? '/';
    }

    /**
     * Get admin url
     * @return string
     */
    protected function getAdminUrl(): string
    {
        $adminUrl = get_admin_url();
        if (!is_string($adminUrl) || $adminUrl === null) {
            $adminUrl = '';
        }
        $filtered = apply_filters('Municipio/adminUrl', $adminUrl);
        return is_string($filtered) ? $filtered : '';
    }

    /**
     * Get post published
     * @return string
     */
    protected function getPagePublished(): string
    {
        $published = get_the_time('Y-m-d');
        if (!is_string($published) || $published === null) {
            $published = '';
        }
        $filtered = apply_filters('Municipio/postPublished', $published);
        return is_string($filtered) ? $filtered : '';
    }

    /**
     * Get post modified
     * @return string
     */
    protected function getPageModified(): string
    {
        $modified = get_the_modified_time('Y-m-d');
        if (!is_string($modified) || $modified === null) {
            $modified = '';
        }
        $filtered = apply_filters('Municipio/postModified', $modified);
        return is_string($filtered) ? $filtered : '';
    }

    /**
     * Get language attributes
     * @return string
     */
    protected function getBlogDescription(): string
    {
        return apply_filters('Municipio/blogDescription', get_bloginfo('description'));
    }

    /**
     * Get post title
     * @return string
     */
    protected function getPageTitle(): string
    {
        $title = wp_title('|', false, 'right');
        if (!is_string($title) || $title === null) {
            $title = '';
        }
        $filtered = apply_filters('Municipio/postTitle', $title);
        return is_string($filtered) ? $filtered : '';
    }

    /**
     * Get language attributes
     * @return string
     */
    protected function getLanguageAttrs(): string
    {
        $attrs = apply_filters_deprecated('Municipio/language_attributes', array(get_language_attributes()), '3.0', 'Municpio/languageAttributes');
        return is_string($attrs) ? $attrs : '';
    }

    /**
     * Creates a ajax url
     * @return string
     */
    protected function getAjaxUrl(): string
    {
        $url = apply_filters_deprecated('Municipio/ajax_url_in_head', array(admin_url('admin-ajax.php')), '3.0', 'Municpio/ajaxUrl');
        return is_string($url) ? $url : '';
    }

    /**
     * Get body class
     * @return string
     */
    protected function getBodyClass(): string
    {
        $bodyClass = get_body_class('no-js');
        if (!is_array($bodyClass)) {
            $bodyClass = [$bodyClass];
        }
        $result = apply_filters('Municipio/bodyClass', join(' ', $bodyClass));
        return is_string($result) ? $result : '';
    }

    /**
     * Get size of column
     *
     * @return integer
     */
    public function getColumnSize($location, $customizer)
    {
        if (!isset($customizer->columnSizeLeft) || !isset($customizer->columnSizeRight)) {
            return 3;
        }

        if ($location == 'left' && $customizer->columnSizeLeft == 'large') {
            return 4;
        }

        if ($location == 'right' && $customizer->columnSizeRight == 'large') {
            return 4;
        }

        return 3;
    }

    /**
     * Get emblem svg
     *
     * @return bool|string
     */
    public function getEmblem()
    {
        if (empty($logotypeEmblem = $this->data['customizer']?->logotypeEmblem)) {
            return false;
        }

        return $logotypeEmblem;
    }

    /**
     * Get the logotype url.
     *
     * @param string $variant
     * @return string Logotype file url, defaults to the theme logo if not found.
     */
    public function getLogotype($variant = 'standard', $fallback = false): string
    {
        $variantKey = 'logotype';

        if ($variant !== 'standard' && !is_null($variant)) {
            $variantKey = FormatObject::camelCaseString("{$variantKey}_{$variant}");
        }

        $logotypeUrl = isset($this->data['customizer']->$variantKey) ? $this->data['customizer']->{$variantKey} : '';

        if (empty($logotypeUrl) && $fallback) {
            return $this->getDefaultLogotype();
        }

        return $logotypeUrl;
    }

    /**
     * Returns the default logotype.
     *
     * @return string The URL of the default logotype image.
     */
    public function getDefaultLogotype(): string
    {
        return get_stylesheet_directory_uri() . '/assets/images/municipio.svg';
    }

    /**
     * Returns a multiline text as an array.
     *
     * @param string $text The multiline text to convert to an array.
     * @return array|null The array representation of the multiline text, or null if the text is empty.
     */
    /**
     * Convert multiline text to array, safely handling null input.
     *
     * @param string|null $text The multiline text to convert to an array.
     * @return array The array representation of the multiline text, or empty array if the text is empty/null.
     */
    public function getMultilineTextAsArray($text): array
    {
        if (!is_string($text) || empty(trim($text))) {
            return [];
        }
        return explode("\n", trim($text));
    }

    /**
     * Get the subfooter logotype
     *
     * @param string $variant
     * @return string|boolean
     */
    public function getSubfooterLogotype($variant = 'standard')
    {
        if (!$variant) {
            return false;
        }

        if ($variant === 'custom') {
            return $this->data['customizer']->footerSubfooterCustomLogotype;
        }

        return $this->getLogotype($variant) ?? false;
    }

    /**
     * Get the inline footer background image CSS custom property style.
     */
    public function getFooterBackgroundImageStyle(): string
    {
        $backgroundImage = $this->data['customizer']->footerBackgroundImage ?? '';

        if (!is_string($backgroundImage) || trim($backgroundImage) === '') {
            return '';
        }

        return "--c-footer--background-image: url('" . esc_url($backgroundImage) . "');";
    }

    /**
     * Get the escaped pre footer image url, or an empty string when no image is set.
     */
    public function getPreFooterImageUrl(): string
    {
        $preFooterImage = $this->data['customizer']->footerPreFooterImage ?? '';

        if (!is_string($preFooterImage) || trim($preFooterImage) === '') {
            return '';
        }

        return esc_url($preFooterImage);
    }

    /**
     * Get the inline pre footer image style (custom mobile height), or an empty string.
     */
    public function getPreFooterImageStyle(): string
    {
        if (!$this->isPreFooterImageTallerOnMobile()) {
            return '';
        }

        return '--municipio-pre-footer-image-mobile-height: ' . $this->getPreFooterImageMobileHeight() . 'px;';
    }

    /**
     * Get the pre footer image class list.
     *
     * @return string[]
     */
    public function getPreFooterImageClassList(): array
    {
        $classList = ['site-pre-footer-image'];

        if ($this->isPreFooterImageTallerOnMobile()) {
            $classList[] = 'site-pre-footer-image--taller-on-mobile';
        }

        return $classList;
    }

    /**
     * Whether the pre footer image should use the custom mobile height.
     */
    private function isPreFooterImageTallerOnMobile(): bool
    {
        return (bool) ($this->data['customizer']->footerPreFooterImageTallerOnMobile ?? false);
    }

    /**
     * Get the pre footer image height on mobile in pixels, clamped to the allowed range.
     */
    private function getPreFooterImageMobileHeight(): int
    {
        $height = $this->data['customizer']->footerPreFooterImageMobileHeight ?? 160;

        if (!is_numeric($height)) {
            return 160;
        }

        return (int) max(100, min(400, (float) $height));
    }

    /**
     * Whether the "You are here" badge should be shown in the drawer menu.
     */
    private function isDrawerCurrentBadgeEnabled(): bool
    {
        return (bool) ($this->data['customizer']->drawerCurrentBadge ?? false);
    }

    /**
     * Get the inline style holding the drawer badge label, or an empty string when disabled.
     */
    public function getDrawerCurrentBadgeStyle(): string
    {
        if (!$this->isDrawerCurrentBadgeEnabled()) {
            return '';
        }

        $label = $this->data['lang']->youAreHere ?? __('You are here', 'municipio');
        $style = "--drawer-current-badge-label: '" . addcslashes((string) $label, "'\\") . "';";

        $background = $this->sanitizeCssColor($this->data['customizer']->drawerCurrentBadgeColor ?? '');
        if ($background !== '') {
            $style .= ' --drawer-current-badge-background: ' . $background . ';';
        }

        $color = $this->sanitizeCssColor($this->data['customizer']->drawerCurrentBadgeTextColor ?? '');
        if ($background !== '' && $color !== '') {
            $style .= ' --drawer-current-badge-color: ' . $color . ';';
        }

        return $style;
    }

    /**
     * Return the value if it is a hex, rgb(a) or CSS variable color, otherwise an empty string.
     */
    private function sanitizeCssColor(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        $pattern = '/^(#[0-9a-fA-F]{3,8}|rgba?\(\s*[0-9.,%\s]+\)|var\(--[a-zA-Z0-9-]+\))$/';

        return preg_match($pattern, $value) === 1 ? $value : '';
    }

    /**
     * Get all public post type rss feeds
     *
     * @param array $feedTypes
     *
     * @return array
     */
    public function getAllPublicPostTypeRssFeeds(array $feedTypes = ['rss2']): array
    {
        $feeds = [];

        $postTypes = get_post_types(
            [
                'public' => true,
            ],
            'objects',
        );

        if (empty($postTypes) || !is_array($postTypes)) {
            return $feeds;
        }

        foreach ($postTypes as $postType) {
            if (empty($postType->has_archive)) {
                continue;
            }

            if ($postType->rewrite === false) {
                continue;
            }

            if (isset($postType->feeds) && $postType->feeds === false) {
                continue;
            }

            foreach ($feedTypes as $feedType) {
                $feedUrl = get_post_type_archive_feed_link(
                    $postType->name,
                    $feedType,
                );

                if ($feedUrl) {
                    $feeds[$postType->name][$feedType] = (object) [
                        'url' => $feedUrl,
                        'name' => __('Feed') . ': ' . $postType->labels->name,
                    ];
                }
            }
        }

        return $feeds;
    }

    /**
     * Determine if a specific menu should use page tree fallback.
     *
     * @param string $menuName
     *
     * @return boolean
     */
    private function isMenuPagetreeFallbackEnabled(string $menuName): bool
    {
        return in_array($menuName, $this->getConfiguredMenuPagetreeFallbackMenus(), true);
    }

    /**
     * Get configured menu page tree fallback menu names.
     *
     * @return array<int, string>
     */
    private function getConfiguredMenuPagetreeFallbackMenus(): array
    {
        $configuredMenus = $this->data['customizer']->menuPagetreeFallbackMenus ?? [];

        if (is_string($configuredMenus)) {
            $decodedValue = json_decode($configuredMenus, true);
            $configuredMenus = is_array($decodedValue) ? $decodedValue : [];
        }

        if (!is_array($configuredMenus)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static function (mixed $menu): string {
                return is_string($menu) ? trim($menu) : '';
            }, $configuredMenus),
            static function (string $menu): bool {
                return $menu !== '';
            },
        ));
    }

    /**
     * Runs after construct
     * @return void
     */
    public function init()
    {
        if ($this->wpService->isSingular()) {
            \Municipio\Theme\AssetRequirements::requireAsset('comments');
        }

        do_action('Municipio/Controller/Init');
    }

    /**
     * Returns the data
     * @return array Data
     */
    public function getData()
    {
        //Create filters for all data vars
        if (isset($this->data) && !empty($this->data) && is_array($this->data)) {
            foreach ($this->data as $key => $value) {
                $this->data[$key] = apply_filters('Municipio/' . $key, $value);
            }
        }

        //Old depricated filter
        $this->data = apply_filters_deprecated('HbgBlade/data', array($this->data), '2.0', 'Municipio/viewData');

        //General filter
        return $this->data;
    }

    /**
     * Creates a local copy of the global instance
     * The target var should be defined in class header as private or public
     * @param string $global The name of global varable that should be made local
     * @param string $local Handle the global with the name of this string locally
     * @return void
     */
    public function globalToLocal($global, $local = null)
    {
        global $$global;

        if (is_null($$global)) {
            return false;
        }

        if (is_null($local)) {
            $this->$global = $$global;
        } else {
            $this->$local = $$global;
        }

        return true;
    }

    /**
     * Title for the app bar on pages that are not part of the app tab bar.
     *
     * @return string
     */
    private function getAppBarFallbackTitle(): string
    {
        if (is_singular()) {
            return html_entity_decode(get_the_title(get_queried_object_id()), ENT_QUOTES);
        }

        if (is_archive()) {
            return html_entity_decode(wp_strip_all_tags(get_the_archive_title()), ENT_QUOTES);
        }

        return get_bloginfo('name');
    }
}
