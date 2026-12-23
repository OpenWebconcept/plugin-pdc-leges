<?php

namespace OWC\PDC\Leges\PostType;

use OWC\PDC\Leges\Shortcode\ShortcodeServiceProvider;
use WP_Post;
use WP_Query;

/**
 * Finds the leges that PDC items use, through the leges shortcode in their content and meta.
 *
 * @since 2.5.0
 */
class LegesUsageFinder
{
    protected string $itemPostType = 'pdc-item';
    protected string $ownerTaxonomy = 'pdc-owner';

    /**
     * IDs of the leges used by the PDC items of the given owner.
     */
    public function findLegeIdsForOwner(int $termId): array
    {
        return $this->findLegeIdsInItems([
            [
                'taxonomy' => $this->ownerTaxonomy,
                'field' => 'term_id',
                'terms' => [$termId],
                'include_children' => false,
            ],
        ]);
    }

    /**
     * IDs of the leges used by PDC items that have at least one owner.
     */
    public function findLegeIdsForAnyOwner(): array
    {
        return $this->findLegeIdsInItems([
            [
                'taxonomy' => $this->ownerTaxonomy,
                'operator' => 'EXISTS',
            ],
        ]);
    }

    protected function findLegeIdsInItems(array $taxQuery): array
    {
        $query = new WP_Query([
            'post_type' => $this->itemPostType,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'tax_query' => $taxQuery,
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'update_post_term_cache' => false,
            'ep_integrate' => false,
        ]);

        return $this->collectLegeIds($query->posts);
    }

    /**
     * IDs of the leges in the content and in all meta values of the given PDC items.
     *
     * @param WP_Post[] $posts
     */
    public function collectLegeIds(array $posts): array
    {
        $ids = [];

        foreach ($posts as $post) {
            $texts = [(string) $post->post_content];

            foreach ((array) get_post_meta($post->ID) as $values) {
                foreach ((array) $values as $value) {
                    $texts[] = is_string($value) ? $value : maybe_serialize($value);
                }
            }

            foreach ($texts as $text) {
                foreach ($this->extractLegeIds($text) as $id) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_values($ids);
    }

    /**
     * IDs of the leges in the shortcodes of a text, such as [pdc::leges id="12"] or [pdc::leges id="12, 34"].
     *
     * Also matches escaped quotes, as meta values stored as JSON contain id=\"12\".
     */
    public function extractLegeIds(string $text): array
    {
        $tag = ShortcodeServiceProvider::getShortcodeTag();

        if (false === strpos($text, "[{$tag}")) {
            return [];
        }

        if (! preg_match_all('/\[' . preg_quote($tag, '/') . '(?=[\s\]])([^\]]*)\]/', $text, $shortcodes)) {
            return [];
        }

        $ids = [];

        foreach ($shortcodes[1] as $attributes) {
            if (! preg_match('/\bid\s*=\s*\\\\?["\']?([\d,\s]+)/', $attributes, $match)) {
                continue;
            }

            foreach (explode(',', $match[1]) as $id) {
                $id = (int) trim($id);

                if (0 < $id) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_values($ids);
    }
}
