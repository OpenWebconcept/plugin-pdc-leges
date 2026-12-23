<?php

namespace OWC\PDC\Leges\Tests\PostType;

use Mockery as m;
use OWC\PDC\Base\Foundation\Config;
use OWC\PDC\Base\Foundation\Loader;
use OWC\PDC\Base\Foundation\Plugin;
use OWC\PDC\Leges\PostType\LegesPostTypeServiceProvider;
use OWC\PDC\Leges\Tests\Unit\TestCase;
use WP_Mock;

class LegesPostTypeServiceProviderTest extends TestCase
{
    /**
     * @var
     */
    protected $service;

    /**
     * @var
     */
    protected $plugin;

    protected string $prefix = '_pdc-lege';
    protected string $postType = 'pdc-leges';

    public function setUp(): void
    {
        Parent::setUp();

        $config = m::mock(Config::class);
        $this->plugin = m::mock(Plugin::class);

        $this->plugin->config = $config;
        $this->plugin->loader = m::mock(Loader::class);

        $this->service = new LegesPostTypeServiceProvider($this->plugin);
    }

    public function tearDown(): void
    {
        WP_Mock::tearDown();
    }

    /** @test */
    public function check_registration_of_posttype()
    {
        $this->plugin->loader->shouldReceive('addAction')->withArgs([
            'init',
            $this->service,
            'registerPostType',
        ])->once();

        $this->plugin->loader->shouldReceive('addFilter')->withArgs([
            "ext-cpts/{$this->postType}/filter-query/{$this->prefix}_post_id",
            $this->service,
            'filterByPostId',
            10,
            3,
        ])->once();

        $this->plugin->loader->shouldReceive('addAction')->withArgs([
            'pre_get_posts',
            $this->service,
            'keepLegesWithoutActiveDate',
            11,
        ])->once();

        $this->service->register();

        // Is in place for passing this test when Mockery is not returning errors.
        $this->assertTrue(true);
    }

    /** @test */
    public function sorting_on_active_date_keeps_leges_without_a_date()
    {
        WP_Mock::userFunction('is_admin', ['return' => true]);

        $query = $this->mockQuery(['post_type' => $this->postType, 'meta_key' => "{$this->prefix}-active-date"]);
        $query->shouldReceive('set')->with('meta_key', '')->once();
        $query->shouldReceive('set')->with('orderby', 'active_date')->once();
        $query->shouldReceive('set')->with('meta_query', m::on(function (array $metaQuery) {
            return 'OR' === $metaQuery[1]['relation']
                && 'NOT EXISTS' === $metaQuery[1]['active_date']['compare']
                && 'EXISTS' === $metaQuery[1][0]['compare'];
        }))->once();

        $this->service->keepLegesWithoutActiveDate($query);

        $this->assertTrue(true);
    }

    /** @test */
    public function other_queries_are_left_alone()
    {
        WP_Mock::userFunction('is_admin', ['return' => true]);

        $query = $this->mockQuery(['post_type' => $this->postType, 'orderby' => 'date']);
        $query->shouldNotReceive('set');

        $this->service->keepLegesWithoutActiveDate($query);

        $this->assertTrue(true);
    }

    private function mockQuery(array $vars)
    {
        $query = m::mock('WP_Query');
        $query->shouldReceive('get')->andReturnUsing(fn (string $key) => $vars[$key] ?? '');

        return $query;
    }
}
