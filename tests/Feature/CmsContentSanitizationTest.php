<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Cms\ArticleDto;
use App\DTOs\Cms\FacilityServiceDto;
use App\DTOs\Cms\NewsDto;
use App\DTOs\Cms\OnlineLibraryDto;
use App\DTOs\Cms\PromotionDto;
use App\DTOs\Cms\RoomFacilityDto;
use App\Support\RichTextSanitizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CmsContentSanitizationTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function activeContent(): array
    {
        return [
            'script' => ['<p>Aman</p><script>alert(1)</script>'],
            'atribut event' => ['<p onclick="alert(1)">Aman</p><img src="https://cdn.test/a.jpg" onerror="alert(1)">'],
            'skema javascript' => ['<p>Aman</p><a href="javascript:alert(1)">x</a>'],
            'skema javascript tersamar' => ["<p>Aman</p><a href=\" java\tscript:alert(1)\">x</a><a href=\"&#106;avascript:alert(1)\">y</a>"],
            'data html' => ['<p>Aman</p><a href="data:text/html,<script>alert(1)</script>">x</a><img src="data:image/svg+xml;base64,PHN2ZyBvbmxvYWQ9YWxlcnQoMSk+">'],
            'svg dan math' => ['<p>Aman</p><svg onload="alert(1)"><script>alert(1)</script></svg><math><mtext><img src=x onerror=alert(1)></mtext></math>'],
            'object dan embed' => ['<p>Aman</p><object data="https://jahat.test/x.swf"></object><embed src="https://jahat.test/x.swf">'],
            'iframe asing' => ['<p>Aman</p><iframe src="https://jahat.test/login"></iframe><iframe srcdoc="<script>alert(1)</script>"></iframe>'],
            'iframe menyamar' => ['<p>Aman</p><iframe src="https://www.youtube.com.jahat.test/embed/abc"></iframe><iframe src="https://www.youtube.com/redirect?q=https://jahat.test"></iframe>'],
            'form phishing' => ['<p>Aman</p><form action="https://jahat.test"><input name="password"><button formaction="https://jahat.test">Kirim</button></form>'],
            'css menutupi halaman' => ['<p style="position:fixed;inset:0;background:url(https://jahat.test/x)" class="position-fixed modal">Aman</p>'],
            'style, base, meta, dan template' => ['<style>body{display:none}</style><base href="https://jahat.test/"><meta http-equiv="refresh" content="0;url=https://jahat.test"><template><img src=x onerror=alert(1)></template><p>Aman</p>'],
            'komentar kondisional' => ['<p>Aman</p><!--[if gte IE 4]><script>alert(1)</script><![endif]-->'],
        ];
    }

    #[DataProvider('activeContent')]
    public function test_active_content_is_removed_while_text_is_kept(string $html): void
    {
        $clean = (string) RichTextSanitizer::sanitizeContent($html);

        $this->assertStringContainsString('Aman', $clean);
        $this->assertDoesNotMatchRegularExpression(
            '/<(?:script|style|svg|math|object|embed|iframe|form|input|button|base|meta|template|!--)|\son\w+\s*=|javascript:|data:|jahat\.test|srcdoc|position|modal|alert\(/i',
            $clean
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function editorialContent(): array
    {
        return [
            'judul dan daftar' => ['<h2 class="text-center">Judul</h2><ol start="3"><li>Satu</li><li>Dua</li></ol><hr>'],
            'gambar dengan keterangan' => ['<figure class="image image-style-side"><img src="https://cdn.test/a.jpg" alt="Ruang rawat" width="640" height="480"><figcaption>Ruang rawat</figcaption></figure>'],
            'gambar tertanam' => ['<img src="data:image/png;base64,iVBORw0KGgo=" alt="Logo">'],
            'tabel' => ['<table class="table"><thead><tr><th colspan="2" scope="col">Hari</th></tr></thead><tbody><tr><td>Senin</td><td>08.00</td></tr></tbody></table>'],
            'perataan' => ['<p style="text-align: center; color: #0a5">Teks <sup>2</sup></p>'],
            'tautan' => ['<p><a href="tel:+62248310076">Telepon</a> <a href="mailto:info@example.test">Email</a> <a href="/dokter">Dokter</a> <a href="#jam">Jam</a></p>'],
        ];
    }

    #[DataProvider('editorialContent')]
    public function test_editor_formatting_survives_unchanged(string $html): void
    {
        $this->assertSame($html, RichTextSanitizer::sanitizeContent($html));
    }

    public function test_external_links_opened_in_a_new_tab_cannot_reach_back_to_the_site(): void
    {
        $this->assertSame(
            '<a href="https://example.test/" target="_blank" rel="noopener noreferrer">Info</a>',
            RichTextSanitizer::sanitizeContent('<a href="https://example.test/" target="_blank" rel="opener">Info</a>')
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function trustedEmbeds(): array
    {
        return [
            'YouTube' => ['https://www.youtube.com/embed/abc123?rel=0', 'https://www.youtube.com/embed/abc123?rel=0'],
            'YouTube tanpa protokol' => ['//www.youtube.com/embed/abc123', 'https://www.youtube.com/embed/abc123'],
            'YouTube tanpa cookie' => ['https://www.youtube-nocookie.com/embed/abc123', 'https://www.youtube-nocookie.com/embed/abc123'],
            'Vimeo' => ['https://player.vimeo.com/video/123', 'https://player.vimeo.com/video/123'],
            'Google Maps' => ['https://www.google.com/maps/embed?pb=!1m18', 'https://www.google.com/maps/embed?pb=!1m18'],
        ];
    }

    #[DataProvider('trustedEmbeds')]
    public function test_video_and_map_embeds_from_trusted_hosts_are_kept(string $src, string $expected): void
    {
        $clean = (string) RichTextSanitizer::sanitizeContent('<iframe src="'.$src.'" width="560" height="315" onload="alert(1)">isi</iframe>');

        $this->assertStringContainsString('src="'.$expected.'"', $clean);
        $this->assertStringContainsString('width="560"', $clean);
        $this->assertStringNotContainsString('onload', $clean);
        $this->assertStringNotContainsString('isi', $clean);
    }

    public function test_video_and_map_embeds_wait_until_they_are_about_to_be_seen(): void
    {
        $embed = '<iframe src="https://www.youtube.com/embed/abc123"%s></iframe>';

        foreach (['', ' loading="eager"'] as $loading) {
            $clean = (string) RichTextSanitizer::sanitizeContent(sprintf($embed, $loading));

            $this->assertStringContainsString('loading="lazy"', $clean);
            $this->assertStringNotContainsString('eager', $clean);
        }
    }

    public function test_malformed_or_plain_text_content_is_never_cut_off(): void
    {
        $this->assertStringContainsString('Paragraf kedua', (string) RichTextSanitizer::sanitizeContent('<p>Pertama</p></div></body></html><p>Paragraf kedua</p>'));
        $this->assertSame('Biaya &lt; 100rb &amp; bebas antre', RichTextSanitizer::sanitizeContent('Biaya < 100rb & bebas antre'));
        $this->assertSame('<p>Café – 日本 😀</p>', RichTextSanitizer::sanitizeContent('<p>Café – 日本 😀</p>'));
        $this->assertNull(RichTextSanitizer::sanitizeContent(" \n "));
        $this->assertNull(RichTextSanitizer::sanitizeContent('<p>&nbsp;</p><script>alert(1)</script>'));
        $this->assertNull(RichTextSanitizer::sanitizeContent(null));
    }

    public function test_every_content_dto_exposes_only_sanitized_html(): void
    {
        $html = '<p onclick="alert(1)">Aman</p>';
        $base = ['id' => 1, 'title' => 'Judul', 'name' => 'Nama', 'slug' => 'judul', 'content' => $html, 'description' => $html];

        $this->assertSame('<p>Aman</p>', ArticleDto::fromArray($base)->content);
        $this->assertSame('<p>Aman</p>', NewsDto::fromArray($base)->content);
        $this->assertSame('<p>Aman</p>', PromotionDto::fromArray($base)->description);
        $this->assertSame('<p>Aman</p>', FacilityServiceDto::fromArray($base)->description);
        $this->assertSame('<p>Aman</p>', RoomFacilityDto::fromArray($base)->description);
        $this->assertSame('<p>Aman</p>', OnlineLibraryDto::fromArray($base)->description);
    }

    public function test_article_list_summary_shows_plain_characters_instead_of_html_entities(): void
    {
        config(['cache.default' => 'array', 'cms_api.base_url' => 'http://cms.local.test/api/v1']);
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['http://cms.local.test/*' => Http::response(['data' => [
            ['id' => 1, 'title' => 'Gizi', 'slug' => 'gizi', 'content' => '<p>Sayur &amp; buah</p><p>Setiap&nbsp;hari</p>'],
        ]], 200)]);

        $this->get('/articles')->assertOk()->assertSee('Sayur &amp; buah Setiap hari', false);
    }
}
