# Content import

Use the import library to synchronize a registered WordPress content type with an
external source. A host chooses its source and publication policy, supplies a
destination mapping, and registers a run callback on its own cron hook. Core
owns source identity, synchronization, and run counters.

## Public interface

- SourceAdapter::source_namespace() returns a permanent namespace for the source
  instance, independent of item IDs. Items from different namespaces are unrelated.
- SourceAdapter::is_local() identifies the existing WordPress editor.
  LocalSourceAdapter never copies or rewrites locally authored records.
- SourceAdapter::items() supplies SourceItem objects or a WP_Error. Each item
  contains its exact permanent ID and source-specific data. A source failure
  occurs before record writes. Entries without IDs and repeated IDs in the same
  response are skipped.
- RssSourceAdapter reads public RSS 2.0 through WordPress's existing safe HTTP
  client. It supplies title, description, content, published_at, link,
  enclosures and extensions indexed by namespace URI and local element name.
  The namespace is scoped to the configured feed URL. Redirects do not change it.
- ImportDestination accepts an owner key, registered post type, initial status
  (publish or draft), a mapping callback, and optional trusted initial post
  metadata supplied by the host. The callback returns a post array and a fields
  array keyed by registered Core field IDs. The post array accepts post_title,
  post_content, post_excerpt, and a WordPress-format UTC post_date_gmt.
- ImportEngine::schedule() maintains the host's hourly hook through WpCronTask.
  ImportEngine::run() takes one source and destination and returns counters or
  a WP_Error. The host provides an ActivityLogConfig to store results.

The importer identifies a post by the destination key, source namespace and
permanent item ID. An opaque WordPress GUID binds those values to the post
during insertion. Source changes replace values previously written by the
importer until an editor changes them. An editorial edit, including clearing a
previously imported value, remains protected on later runs. Existing and
trashed records are retained when a source item disappears or the host switches
its source. The host owns capability checks and source configuration.
