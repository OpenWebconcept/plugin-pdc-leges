<?php

namespace OWC\PDC\Leges\Tests\PostType;

use OWC\PDC\Leges\PostType\LegesUsageFinder;
use OWC\PDC\Leges\Tests\Unit\TestCase;
use WP_Mock;

class LegesUsageFinderTest extends TestCase
{
    protected LegesUsageFinder $finder;

    public function setUp(): void
    {
        parent::setUp();

        $this->finder = new LegesUsageFinder();
    }

    public function tearDown(): void
    {
        WP_Mock::tearDown();
    }

    /** @test */
    public function it_extracts_a_single_id()
    {
        $this->assertSame([12], $this->finder->extractLegeIds('Kosten: [pdc::leges id="12"].'));
    }

    /** @test */
    public function it_extracts_a_comma_separated_list_of_ids()
    {
        $this->assertSame([12, 34], $this->finder->extractLegeIds('[pdc::leges id="12, 34"]'));
    }

    /** @test */
    public function it_extracts_ids_from_several_shortcodes_once()
    {
        $text = '<p>[pdc::leges id="12"]</p><p>[pdc::leges id="34"] en [pdc::leges id="12"]</p>';

        $this->assertSame([12, 34], $this->finder->extractLegeIds($text));
    }

    /** @test */
    public function it_extracts_ids_with_other_quotes()
    {
        $this->assertSame([12, 34, 56], $this->finder->extractLegeIds("[pdc::leges id='12'] [pdc::leges id=34] [pdc::leges id=\\\"56\\\"]"));
    }

    /** @test */
    public function it_extracts_ids_from_serialized_meta()
    {
        $meta = serialize([['faq_answer' => 'De kosten zijn [pdc::leges id="77"].']]);

        $this->assertSame([77], $this->finder->extractLegeIds($meta));
    }

    /** @test */
    public function it_ignores_other_shortcodes_and_invalid_ids()
    {
        $text = '[pdc::legesx id="1"] [pdc::faq id="2"] [pdc::leges] [pdc::leges id="0"] [pdc::leges id="abc"]';

        $this->assertSame([], $this->finder->extractLegeIds($text));
    }

    /** @test */
    public function it_collects_ids_from_content_and_all_meta()
    {
        $post = (object) ['ID' => 1, 'post_content' => '[pdc::leges id="1"]'];

        WP_Mock::userFunction('get_post_meta', [
            'args' => [1],
            'return' => [
                '_owc_pdc_faq_group' => [serialize([['answer' => '[pdc::leges id="2, 1"]']])],
                '_some_other_field' => ['[pdc::leges id="3"]', 'no shortcode'],
                '_edit_lock' => ['1700000000:1'],
            ],
        ]);

        $this->assertSame([1, 2, 3], $this->finder->collectLegeIds([$post]));
    }
}
