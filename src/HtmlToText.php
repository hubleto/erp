<?php declare(strict_types=1);

namespace Hubleto\Erp;

/**
 * Plain text version of an HTML e-mail (multipart/alternative).
 *
 * An e-mail with an HTML part only is more likely to be marked as spam, so every e-mail
 * sent by Hubleto gets a text part as well (NOT-33).
 */
final class HtmlToText
{

  public static function convert(string $html): string
  {
    if (trim($html) === '') return '';

    // parts that are never visible
    $text = preg_replace('/<(head|style|script|title)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
    $text = preg_replace('/<!--.*?-->/s', '', $text) ?? $text;

    // links: "text (url)", unless the text is the address itself
    $text = preg_replace_callback(
      '/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is',
      function (array $match): string {
        $url = html_entity_decode(trim($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $label = trim(strip_tags($match[3]));
        if ($url === '' || str_starts_with($url, '#') || str_starts_with(strtolower($url), 'javascript:')) return $label;
        $url = preg_replace('/^mailto:/i', '', $url) ?? $url;
        if ($label === '' || html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8') === $url) return $url;
        return $label . ' (' . $url . ')';
      },
      $text
    ) ?? $text;

    // line breaks of block elements
    $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
    $text = preg_replace('/<li\b[^>]*>/i', "\n- ", $text) ?? $text;
    $text = preg_replace('/<\/(td|th)>/i', "\t", $text) ?? $text;
    $text = preg_replace('/<(hr)\b[^>]*>/i', "\n----------\n", $text) ?? $text;
    $text = preg_replace('/<\/?(p|div|tr|table|thead|tbody|ul|ol|h[1-6]|blockquote|section|header|footer|center)\b[^>]*>/i', "\n", $text) ?? $text;

    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace("\u{00A0}", ' ', $text);

    // whitespace: the indentation of the HTML source is removed, at most one empty line in a row
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $lines = array_map(fn(string $line) => trim(preg_replace('/[ \t]+/', ' ', $line) ?? $line), explode("\n", $text));
    $text = implode("\n", $lines);
    $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

    return trim($text);
  }

}
