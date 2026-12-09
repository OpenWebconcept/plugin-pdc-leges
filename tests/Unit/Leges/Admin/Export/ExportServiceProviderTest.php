<?php

namespace OWC\PDC\Leges\Tests\Admin\Export;

use Mockery as m;
use OWC\PDC\Base\Foundation\Config;
use OWC\PDC\Base\Foundation\Loader;
use OWC\PDC\Base\Foundation\Plugin;
use OWC\PDC\Leges\Admin\Export\ExportServiceProvider;
use OWC\PDC\Leges\Tests\Unit\TestCase;
use WP_Mock;
use WP_Post;

class ExportServiceProviderTest extends TestCase
{
    protected $service;
    protected $plugin;

    public function setUp(): void
    {
        parent::setUp();

        $this->plugin = m::mock(Plugin::class);
        $this->plugin->config = m::mock(Config::class);
        $this->plugin->loader = m::mock(Loader::class);

        $this->service = new ExportServiceProvider($this->plugin);
    }

    public function tearDown(): void
    {
        WP_Mock::tearDown();
    }

    /** @test */
    public function it_registers_hooks_correctly()
    {
        $this->plugin->loader->shouldReceive('addAction')->withArgs([
            'manage_posts_extra_tablenav',
            $this->service,
            'renderButton',
            10,
            1,
        ])->once();

        $this->plugin->loader->shouldReceive('addAction')->withArgs([
            'admin_post_pdc_leges_export',
            $this->service,
            'download',
            10,
            0,
        ])->once();

        $this->service->register();

        $this->assertTrue(true);
    }

    /** @test */
    public function it_only_queries_leges_the_user_can_read()
    {
        WP_Mock::userFunction('get_posts', [
            'times' => 1,
            'args' => [
                [
                    'post_type' => 'pdc-leges',
                    'post_status' => ['publish', 'future', 'draft', 'pending', 'private'],
                    'perm' => 'readable',
                    'posts_per_page' => -1,
                    'orderby' => 'title',
                    'order' => 'ASC',
                ],
            ],
            'return' => [],
        ]);

        WP_Mock::userFunction('__', [
            'return_arg' => 0,
        ]);

        $this->assertCount(1, $this->invokeMethod($this->service, 'rows'));
    }

    /** @test */
    public function it_builds_a_row_per_lege()
    {
        $post = m::mock(WP_Post::class);
        $post->ID = 5;
        $post->post_title = '=Paspoort &amp; ID-kaart';

        WP_Mock::userFunction('get_post_meta', [
            'return' => function (int $postId, string $key) {
                return [
                    '_pdc-lege-price' => '1234.50',
                    '_pdc-lege-new-price' => '',
                    '_pdc-lege-percentage' => '0.1234',
                    '_pdc-lege-new-percentage' => '@SUM(1)',
                    '_pdc-lege-active-date' => '=1+1',
                ][$key];
            },
        ]);

        WP_Mock::userFunction('number_format_i18n', [
            'return' => function (float $number, int $decimals) {
                return number_format($number, $decimals, ',', '.');
            },
        ]);

        $this->assertSame([
            "'=Paspoort & ID-kaart",
            '1.234,50',
            '',
            '0,1234',
            "'@SUM(1)",
            "'=1+1",
            '[pdc::leges id="5"]',
        ], $this->invokeMethod($this->service, 'row', [$post]));
    }
}
