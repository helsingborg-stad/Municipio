## Import Feature in Municipio Theme

The import feature (the `ExternalContent` namespace) in the Municipio theme imports posts of a WordPress post type from a source. It can be configured to fetch content from various types of sources. A source must be able to respond or contain an array of schema.org objects that will be transformed into WordPress posts.

### Prerequisites
- This feature requires the `SchemaData` feature to be enabled in the theme.
- To be able to set up source type for a post type, you need to connect the post type with a schema type. This can be done by using the `SchemaData` feature.
- Sources are set up on the `Import` tab of the post type's `Settings` page, in the post type's own admin menu. The tab is shown once the post type has a schema type.

### Available Source types
- **Local json file** containing schema.org objects.
- **Typesense API** responding with schema.org objects.

### Features
- **Import posts**: Fetch schema.org objects from a source and sync them with the posts of a post type.
- **Sync all on demand**: Sync all schema objects from the source to the post type on demand from the post table view.
- **Sync single object**: Sync a single schema object from the source to the post type on demand from the post table view.
- **Sync with WP-Cron**: Schedule syncs with WP-Cron to keep the content up to date.
- **Sync with WP-CLI**: List configured sources and trigger syncs from the command line.

### WP-CLI Commands
- `wp municipio import list`: List post types that are imported from a source.
- `wp municipio import sync <post_type>`: Import the posts of a post type from its source.
- `wp municipio import sync <post_type> --force`: Re-sync every object from the source, even ones whose source data checksum is unchanged since the last sync.

The commands can also be run by their former name, `wp municipio external-content`.