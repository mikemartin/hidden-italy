<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Statamic\Facades\Entry;
use Tests\TestCase;

class TourGalleryDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('simple_likes', function ($table) {
            $table->id();
            $table->string('entry_id');
            $table->string('user_id');
            $table->string('user_type');
            $table->timestamps();
        });
    }

    public function test_every_tour_gallery_has_valid_lightbox_json(): void
    {
        $tours = Entry::query()
            ->whereIn('collection', ['guided', 'self-guided'])
            ->where('published', true)
            ->get()
            ->filter(fn ($tour) => $tour->get('gallery'));

        $this->assertNotEmpty($tours);

        foreach ($tours as $tour) {
            $html = $this->get($tour->url())->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/data-tour-gallery-images>(.*?)<\/script>/s', $html, $tour->url());
            preg_match('/data-tour-gallery-images>(.*?)<\/script>/s', $html, $matches);

            $slides = json_decode($matches[1], true);

            $this->assertIsArray($slides, "Invalid gallery JSON on {$tour->url()}: ".json_last_error_msg());
            $this->assertNotEmpty($slides, $tour->url());

            foreach ($slides as $slide) {
                $this->assertIsString($slide['src'], $tour->url());
                $this->assertIsString($slide['alt'], $tour->url());
                $this->assertIsString($slide['subHtml'], $tour->url());
            }
        }
    }
}
