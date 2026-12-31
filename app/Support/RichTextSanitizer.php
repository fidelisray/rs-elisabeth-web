<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

class RichTextSanitizer
{
    /**
     * @var list<string>
     */
    private const ALLOWED_TAGS = [
        'p',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'del',
        'h2',
        'h3',
        'ul',
        'ol',
        'li',
        'blockquote',
        'a',
    ];

    /**
     * @var list<string>
     */
    private const DROP_WITH_CONTENT_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'svg',
        'noscript',
        'img',
    ];

    /**
     * Tag konten editorial CMS beserta atribut khususnya. Atribut umum ada di CONTENT_GLOBAL_ATTRIBUTES.
     *
     * @var array<string, list<string>>
     */
    private const CONTENT_TAGS = [
        'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [], 'section' => [], 'article' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [], 'ins' => [],
        'mark' => [], 'small' => [], 'sub' => [], 'sup' => [], 'abbr' => [], 'cite' => [], 'q' => [],
        'code' => [], 'pre' => [], 'kbd' => [], 'time' => [], 'blockquote' => [],
        'ul' => [], 'ol' => ['start', 'type'], 'li' => ['value'], 'dl' => [], 'dt' => [], 'dd' => [],
        'a' => ['href', 'target'],
        'figure' => [], 'figcaption' => [], 'picture' => [],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'video' => ['src', 'poster', 'width', 'height', 'controls', 'muted', 'loop', 'playsinline', 'preload'],
        'audio' => ['src', 'controls', 'loop', 'preload'],
        'source' => ['src', 'type'],
        'iframe' => ['src', 'width', 'height', 'allowfullscreen'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width'], 'caption' => [],
        'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [], 'colgroup' => ['span'], 'col' => ['span', 'width'],
        'th' => ['colspan', 'rowspan', 'scope', 'width'], 'td' => ['colspan', 'rowspan', 'width'],
    ];

    /**
     * @var list<string>
     */
    private const CONTENT_GLOBAL_ATTRIBUTES = ['class', 'style', 'title', 'lang', 'dir'];

    /**
     * @var list<string>
     */
    private const CONTENT_DROP_WITH_CONTENT_TAGS = [
        'script', 'style', 'object', 'embed', 'applet', 'svg', 'math', 'template', 'noscript', 'noembed', 'noframes',
        'head', 'title', 'textarea', 'select', 'button', 'xmp', 'plaintext',
    ];

    /**
     * Properti CSS yang dipakai editor untuk memformat teks, gambar, dan tabel. `position` dan
     * sejenisnya sengaja tidak ada agar konten tidak bisa menutupi halaman.
     *
     * @var list<string>
     */
    private const CONTENT_STYLE_PROPERTIES = [
        'text-align', 'text-decoration', 'text-indent', 'text-transform', 'font-weight', 'font-style', 'font-size', 'line-height',
        'color', 'background-color', 'width', 'max-width', 'height', 'min-width', 'aspect-ratio', 'display', 'float', 'clear', 'vertical-align',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color', 'border-style', 'border-width',
        'border-collapse', 'border-radius', 'list-style-type', 'white-space',
    ];

    /** Pemutar video dan peta yang boleh disematkan. Selaraskan dengan frame-src di ApplySecurityHeaders. */
    private const CONTENT_EMBED_PATTERN = '~^https://(?:(?:www\.)?youtube(?:-nocookie)?\.com/embed/|player\.vimeo\.com/video/|www\.google\.com/maps/(?:d/)?embed\b|maps\.google\.com/maps\?(?:[^#]*&)?output=embed\b)~i';

    /**
     * Sanitasi HTML Rich Text untuk deskripsi formulir dengan allowlist tag aman.
     * Teks polos tanpa tag tetap dibungkus paragraf rapi; konten kosong mengembalikan null.
     */
    public static function sanitize(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $trimmed = trim($html);
        if ($trimmed === '') {
            return null;
        }

        if (self::toPlainText($trimmed) === null) {
            return null;
        }

        // Jika teks lama berupa teks polos tanpa tag HTML, bungkus ke paragraf ter-escape.
        if (! self::containsTag($trimmed)) {
            return '<p>'.nl2br(e($trimmed), false).'</p>';
        }

        $output = self::rebuild(
            $trimmed,
            self::ALLOWED_TAGS,
            self::DROP_WITH_CONTENT_TAGS,
            static function (DOMElement $element, string $tag): bool {
                self::sanitizeAttributes($element, $tag);

                return true;
            }
        );

        return self::toPlainText($output) === null ? null : $output;
    }

    /**
     * Sanitasi konten editorial CMS (artikel, berita, promosi, fasilitas, ruang, perpustakaan).
     *
     * Format editor seperti gambar, tabel, dan video tersemat dipertahankan, sedangkan semua yang bisa
     * menjalankan kode, mengirim data, atau menutupi halaman dibuang.
     */
    public static function sanitizeContent(?string $html): ?string
    {
        $trimmed = trim((string) $html);
        if ($trimmed === '') {
            return null;
        }

        if (! self::containsTag($trimmed)) {
            return e($trimmed, false);
        }

        $output = self::rebuild(
            $trimmed,
            array_keys(self::CONTENT_TAGS),
            self::CONTENT_DROP_WITH_CONTENT_TAGS,
            self::sanitizeContentAttributes(...)
        );

        $hasMedia = preg_match('/<(?:img|video|audio|iframe)\b/', $output) === 1;

        return $hasMedia || self::toPlainText($output) !== null ? $output : null;
    }

    public static function toPlainText(?string $html, ?int $limit = null): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $spaced = (string) preg_replace('/<(?:br\s*\/?|\/(?:p|div|li|h[1-6]|blockquote))>/i', ' ', $html);
        $decoded = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $decoded));

        if ($normalized === '') {
            return null;
        }

        return $limit !== null ? Str::limit($normalized, $limit) : $normalized;
    }

    private static function containsTag(string $html): bool
    {
        return preg_match('/<[a-z][\s\S]*>/i', $html) === 1;
    }

    /**
     * Urai HTML lalu tulis ulang hanya dari node yang diizinkan.
     *
     * @param  list<string>  $allowedTags
     * @param  list<string>  $dropWithContentTags
     * @param  callable(DOMElement, string): bool  $sanitizeElement  false bila elemen harus dibuang
     */
    private static function rebuild(string $html, array $allowedTags, array $dropWithContentTags, callable $sanitizeElement): string
    {
        // Penutup <body>/<html> dari konten hasil tempel membuat parser mengabaikan sisa konten.
        $html = (string) preg_replace('~</?(?:html|body)\b[^>]*>~i', '', $html);

        // Pembungkus div mencegah parser menambah <p> di sekitar teks lepas. Isi diambil dari <body>,
        // sehingga </div> berlebih di dalam konten tidak memotong sisanya.
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><body><div>'.$html.'</div></body></html>', LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $dom->getElementsByTagName('body')->item(0);
        $wrapper = $body?->firstChild;
        if (! $body instanceof DOMElement || ! $wrapper instanceof DOMElement) {
            return '';
        }

        self::unwrap($wrapper);
        self::sanitizeChildren($body, $allowedTags, $dropWithContentTags, $sanitizeElement);

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function unwrap(DOMElement $element): void
    {
        while ($element->firstChild !== null) {
            $element->parentNode?->insertBefore($element->firstChild, $element);
        }
        $element->parentNode?->removeChild($element);
    }

    /**
     * @param  list<string>  $allowedTags
     * @param  list<string>  $dropWithContentTags
     * @param  callable(DOMElement, string): bool  $sanitizeElement
     */
    private static function sanitizeChildren(DOMNode $parent, array $allowedTags, array $dropWithContentTags, callable $sanitizeElement): void
    {
        foreach (iterator_to_array($parent->childNodes, false) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE || ! $child instanceof DOMElement) {
                $parent->removeChild($child);

                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, $dropWithContentTags, true)) {
                $parent->removeChild($child);

                continue;
            }

            self::sanitizeChildren($child, $allowedTags, $dropWithContentTags, $sanitizeElement);

            if (! in_array($tag, $allowedTags, true)) {
                self::unwrap($child);

                continue;
            }

            if (! $sanitizeElement($child, $tag)) {
                $parent->removeChild($child);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $attributes = self::pullAttributes($element);
        if ($tag !== 'a') {
            return;
        }

        $href = trim($attributes['href'] ?? '');
        $target = strtolower(trim($attributes['target'] ?? ''));

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
        if ($href !== '' && in_array($scheme, ['http', 'https', 'mailto'], true)) {
            $element->setAttribute('href', $href);
            if ($target === '_blank' || in_array($scheme, ['http', 'https'], true)) {
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private static function sanitizeContentAttributes(DOMElement $element, string $tag): bool
    {
        $allowed = [...self::CONTENT_TAGS[$tag], ...self::CONTENT_GLOBAL_ATTRIBUTES];

        foreach (self::pullAttributes($element) as $name => $value) {
            $clean = in_array($name, $allowed, true) ? self::sanitizeContentAttribute($tag, $name, $value) : null;
            if ($clean !== null) {
                $element->setAttribute($name, $clean);
            }
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }

        if ($tag === 'iframe') {
            $element->textContent = '';
            // YouTube menolak memutar video bila situs asal tidak dikirim.
            $element->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            // Video dan peta di bagian bawah halaman atau di tab tertutup baru dimuat saat akan terlihat.
            $element->setAttribute('loading', 'lazy');
        }

        return ! in_array($tag, ['img', 'iframe', 'source'], true) || $element->hasAttribute('src');
    }

    private static function sanitizeContentAttribute(string $tag, string $name, string $value): ?string
    {
        return match ($name) {
            'href' => self::safeUrl($value, ['http', 'https', 'mailto', 'tel']),
            'src', 'poster' => match ($tag) {
                'iframe' => self::safeEmbedUrl($value),
                'img' => preg_match('~^\s*data:image/(?:png|jpe?g|gif|webp|avif|bmp);base64,[A-Za-z0-9+/=\s]+$~i', $value) === 1
                    ? trim($value)
                    : self::safeUrl($value, ['http', 'https']),
                default => self::safeUrl($value, ['http', 'https']),
            },
            'target' => strtolower(trim($value)) === '_blank' ? '_blank' : null,
            'class' => self::safeClassList($value),
            'style' => self::safeStyle($value),
            'width', 'height', 'border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan', 'span', 'start', 'value' => preg_match('/^\d{1,4}(?:\.\d+)?(?:%|px)?$/', trim($value)) === 1 ? trim($value) : null,
            'controls', 'muted', 'loop', 'playsinline', 'allowfullscreen' => $name,
            default => $value,
        };
    }

    /**
     * Kosongkan semua atribut elemen dan kembalikan nilai lamanya dengan nama huruf kecil.
     *
     * @return array<string, string>
     */
    private static function pullAttributes(DOMElement $element): array
    {
        $attributes = [];
        foreach (iterator_to_array($element->attributes, false) as $attribute) {
            $attributes[strtolower($attribute->nodeName)] = (string) $attribute->nodeValue;
            $element->removeAttributeNode($attribute);
        }

        return $attributes;
    }

    /**
     * URL relatif diizinkan. Karakter kontrol dibuang lebih dulu karena browser mengabaikannya,
     * sehingga `java\tscript:` tetap dikenali sebagai skema terlarang.
     *
     * @param  list<string>  $allowedSchemes
     */
    private static function safeUrl(string $url, array $allowedSchemes): ?string
    {
        $url = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $url));
        if ($url === '') {
            return null;
        }

        if (preg_match('~^([^/?#:]*):~', $url, $matches) === 1 && ! in_array(strtolower($matches[1]), $allowedSchemes, true)) {
            return null;
        }

        return $url;
    }

    private static function safeEmbedUrl(string $url): ?string
    {
        $url = trim($url);
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        return preg_match(self::CONTENT_EMBED_PATTERN, $url) === 1 ? $url : null;
    }

    private static function safeClassList(string $classes): ?string
    {
        $safe = array_filter(
            preg_split('/\s+/', trim($classes)) ?: [],
            static fn (string $class): bool => preg_match('/^[\w-]+$/', $class) === 1
                && preg_match('/^(?:position|fixed|sticky|modal|offcanvas|toast|stretched)-?/i', $class) !== 1
        );

        return $safe === [] ? null : implode(' ', $safe);
    }

    private static function safeStyle(string $style): ?string
    {
        $safe = [];
        foreach (explode(';', $style) as $declaration) {
            [$property, $value] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            $property = strtolower($property);

            // Nilai negatif dan fungsi selain warna ditolak agar konten tetap di tempatnya dan tidak memuat berkas lain.
            if (in_array($property, self::CONTENT_STYLE_PROPERTIES, true)
                && preg_match('~^(?:(?:rgb|hsl)a?\([\d\s.,%/]+\)|[\w#%.,/!\s]|(?<=\w)-(?=[a-z]))+$~i', $value) === 1) {
                $safe[] = "{$property}: {$value}";
            }
        }

        return $safe === [] ? null : implode('; ', $safe);
    }
}
