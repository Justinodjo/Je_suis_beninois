<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Assainisseur HTML par liste blanche (sans dépendance externe).
 * - supprime tout ce qui n'est pas autorisé (scripts, attributs on*, URL dangereuses…)
 * - transforme un texte brut en paragraphes
 * - rend automatiquement cliquables les adresses web (http://, https://, www.)
 * Pour un besoin plus poussé : composer require mews/purifier.
 */
class HtmlSanitizer
{
    /** balise => attributs autorisés */
    private const ALLOWED = [
        'p' => ['class'], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => ['class'], 'h3' => ['class'], 'h4' => ['class'], 'h5' => [], 'h6' => [],
        'ul' => ['class'], 'ol' => ['class'], 'li' => [],
        'blockquote' => ['class'], 'pre' => [], 'code' => [],
        'span' => ['class'], 'div' => ['class'],
        'figure' => ['class'], 'figcaption' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'class'],
        'table' => ['class'], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
        'iframe' => ['src', 'width', 'height', 'title', 'allowfullscreen', 'frameborder'],
    ];

    /** balises supprimées avec leur contenu */
    private const DROP = [
        'script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea',
        'select', 'option', 'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript',
        'applet', 'frame', 'frameset',
    ];

    /** Si le texte contient une de ces balises, c'est déjà du HTML structuré. */
    private const BLOCK_TAGS = '/<\s*(p|br|div|h[1-6]|ul|ol|li|blockquote|table|figure|pre)\b/i';

    /** Adresse web dans un texte : http(s)://… ou www.… */
    private const URL_PATTERN = '~(?<![\w@./-])((?:https?://|www\.)[^\s<>"\']+)~iu';

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Texte saisi dans un simple champ texte (sans balises de structure) : on crée les paragraphes
        if (! preg_match(self::BLOCK_TAGS, $html)) {
            $html = self::textToHtml($html);
        }

        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementsByTagName('div')->item(0);
        if (! $root) {
            return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
        }

        self::cleanChildren($root);
        self::autoLink($dom, $root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    /**
     * Texte brut (ex. un extrait) → HTML sûr, avec retours à la ligne et liens cliquables.
     * Tout HTML saisi est neutralisé (affiché tel quel, jamais interprété).
     */
    public static function linkify(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        return self::clean(
            '<div class="linkified">' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false) . '</div>'
        );
    }

    private static function textToHtml(string $text): string
    {
        $paragraphs = preg_split('/(?:\R[ \t]*){2,}/u', trim($text)) ?: [trim($text)];

        return implode('', array_map(
            fn (string $p) => '<p>' . nl2br(trim($p), false) . '</p>',
            $paragraphs
        ));
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                // texte conservé ; commentaires / instructions de traitement supprimés
                if (! in_array($child->nodeType, [XML_TEXT_NODE, XML_CDATA_SECTION_NODE], true)) {
                    $node->removeChild($child);
                }
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            if ($tag === 'iframe' && ! self::isSafeEmbed($child->getAttribute('src'))) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);

            if (! isset(self::ALLOWED[$tag])) {
                // balise inconnue : on garde son contenu, on retire la balise
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);
        }
    }

    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);

            if (! in_array($name, $allowed, true) || str_starts_with($name, 'on')) {
                $el->removeAttribute($attr->name);
                continue;
            }

            if (in_array($name, ['href', 'src'], true) && $el->tagName !== 'iframe' && ! self::isSafeUrl($attr->value)) {
                $el->removeAttribute($attr->name);
            }
        }

                if (strtolower($el->tagName) === 'a') {
            $href = $el->getAttribute('href');

            // Liens externes : nouvel onglet + nofollow. Liens internes : normaux (maillage interne SEO).
            if (preg_match('#^https?://#i', $href) && ! self::isInternalUrl($href)) {
                $el->setAttribute('target', '_blank');
                $el->setAttribute('rel', 'noopener noreferrer nofollow');
            } else {
                $el->removeAttribute('target');
                $el->removeAttribute('rel');
            }
        }
    }

    /**
     * Remplace les adresses web écrites en texte par des liens cliquables.
     * Les liens existants, le code et les iframes ne sont pas touchés.
     */
    private static function autoLink(DOMDocument $dom, DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (! in_array(strtolower($child->tagName), ['a', 'pre', 'code', 'iframe'], true)) {
                    self::autoLink($dom, $child);
                }
                continue;
            }

            if ($child->nodeType !== XML_TEXT_NODE) {
                continue;
            }

            $text = (string) $child->nodeValue;
            if (stripos($text, 'http') === false && stripos($text, 'www.') === false) {
                continue;
            }

            $parts = preg_split(self::URL_PATTERN, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (! $parts || count($parts) < 2) {
                continue;
            }

            $fragment = $dom->createDocumentFragment();

            foreach ($parts as $i => $part) {
                if ($i % 2 === 0) {                       // texte normal
                    if ($part !== '') {
                        $fragment->appendChild($dom->createTextNode($part));
                    }
                    continue;
                }

                [$url, $trail] = self::splitTrailingPunctuation($part);
                $href = preg_match('#^https?://#i', $url) ? $url : 'https://' . $url;

                if ($url === '' || ! self::isSafeUrl($href)) {
                    $fragment->appendChild($dom->createTextNode($part));
                    continue;
                }

                $a = $dom->createElement('a');
                $a->setAttribute('href', $href);
                $a->setAttribute('target', '_blank');
                $a->setAttribute('rel', 'noopener noreferrer nofollow');
                $a->appendChild($dom->createTextNode(
                    mb_strlen($url) > 60 ? mb_substr($url, 0, 57) . '…' : $url
                ));
                $fragment->appendChild($a);

                if ($trail !== '') {
                    $fragment->appendChild($dom->createTextNode($trail));
                }
            }

            $node->replaceChild($fragment, $child);
        }
    }

    /** Sépare la ponctuation finale d'une adresse : « …/page. » → [« …/page », « . »] */
    private static function splitTrailingPunctuation(string $url): array
    {
        $trail = '';

        while ($url !== '' && preg_match('~[.,;:!?)\]}»”’…]$~u', $url)) {
            // une parenthèse fermante fait partie de l'adresse si elle a été ouverte dedans (ex. Wikipédia)
            if (mb_substr($url, -1) === ')' && substr_count($url, '(') >= substr_count($url, ')')) {
                break;
            }
            $trail = mb_substr($url, -1) . $trail;
            $url   = mb_substr($url, 0, -1);
        }

        return [$url, $trail];
        }

    /** Vrai si l'adresse pointe vers le site lui-même (APP_URL), « www. » ignoré. */
    private static function isInternalUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $own  = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($host === '' || $own === '') {
            return false;
        }

        return preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', $own);
    }

    private static function isSafeUrl(string $url): bool
    {
        $url = preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '';

        return (bool) preg_match('#^(https?://|mailto:|/(?!/)|\#)#i', $url);
    }

    private static function isSafeEmbed(string $src): bool
    {
        return (bool) preg_match(
            '#^https://(www\.youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/)[A-Za-z0-9_\-?=&]+$#',
            $src
        );
    }
}
