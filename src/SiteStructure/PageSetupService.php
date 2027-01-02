<?php

namespace Hexa\PluginCore\SiteStructure;

/** Finds, makes and places the pages of a PageStructureManager. */
final class PageSetupService {
    /**
     * @param array<string,mixed>         $config
     * @param \Closure(string,int):void   $save_assignment Stores which page belongs to a key.
     * @param \Closure(string):void       $log             Writes one line to the host's log.
     */
    public function __construct( private PageStructureManager $manager, private array $config, private \Closure $save_assignment, private \Closure $log ) {}

    /**
     * Moves a page under its parent (0 = top level) and keeps its old address
     * redirecting. Returns whether the page moved.
     */
    public static function place_under_parent( int $page_id, int $parent_id ): bool {
        if ( $page_id <= 0 || $page_id === $parent_id || ! function_exists( 'get_post' ) ) {
            return false;
        }
        $page = get_post( $page_id );
        if ( ! $page instanceof \WP_Post || (int) $page->post_parent === $parent_id ) {
            return false;
        }
        $old_path = PageRedirects::path( $page_id );
        $result   = wp_update_post( [ 'ID' => $page_id, 'post_parent' => max( 0, $parent_id ) ], true );
        if ( is_wp_error( $result ) ) {
            return false;
        }
        if ( function_exists( 'clean_post_cache' ) ) {
            clean_post_cache( $page_id );
        }
        PageRedirects::remember( $page_id, $old_path );

        return true;
    }

    /** A page at the slug at any level, published first (0 when none). */
    public function find_page_by_slug( string $slug, array $only_statuses = [] ): int {
        if ( '' === $slug || ! function_exists( 'get_posts' ) ) {
            return 0;
        }
        foreach ( $only_statuses ? [ $only_statuses ] : [ [ 'publish' ], [ 'draft', 'private', 'pending' ] ] as $statuses ) {
            $ids = get_posts( [ 'name' => $slug, 'post_type' => 'page', 'post_status' => $statuses, 'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ] );
            if ( ! empty( $ids ) ) {
                return (int) $ids[0];
            }
        }

        return 0;
    }

    /** A page whose slug matches a pattern with * wildcards ("*mission-statement"), published first (0 when none). */
    public function find_page_by_pattern( string $pattern, array $only_statuses = [] ): int {
        global $wpdb;
        if ( '' === $pattern || ! isset( $wpdb ) ) {
            return 0;
        }
        $statuses = array_values( array_intersect( $only_statuses ?: [ 'publish', 'draft', 'private', 'pending' ], [ 'publish', 'draft', 'private', 'pending' ] ) );
        $like     = str_replace( "\0", '%', $wpdb->esc_like( str_replace( '*', "\0", $pattern ) ) );
        $in       = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
        $sql      = $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_name LIKE %s AND post_status IN ($in) ORDER BY post_status = 'publish' DESC, ID ASC LIMIT 1", array_merge( [ $like ], $statuses ) ); // phpcs:ignore WordPress.DB.PreparedSQL

        return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }

    /**
     * Facts a page needs that are empty: the page definition's
     * `required_facts` (list of alternatives, any one is enough, keyed by
     * label) read through the `facts_getter` config callable.
     *
     * @return string[] labels of the missing facts
     */
    public function missing_facts( string $page_key ): array {
        $def    = $this->manager->flat_pages()[ $page_key ] ?? [];
        $groups = is_array( $def['required_facts'] ?? null ) ? $def['required_facts'] : [];
        $getter = $this->config['facts_getter'] ?? null;
        if ( empty( $groups ) || ! is_callable( $getter ) ) {
            return [];
        }
        $missing = [];
        foreach ( $groups as $label => $alternatives ) {
            $found = false;
            foreach ( (array) $alternatives as $fact ) {
                $value = call_user_func( $getter, (string) $fact );
                if ( null !== $value && '' !== $value && [] !== $value && false !== $value ) {
                    $found = true;
                    break;
                }
            }
            if ( ! $found ) {
                $missing[] = is_string( $label ) ? $label : implode( ' or ', (array) $alternatives );
            }
        }

        return $missing;
    }

    /**
     * Makes one page exist and sit under its parent: the assigned page, else
     * a page already at its slug or one of its `slugs` alternatives (`*` is a
     * wildcard) at any level (linked, content untouched),
     * else a new page from its template. Then it is moved under its parent
     * (`parent` page key, from any plugin), with the old address redirecting.
     *
     * @return array{page_key:string,page_id:int,created:bool,moved:bool,parent_id:int}|\WP_Error
     */
    public function ensure_page( string $page_key ): array|\WP_Error {
        $def = $this->manager->flat_pages()[ $page_key ] ?? null;
        if ( null === $def ) {
            return new \WP_Error( 'unknown_page_key', 'Unknown page key.' );
        }
        $parent_key = (string) ( $def['parent'] ?? '' );
        $parent_id  = '' !== $parent_key ? $this->manager->resolve_page_id( $parent_key ) : 0;
        $created    = false;
        $page_id    = $this->manager->resolve_page_id( $page_key );
        if ( $page_id <= 0 ) {
            // A published page at any of its addresses wins over a draft at the main one.
            $slugs = array_merge( [ (string) ( $def['slug'] ?? $page_key ) ], array_map( 'strval', (array) ( $def['slugs'] ?? [] ) ) );
            foreach ( [ [ 'publish' ], [ 'draft', 'private', 'pending' ] ] as $statuses ) {
                foreach ( $slugs as $slug ) {
                    $page_id = false !== strpos( $slug, '*' ) ? $this->find_page_by_pattern( $slug, $statuses ) : $this->find_page_by_slug( $slug, $statuses );
                    if ( $page_id > 0 ) {
                        break 2;
                    }
                }
            }
            if ( $page_id > 0 ) {
                ( $this->save_assignment )( $page_key, $page_id );
            }
        }
        if ( $page_id <= 0 ) {
            $result = $this->manager->create_page( $page_key );
            if ( is_wp_error( $result ) ) {
                return $result;
            }
            $page_id = (int) ( $result['page_id'] ?? 0 );
            $created = true;
        }
        $moved = '' !== $parent_key && $parent_id > 0 ? self::place_under_parent( $page_id, $parent_id ) : false;
        if ( $moved ) {
            ( $this->log )( 'Page moved under parent: ' . $page_key . ' (ID: ' . $page_id . ') -> ' . $parent_key . ' (ID: ' . $parent_id . ')' );
        }

        return [ 'page_key' => $page_key, 'page_id' => $page_id, 'created' => $created, 'moved' => $moved, 'parent_id' => $parent_id ];
    }

    /**
     * The one setup call: every page in the blueprint (or the listed keys),
     * parents before children.
     *
     * @param string[] $keys
     * @return array<string,array<string,mixed>|\WP_Error>
     */
    public function ensure_pages( array $keys = [] ): array {
        $flat    = $this->manager->flat_pages();
        $keys    = empty( $keys ) ? array_keys( $flat ) : array_values( array_intersect( array_map( 'strval', $keys ), array_keys( $flat ) ) );
        $keys    = array_values( array_filter( $keys, fn( string $key ): bool => $this->manager->is_enabled( $key ) ) );
        $depth   = static function ( string $key ) use ( $flat, &$depth ): int {
            $parent = (string) ( $flat[ $key ]['parent'] ?? '' );
            return '' !== $parent && isset( $flat[ $parent ] ) && $parent !== $key ? 1 + $depth( $parent ) : 0;
        };
        usort( $keys, static fn( string $a, string $b ): int => $depth( $a ) <=> $depth( $b ) );
        $results = [];
        foreach ( $keys as $key ) {
            $results[ $key ] = $this->ensure_page( $key );
        }

        return $results;
    }
}
