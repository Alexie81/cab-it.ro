<?php
declare(strict_types=1);

/** Use the article editor's HTML policy for campaign content, too. */
function cabit_offer_content_html(string $html): string
{
    require_once __DIR__.'/bootstrap.php';
    return cms_sanitize_html($html);
}

/** Plain text remains the source for search, assistants and structured descriptions. */
function cabit_offer_content_text(string $html): string
{
    $html=preg_replace('~</(?:p|h[2-4]|li|div|blockquote|tr)>|<br\s*/?>~i',' $0',$html);
    return trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($html),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
}
