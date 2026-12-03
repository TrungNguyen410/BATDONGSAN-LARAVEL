<?php

namespace Tests\Unit;

use App\Http\Requests\Broker\ListingForm;
use App\ViewModels\ListingView;
use Tests\TestCase;

class MapEmbedTest extends TestCase
{
    public function test_google_https_embeds_are_accepted(): void
    {
        $url = 'https://www.google.com/maps/embed?pb=!1m18';

        $this->assertSame($url, ListingView::googleMapsEmbedUrl($url));
        $this->assertSame($url, ListingForm::extractGoogleMapsEmbedSrc('<iframe src="'.$url.'" width="600"></iframe>'));
    }

    public function test_script_and_other_schemes_on_a_google_host_are_refused(): void
    {
        foreach ([
            'javascript://www.google.com/%0aalert(document.cookie)',
            'JaVaScRiPt://maps.google.com/%0aalert(1)',
            'data://www.google.com/text/html,<script>alert(1)</script>',
            'http://www.google.com/maps/embed?pb=1',
        ] as $url) {
            $this->assertNull(ListingView::googleMapsEmbedUrl($url), $url);
            $this->assertNull(ListingForm::extractGoogleMapsEmbedSrc('<iframe src="'.$url.'"></iframe>'), $url);
        }
    }

    public function test_non_google_hosts_are_refused(): void
    {
        $this->assertNull(ListingView::googleMapsEmbedUrl('https://evil.example/maps'));
        $this->assertNull(ListingView::googleMapsEmbedUrl('https://google.com.evil.example/maps'));
    }
}
