<?php declare(strict_types=1);

namespace Hubleto\Erp\Services;

/**
 * Numbering of documents (invoices, accounting transactions, bank statements, ...) by a pattern.
 *
 * Pattern tokens (the same syntax as the numbering pattern of invoicing profiles):
 *   YYYY - 4-digit year, YY - 2-digit year, MM - month, DD - day,
 *   N... - the sequence number, padded to the number of N's (e.g. NNNN → 0042),
 *   custom placeholders given in $placeholders (e.g. ['T' => 'INV'] for the invoice type prefix).
 * All other characters are copied as they are. Values of tokens are never re-processed, so a prefix
 * like 'INV' is not damaged by the N token.
 *
 * Usage:
 *   /** @var \Hubleto\Erp\Services\DocumentNumbering $numbering *\/
 *   $numbering = $this->getService(\Hubleto\Erp\Services\DocumentNumbering::class);
 *   $numbering->format('T/YYYY/NNNN', 42, '2026-05-01', ['T' => 'INV']);  // 'INV/2026/0042'
 *   $next = $numbering->reserveNumber($mSeries, $idSeries);                  // atomic counter
 */
class DocumentNumbering extends \Hubleto\Erp\Core
{

  /**
   * Builds the regular expression matching tokens of a pattern.
   *
   * @param array $placeholders
   *
   * @return string
   */
  protected function getTokenRegex(array $placeholders): string
  {
    $custom = array_keys($placeholders);
    usort($custom, fn($a, $b) => strlen($b) - strlen($a));
    $custom = array_map(fn($p) => preg_quote((string) $p, '/'), $custom);

    return '/' . join('|', array_merge($custom, ['YYYY', 'YY', 'MM', 'DD', 'N+'])) . '/';
  }

  /**
   * Formats a document number.
   *
   * @param string $pattern E.g. 'YYYY/NNNN'. An empty pattern gives just the number.
   * @param int $number Sequence number.
   * @param string $date Date of the document (Y-m-d), used for the date tokens.
   * @param array $placeholders Custom tokens and their values.
   *
   * @return string
   */
  public function format(string $pattern, int $number, string $date = '', array $placeholders = []): string
  {
    if ($pattern === '') return (string) $number;

    $timestamp = strtotime($date === '' ? date('Y-m-d') : $date);
    if ($timestamp === false) $timestamp = time();

    return (string) preg_replace_callback(
      $this->getTokenRegex($placeholders),
      function ($match) use ($number, $timestamp, $placeholders) {
        $token = $match[0];
        if (array_key_exists($token, $placeholders)) return (string) $placeholders[$token];
        switch ($token) {
          case 'YYYY': return date('Y', $timestamp);
          case 'YY': return date('y', $timestamp);
          case 'MM': return date('m', $timestamp);
          case 'DD': return date('d', $timestamp);
          default: return str_pad((string) $number, strlen($token), '0', STR_PAD_LEFT);
        }
      },
      $pattern
    );
  }

  /**
   * Extracts the sequence number from a formatted document number.
   *
   * @param string $pattern The pattern the number was formatted with.
   * @param string $formatted The document number.
   * @param array $placeholders Custom tokens (their values may be anything when matching).
   *
   * @return int|null Null if the number does not match the pattern.
   */
  public function extractNumber(string $pattern, string $formatted, array $placeholders = []): ?int
  {
    if ($pattern === '') return ctype_digit($formatted) ? (int) $formatted : null;

    $regex = '';
    $offset = 0;
    preg_match_all($this->getTokenRegex($placeholders), $pattern, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[0] as [$token, $position]) {
      $regex .= preg_quote(substr($pattern, $offset, $position - $offset), '/');
      if (array_key_exists($token, $placeholders)) $regex .= '.*?';
      elseif ($token == 'YYYY') $regex .= '\d{4}';
      elseif (in_array($token, ['YY', 'MM', 'DD'])) $regex .= '\d{2}';
      else $regex .= '(?<n>\d+)';
      $offset = $position + strlen($token);
    }
    $regex .= preg_quote(substr($pattern, $offset), '/');

    if (preg_match('/^' . $regex . '$/', $formatted, $m) && isset($m['n'])) return (int) $m['n'];
    return null;
  }

  /**
   * Next sequence number computed from already existing document numbers: the highest number matching the pattern + 1.
   * Use it where no counter is stored (e.g. invoices). The caller limits the query to the numbering period (e.g. the year).
   *
   * @param mixed $query Eloquent query of the documents.
   * @param string $column Column with the document number.
   * @param string $pattern
   * @param array $placeholders
   *
   * @return int
   */
  public function nextNumberFromExisting(mixed $query, string $column, string $pattern, array $placeholders = []): int
  {
    $max = 0;
    foreach ($query->pluck($column) as $existing) {
      $n = $this->extractNumber($pattern, (string) $existing, $placeholders);
      if ($n !== null) $max = max($max, $n);
    }
    return $max + 1;
  }

  /**
   * Atomically takes the next number from a counter column of a record (e.g. a number series)
   * and increments the counter. Safe against concurrent requests (row lock in a DB transaction).
   *
   * @param \Hubleto\Framework\Model $model Model of the record holding the counter.
   * @param int $id Id of the record.
   * @param string $column Counter column, contains the number to be used next.
   *
   * @throws \Exception If the record does not exist.
   *
   * @return int The reserved number.
   */
  public function reserveNumber(\Hubleto\Framework\Model $model, int $id, string $column = 'next_number'): int
  {
    return $model->record->getConnection()->transaction(function () use ($model, $id, $column) {
      $row = $model->record->newQuery()->where('id', $id)->lockForUpdate()->first();
      if (!$row) throw new \Exception('Record with the number counter was not found.');

      $number = max(1, (int) $row->{$column});
      $model->record->newQuery()->where('id', $id)->update([$column => $number + 1]);

      return $number;
    });
  }

}
