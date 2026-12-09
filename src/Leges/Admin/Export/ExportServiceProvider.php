<?php

namespace OWC\PDC\Leges\Admin\Export;

use OWC\PDC\Base\Foundation\ServiceProvider;
use OWC\PDC\Leges\Shortcode\ShortcodeServiceProvider;
use WP_Post;

class ExportServiceProvider extends ServiceProvider
{
    protected const ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false" style="margin-left: 4px; vertical-align: text-bottom;"><path d="M160 576C142.3 576 128 561.7 128 544C128 526.3 142.3 512 160 512L480 512C497.7 512 512 526.3 512 544C512 561.7 497.7 576 480 576L160 576zM342.6 438.6C330.1 451.1 309.8 451.1 297.3 438.6L169.3 310.6C156.8 298.1 156.8 277.8 169.3 265.3C181.8 252.8 202.1 252.8 214.6 265.3L288 338.7L288 96C288 78.3 302.3 64 320 64C337.7 64 352 78.3 352 96L352 338.7L425.4 265.3C437.9 252.8 458.2 252.8 470.7 265.3C483.2 277.8 483.2 298.1 470.7 310.6L342.7 438.6z"/></svg>';

    protected string $prefix = '_pdc-lege';
    protected string $postType = 'pdc-leges';
    protected string $action = 'pdc_leges_export';

    public function register(): void
    {
        $this->plugin->loader->addAction('manage_posts_extra_tablenav', $this, 'renderButton', 10, 1);
        $this->plugin->loader->addAction("admin_post_{$this->action}", $this, 'download', 10, 0);
    }

    public function renderButton(string $which): void
    {
        $screen = get_current_screen();

        if ('top' !== $which || ! $screen || $this->postType !== $screen->post_type || ! current_user_can('edit_posts')) {
            return;
        }

        printf(
            '<div class="alignleft actions"><a class="button" style="margin-top: 1px;" href="%s">%s%s</a></div>',
            esc_url(wp_nonce_url(admin_url("admin-post.php?action={$this->action}"), $this->action)),
            esc_html__('Download leges', 'pdc-leges'),
            self::ICON
        );
    }

    public function download(): void
    {
        check_admin_referer($this->action);

        if (! current_user_can('edit_posts')) {
            wp_die(esc_html__('Sorry, you are not allowed to export the content of this site.'), 403);
        }

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header(sprintf('Content-Disposition: attachment; filename="leges-%s.csv"', wp_date('Y-m-d')));

        $output = fopen('php://output', 'w');

        fwrite($output, "\xEF\xBB\xBF");

        foreach ($this->rows() as $row) {
            fputcsv($output, $row, ';', '"', '');
        }

        fclose($output);
        exit;
    }

    protected function rows(): array
    {
        $posts = get_posts([
            'post_type' => $this->postType,
            'post_status' => ['publish', 'future', 'draft', 'pending', 'private'],
            'perm' => 'readable',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        return array_merge([$this->headings()], array_map([$this, 'row'], $posts));
    }

    protected function headings(): array
    {
        return [
            __('Title', 'pdc-leges'),
            __('Price', 'pdc-leges'),
            __('New price', 'pdc-leges'),
            __('Percentage', 'pdc-leges'),
            __('New percentage', 'pdc-leges'),
            __('Date new lege active', 'pdc-leges'),
            __('Lege shortcode', 'pdc-leges'),
        ];
    }

    protected function row(WP_Post $post): array
    {
        return [
            $this->escapeFormula(html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8')),
            $this->price($post->ID, 'price'),
            $this->price($post->ID, 'new-price'),
            $this->percentage($post->ID, 'percentage'),
            $this->percentage($post->ID, 'new-percentage'),
            $this->escapeFormula((string) get_post_meta($post->ID, "{$this->prefix}-active-date", true)),
            strip_tags(ShortcodeServiceProvider::generateShortcode($post->ID)),
        ];
    }

    protected function escapeFormula(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    protected function price(int $postId, string $key): string
    {
        $price = (string) get_post_meta($postId, "{$this->prefix}-{$key}", true);

        return '' === $price ? '' : number_format_i18n((float) $price, 2);
    }

    protected function percentage(int $postId, string $key): string
    {
        return $this->escapeFormula(str_replace('.', ',', (string) get_post_meta($postId, "{$this->prefix}-{$key}", true)));
    }
}
