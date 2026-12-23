<?php

namespace OWC\PDC\Leges\Tests\PostType;

use Mockery as m;
use OWC\PDC\Base\Foundation\Config;
use OWC\PDC\Base\Foundation\Loader;
use OWC\PDC\Base\Foundation\Plugin;
use OWC\PDC\Leges\PostType\LegesPostTypeServiceProvider;
use OWC\PDC\Leges\PostType\LegesUsageFinder;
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

        $this->plugin->loader->shouldReceive('addFilter')->withArgs([
            "ext-cpts/{$this->postType}/filter-query/{$this->prefix}_owner",
            $this->service,
            'filterByOwner',
            10,
            3,
        ])->once();

        $this->service->register();

        // Is in place for passing this test when Mockery is not returning errors.
        $this->assertTrue(true);
    }

    /** @test */
    public function owner_filter_limits_leges_to_the_ones_of_the_owner()
    {
        $finder = m::mock(LegesUsageFinder::class);
        $finder->shouldReceive('findLegeIdsForOwner')->with(12)->once()->andReturn([3, 4]);
        $this->setProtectedProperty($this->service, 'usageFinder', $finder);

        $result = $this->service->filterByOwner([], ["{$this->prefix}_owner" => '12'], []);

        $this->assertSame(['post__in' => [3, 4]], $result);
    }

    /** @test */
    public function owner_filter_without_leges_returns_no_leges()
    {
        $finder = m::mock(LegesUsageFinder::class);
        $finder->shouldReceive('findLegeIdsForOwner')->with(12)->once()->andReturn([]);
        $this->setProtectedProperty($this->service, 'usageFinder', $finder);

        $result = $this->service->filterByOwner([], ["{$this->prefix}_owner" => '12'], []);

        $this->assertSame(['post__in' => [0]], $result);
    }

    /** @test */
    public function owner_filter_with_invalid_value_returns_no_leges()
    {
        $finder = m::mock(LegesUsageFinder::class);
        $finder->shouldNotReceive('findLegeIdsForOwner');
        $this->setProtectedProperty($this->service, 'usageFinder', $finder);

        $result = $this->service->filterByOwner([], ["{$this->prefix}_owner" => '12abc'], []);

        $this->assertSame(['post__in' => [0]], $result);
    }

    /** @test */
    public function owner_filter_none_excludes_leges_of_items_with_an_owner()
    {
        $finder = m::mock(LegesUsageFinder::class);
        $finder->shouldReceive('findLegeIdsForAnyOwner')->once()->andReturn([3, 4]);
        $this->setProtectedProperty($this->service, 'usageFinder', $finder);

        $result = $this->service->filterByOwner(['p' => 7], ["{$this->prefix}_owner" => 'none'], []);

        $this->assertSame(['p' => 7, 'post__not_in' => [3, 4]], $result);
    }

    /** @test */
    public function owner_filter_none_without_used_leges_keeps_all_leges()
    {
        $finder = m::mock(LegesUsageFinder::class);
        $finder->shouldReceive('findLegeIdsForAnyOwner')->once()->andReturn([]);
        $this->setProtectedProperty($this->service, 'usageFinder', $finder);

        $this->assertSame([], $this->service->filterByOwner([], ["{$this->prefix}_owner" => 'none'], []));
    }

    /** @test */
    public function empty_owner_filter_changes_nothing()
    {
        $this->assertSame([], $this->service->filterByOwner([], ["{$this->prefix}_owner" => ''], []));
        $this->assertSame([], $this->service->filterByOwner([], [], []));
    }

    /** @test */
    public function owner_filter_options_list_owners_and_no_owner()
    {
        WP_Mock::userFunction('taxonomy_exists', ['args' => ['pdc-owner'], 'return' => true]);
        WP_Mock::userFunction('get_terms', ['return' => [
            (object) ['term_id' => 5, 'name' => 'Begraven'],
            (object) ['term_id' => 9, 'name' => 'BOR'],
        ]]);
        WP_Mock::userFunction('__', ['return_arg' => 0]);

        $this->assertSame([5 => 'Begraven', 9 => 'BOR', 'none' => 'No owner'], $this->service->getOwnerFilterOptions());
    }

    /** @test */
    public function owner_filter_options_are_empty_without_owner_taxonomy()
    {
        WP_Mock::userFunction('taxonomy_exists', ['args' => ['pdc-owner'], 'return' => false]);

        $this->assertSame([], $this->service->getOwnerFilterOptions());
    }
}
