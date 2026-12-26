<?php
declare(strict_types=1);

// Keep the CDN cookie on the server. The browser still obtains its own license.
const DASH_FIELDS = ['rep'=>'$RepresentationID$', 'time'=>'$Time$', 'num'=>'$Number$', 'bw'=>'$Bandwidth$'];

function expandDashTemplate(string $template, array $ids, array $params): ?string
{
    $values = [];
    foreach (DASH_FIELDS as $key => $placeholder) {
        if (!str_contains($template, $placeholder)) {
            continue;
        }
        $value = $params[$key] ?? null;
        if (!is_string($value)) {
            return null;
        }
        if ($key === 'rep') {
            if (!preg_match('/^[a-zA-Z0-9_=.-]{1,160}$/D', $value) || str_contains($value, '..')
                || !in_array($value, $ids, true)) {
                return null;
            }
        } elseif (!preg_match('/^[0-9]{1,20}$/D', $value)) {
            return null;
        }
        $values[$placeholder] = $value;
    }
    return strtr($template, $values);
}

function rewriteDash(string $body, string $base, array $context, array $account): string
{
    if (!class_exists('DOMDocument')) {
        fail(503, 'PHP DOM/XML extension is required. Enable dom/xml in php.ini.');
    }
    $xml = new DOMDocument();
    if (!$body || stripos($body, '<!DOCTYPE') !== false
        || !$xml->loadXML($body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
        || $xml->doctype || $xml->documentElement->localName !== 'MPD') {
        fail(502, 'Invalid DASH response.');
    }
    $xpath = new DOMXPath($xml);
    $templates = $xpath->query('//*[local-name()="SegmentTemplate"]');
    if (!$templates->length) {
        fail(502, 'Unsupported DASH manifest.');
    }
    foreach ($templates as $node) {
        $directory = $base;
        foreach ($xpath->query('ancestor::*/*[local-name()="BaseURL"][1]', $node) as $parent) {
            $directory = resolveMedia($directory, trim($parent->textContent));
        }
        $context['ids'] = [];
        foreach ($xpath->query('ancestor-or-self::*[local-name()="Representation"] | ../descendant::*[local-name()="Representation"]', $node) as $rep) {
            $context['ids'][] = $rep->getAttribute('id');
        }
        foreach (['initialization', 'media'] as $attribute) {
            if (!$node->hasAttribute($attribute)) {
                continue;
            }
            $url = resolveMedia($directory, $node->getAttribute($attribute));
            if (parse_url($url, PHP_URL_HOST) !== parse_url($base, PHP_URL_HOST) || !mediaUrlAllowed($url)) {
                fail(502, 'Unsupported DASH segment host.');
            }
            $link = mediaLink($url, 'dash-segment', $context, $account);
            // The DASH client expands only these variables, never an arbitrary URL.
            foreach (DASH_FIELDS as $key => $placeholder) {
                if (str_contains($url, $placeholder)) {
                    $link .= '&' . $key . '=' . $placeholder;
                }
            }
            $node->setAttribute($attribute, $link);
        }
    }
    // Relative player requests must resolve against this local manifest on refresh.
    foreach ($xpath->query('//*[local-name()="BaseURL" or local-name()="Location"]') as $node) {
        $node->parentNode->removeChild($node);
    }
    return $xml->saveXML();
}
