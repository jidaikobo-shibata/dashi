<?php

namespace Dashi\Core;

if (!defined('ABSPATH')) exit;

class ProtectedPages
{
    public const SEARCH = 'dashi_hide_protected_pages_from_search';
    public const ROBOTS = 'dashi_noindex_protected_pages';
    public const OPTIONS = [self::SEARCH, self::ROBOTS];

    public static function searchWhere($where, $query)
    {
        if (!$query->is_search() || self::isEditorSearch() || !get_option(self::SEARCH, true)) {
            return $where;
        }

        global $wpdb;
        $ids = self::protectedIds();
        if ($ids === null) return $where . ' AND 1 = 0';
        if (!$ids) return $where;

        // ID はデータベースから取得した整数のみ。
        $where .= " AND {$wpdb->posts}.ID NOT IN (" . implode(',', $ids) . ')';
        $types = (array) $query->get('post_type');
        if (!array_filter($types) || array_intersect($types, ['any', 'crawlsearch'])) {
            $where .= self::crawlSourceCondition($ids);
        }
        return $where;
    }

    private static function isEditorSearch()
    {
        if (!is_admin()) return false;
        if (!wp_doing_ajax()) return true;

        // 公開画面からの検索はログイン中も対象。編集用の判定には実行中のフックを使う。
        return (doing_action('wp_ajax_wp-link-ajax') && current_user_can('edit_posts'))
            || (doing_action('wp_ajax_query-attachments') && current_user_can('upload_files'))
            || (doing_action('wp_ajax_menu-quick-search') && current_user_can('edit_theme_options'))
            || (doing_action('wp_ajax_find_posts') && current_user_can('edit_posts'));
    }

    public static function crawlSourceId($url)
    {
        // 投稿一覧用の固定ページは WordPress の URL 解決で個別投稿として扱われない。
        $postsPage = (int) get_option('page_for_posts');
        if ($postsPage && get_option('show_on_front') === 'page') {
            $permalink = get_permalink($postsPage);
            if ($permalink && untrailingslashit($url) === untrailingslashit($permalink)) return $postsPage;
        }
        return (int) url_to_postid($url);
    }

    private static function crawlSourceCondition(array $protectedIds)
    {
        global $wpdb;
        $ordinaryPosts = "{$wpdb->posts}.post_type <> 'crawlsearch'";
        // URL解決中に検索クエリが発生しても、巡回索引自身は参照しない。
        static $resolving = false;
        if ($resolving) return " AND ($ordinaryPosts)";
        $resolving = true;
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- 公開中の索引と取得元URLの最新の組を一度に照合する。
            $sources = $wpdb->get_results(
                "SELECT p.ID, m.meta_value AS url FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
                 WHERE p.post_type = 'crawlsearch' AND p.post_status = 'publish'
                 AND m.meta_key = 'dashi_redirect_to'"
            );
            if ($wpdb->last_error || !is_array($sources)) return " AND ($ordinaryPosts)";
            $allowed = [];
            $protected = array_fill_keys($protectedIds, true);
            foreach ($sources as $source) {
                // 固定フロントページや通常の投稿URLはWordPressの現在の設定で解決する。
                // アーカイブ等、元記事のないURLは既存の巡回索引の公開条件に委ねる。
                if (!isset($protected[self::crawlSourceId($source->url)])) $allowed[] = (int) $source->ID;
            }
            if ($allowed) $ordinaryPosts .= " OR {$wpdb->posts}.ID IN (" . implode(',', $allowed) . ')';
            return " AND ($ordinaryPosts)";
        } finally {
            $resolving = false;
        }
    }

    private static function protectedIds()
    {
        global $wpdb;
        $version = wp_cache_get_last_changed('posts');
        $cached = wp_cache_get('protected_content_ids', 'dashi');
        if (is_array($cached) && $cached['version'] === $version) return $cached['ids'];

        // 根になり得る投稿と親子関係だけを読む。本文やパスワードは取得しない。
        $rows = $wpdb->get_results(
            "SELECT ID, post_parent, (LENGTH(post_password) > 0) AS has_password
             FROM {$wpdb->posts} WHERE LENGTH(post_password) > 0 OR post_parent <> 0",
            OBJECT_K
        );
        if ($wpdb->last_error || !is_array($rows)) return null;

        $known = [];
        $ids = [];
        $lookup = static function ($id) use (&$rows) {
            return $rows[$id] ?? null;
        };
        foreach ($rows as $row) {
            if (self::hasProtectedAncestorOrSelf($row->ID, $lookup, $known)) $ids[] = (int) $row->ID;
        }
        wp_cache_set('protected_content_ids', ['version' => $version, 'ids' => $ids], 'dashi');
        return $ids;
    }

    /** 親をたどった結果を共有し、循環するデータでも探索を終了する。 */
    private static function hasProtectedAncestorOrSelf($id, callable $lookup, array &$known)
    {
        $path = [];
        $protected = false;
        while ($id && !isset($path[$id])) {
            if (isset($known[$id])) {
                $protected = $known[$id];
                break;
            }
            $path[$id] = true;
            $row = $lookup($id);
            if (!$row) break;
            if ($row->has_password) {
                $protected = true;
                break;
            }
            $id = $row->post_parent;
        }
        foreach ($path as $visited => $_) $known[$visited] = $protected;
        return $protected;
    }

    public static function robots($robots)
    {
        if (!get_option(self::ROBOTS, true) || (!is_singular() && !is_home())) return $robots;

        $post = get_queried_object();
        if (!$post instanceof \WP_Post) return $robots;

        $known = [];
        $protected = self::hasProtectedAncestorOrSelf($post->ID, static function ($id) {
            $post = get_post($id);
            if (!$post) return null;
            return (object) ['has_password' => $post->post_password !== '', 'post_parent' => $post->post_parent];
        }, $known);
        if ($protected) {
            unset($robots['index'], $robots['follow']);
            $robots['noindex'] = true;
            $robots['nofollow'] = true;
        }
        return $robots;
    }
}
