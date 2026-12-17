# Upgrading to Municipio 8

Municipio 8 removes the legacy post properties (`$post->postTitle`, `$post->permalink`, `$post->images[...]` and so on). Read post data through the `PostObjectInterface` methods instead.

These properties were deprecated in 7.x. With `WP_DEBUG` on, legacy property reads could log `Reading the legacy property "…" on a post object is deprecated.` An empty deprecation log does not guarantee compatibility: `isset()` checks, runtime assignments and JSON serialization did not emit that notice. Audit those uses as well as the removed methods and filters below; post objects no longer serialize to the legacy property shape.

## Properties → methods

Post objects no longer have `__get`/`__isset`, so `$post->anything` on a `PostObjectInterface` no longer resolves.

| Legacy property | Replacement |
|---|---|
| `id` | `getId()` |
| `postTitle`, `postTitleFiltered` | `getTitle()` |
| `postContent`, `postContentFiltered` | `getContent()` |
| `excerpt`, `postExcerpt` | `getExcerpt()` |
| `permalink` | `getPermalink()` |
| `postType` | `getPostType()` |
| `commentCount` | `getCommentCount()` |
| `postDate` | `getPublishedTime()` |
| `postDateGmt` | `getPublishedTime(true)` |
| `postModified` | `getModifiedTime()` |
| `postModifiedGmt` | `getModifiedTime(true)` |
| `terms` | `getTerms()` |
| `termIcon` | `getIcon()` |
| `images`, `imageContract`, `thumbnail`, `featuredImage` | `getImage()` |
| `schemaObject` | `getSchema()` |

Presentation data that used to be precomputed on the post is now available from helpers that take a `PostObjectInterface`:

| Legacy property | Replacement |
|---|---|
| `excerptShort`, `excerptShorter` | `Municipio\PostsList\ViewCallableProviders\GetExcerpt` (pass a word count) |
| `readingTime` | `Municipio\Helper\ReadingTime::getReadingTimeFromPostObject()` |
| `termsUnlinked`, linked term lists | `Municipio\PostsList\ViewCallableProviders\GetTagsComponentArguments`, `GetTermsAsString` |
| `callToActionItems` | `Municipio\PostObject\CallToActionItems\CallToActionItemsResolver` |
| `postLanguage` | `Municipio\PostObject\Language\PostLanguageResolver` |

## Removed classes and methods

| Removed | Use instead |
|---|---|
| `Municipio\PostObject\Decorators\BackwardsCompatiblePostObject` | — (the factory no longer wraps posts in it) |
| `Municipio\PostObject\BackwardsCompatibility\LegacyPropertyAccessReporter` and its interface | — |
| `Municipio\Helper\Post::preparePostObject()`, `preparePostObjectSingular()`, `preparePostObjectArchive()` | `Municipio\Helper\Post::convertWpPostToPostObject()` |
| `Municipio\Helper\Post::complementObject()` | `Municipio\Helper\Post::convertWpPostToPostObject()` |
| `Municipio\Helper\Post::getFilteredContent()` | `PostObjectInterface::getContent()` |
| `Municipio\Helper\WP::getPosts()`, `mapPosts()` | `get_posts()` + `Municipio\Helper\Post::convertWpPostToPostObject()` |
| `__get()`/`__isset()` on `PostObjectInterface`, `PostObject`, `NullPostObject` and `AbstractPostObjectDecorator` | the interface methods above |

Decorators that extend `AbstractPostObjectDecorator` and call `parent::__get()` must drop that call.

## Removed filters

| Removed filter | Use instead |
|---|---|
| `Municipio/PostObject/__get` | the filter for the matching method, e.g. `Municipio/PostObject/getTitle` |
| `Municipio/PostObject/LegacyAccess/notice` | — |
| `Municipio/Helper/Post/postObject` | `Municipio/DecoratePostObject` |
| `Municipio/Helper/Post/complementPostObject` | `Municipio/DecoratePostObject` |
| `Municipio/Helper/Post/getPostTerms` | `Municipio/PostObject/getTerms` |
| `Municipio/Helper/Post/ExcerptLenght`, `ExcerptLenghtShort`, `ExcerptLenghtShorter`, `MoreTag` | `Municipio/PostObject/getExcerpt` |
| `Municipio/Helper/WP/mapPost`, `Municipio/Helper/WP/{postType}/mapPost` | `Municipio/DecoratePostObject` or the `Municipio/PostObject/*` method filters |

`Municipio/Helper/Post/CallToActionItems` is **kept**; `CallToActionItemsResolver` still applies it.

## Adding your own data to posts

Instead of adding properties to the post, wrap it in a decorator through `Municipio/DecoratePostObject`:

```php
use Municipio\PostObject\Decorators\AbstractPostObjectDecorator;
use Municipio\PostObject\PostObjectInterface;

add_filter('Municipio/DecoratePostObject', function (PostObjectInterface $post): PostObjectInterface {
    return new class ($post) extends AbstractPostObjectDecorator {
        public function getTitle(): string
        {
            return strtoupper($this->postObject->getTitle());
        }
    };
});
```

Per-post view state (CSS classes, highlight flags and so on) belongs in the view data keyed by `getId()`, not on the post object.
