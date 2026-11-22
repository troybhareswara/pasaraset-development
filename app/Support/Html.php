<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitasi rich text deskripsi properti (§11): hanya p, h2–h4, strong, em, ul, ol, li, a[href], br.
 * Tag lain dibuang tapi teksnya dipertahankan; script/style/iframe dsb. dibuang beserta isinya.
 */
class Html
{
    public static function sanitize(?string $html): string
    {
        static $sanitizer;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->defaultAction(HtmlSanitizerAction::Block)
                ->allowElement('p')
                ->allowElement('h2')
                ->allowElement('h3')
                ->allowElement('h4')
                ->allowElement('strong')
                ->allowElement('em')
                ->allowElement('ul')
                ->allowElement('ol')
                ->allowElement('li')
                ->allowElement('br')
                ->allowElement('a', ['href'])
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->forceAttribute('a', 'rel', 'nofollow noopener')
                ->dropElement('script')
                ->dropElement('style')
                ->dropElement('iframe')
                ->dropElement('object')
                ->dropElement('embed')
                ->dropElement('template')
                ->dropElement('noscript')
                ->dropElement('svg')
                ->dropElement('math')
                ->dropElement('form')
        );

        return $sanitizer->sanitize((string) $html);
    }
}
