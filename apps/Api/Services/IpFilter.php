<?php

namespace Hubleto\App\Community\Api\Services;

/**
 * IP whitelists and blacklists of the Api app: app-wide (config `api/ipWhitelist`, `api/ipBlacklist`, see Controllers\Settings)
 * and per API key (`ip_address_whitelist`, `ip_address_blacklist`).
 *
 * A list is a text with entries separated by commas, semicolons, spaces or new lines. An entry is an IP address (IPv4 or IPv6)
 * or a CIDR range (e.g. `10.0.0.0/8`, `2001:db8::/32`). Text after `#` up to the end of the line is a comment.
 * The blacklist wins over the whitelist. An empty whitelist allows all addresses.
 *
 * There is no proxy in front of Hubleto, so the client IP is `$_SERVER['REMOTE_ADDR']`.
 */
class IpFilter extends \Hubleto\Erp\Core
{

  /**
   * Parses a list of entries.
   *
   * @param string $text The list.
   *
   * @return array<int, string> Entries (not validated, see getInvalidEntries()).
   */
  public function parseList(string $text): array
  {
    $entries = [];

    foreach (preg_split('/\R/', $text) as $line) {
      $line = preg_replace('/#.*$/', '', $line);
      foreach (preg_split('/[\s,;]+/', (string) $line) as $entry) {
        if ($entry !== '') $entries[] = $entry;
      }
    }

    return $entries;
  }

  /**
   * Returns the entries of a list that are not a valid IP address or CIDR range.
   *
   * @param string $text The list.
   *
   * @return array<int, string>
   */
  public function getInvalidEntries(string $text): array
  {
    return array_values(array_filter($this->parseList($text), fn(string $entry) => !$this->isValidEntry($entry)));
  }

  /**
   * Returns TRUE if the entry is a valid IP address or CIDR range.
   *
   * @param string $entry
   *
   * @return bool
   */
  public function isValidEntry(string $entry): bool
  {
    return $this->parseEntry($entry) !== null;
  }

  /**
   * Returns TRUE if the IP address is in the CIDR range (or equals the IP address, if the entry has no prefix length).
   *
   * @param string $ip IP address.
   * @param string $cidr CIDR range or IP address.
   *
   * @return bool
   */
  public function isInCidr(string $ip, string $cidr): bool
  {
    $range = $this->parseEntry($cidr);
    $address = $this->toBinary($ip);

    if ($range === null || $address === null || strlen($address) !== strlen($range['network'])) {
      return false;
    }

    $fullBytes = intdiv($range['prefixLength'], 8);
    $remainingBits = $range['prefixLength'] % 8;

    if (substr($address, 0, $fullBytes) !== substr($range['network'], 0, $fullBytes)) {
      return false;
    }

    if ($remainingBits === 0) {
      return true;
    }

    $mask = (0xff << (8 - $remainingBits)) & 0xff;
    return (ord($address[$fullBytes]) & $mask) === (ord($range['network'][$fullBytes]) & $mask);
  }

  /**
   * Returns TRUE if the IP address matches an entry of the list.
   *
   * @param string $ip IP address.
   * @param array<int, string> $list Entries, see parseList().
   *
   * @return bool
   */
  public function matchesList(string $ip, array $list): bool
  {
    foreach ($list as $entry) {
      if ($this->isInCidr($ip, $entry)) return true;
    }

    return false;
  }

  /**
   * Returns TRUE if the IP address is allowed: it is not in the blacklist, and it is in the whitelist (if the whitelist is not empty).
   *
   * @param string $ip IP address.
   * @param string $whitelist The whitelist (text, see parseList()).
   * @param string $blacklist The blacklist (text, see parseList()).
   *
   * @return bool
   */
  public function isAllowed(string $ip, string $whitelist, string $blacklist): bool
  {
    if ($this->matchesList($ip, $this->parseList($blacklist))) {
      return false;
    }

    $whitelistEntries = $this->parseList($whitelist);
    return count($whitelistEntries) === 0 || $this->matchesList($ip, $whitelistEntries);
  }

  /**
   * Parses an IP address or CIDR range.
   *
   * @param string $entry
   *
   * @return array{network: string, prefixLength: int}|null Binary network address and prefix length, NULL if the entry is not valid.
   */
  protected function parseEntry(string $entry): ?array
  {
    $parts = explode('/', $entry);
    if (count($parts) > 2) return null;

    $network = $this->toBinary($parts[0]);
    if ($network === null) return null;

    $maxPrefixLength = strlen($network) * 8;

    if (count($parts) === 1) {
      $prefixLength = $maxPrefixLength;
    } elseif (preg_match('/^\d{1,3}$/', $parts[1]) && (int) $parts[1] <= $maxPrefixLength) {
      $prefixLength = (int) $parts[1];
    } else {
      return null;
    }

    return ['network' => $network, 'prefixLength' => $prefixLength];
  }

  /**
   * Converts an IP address to its binary form. IPv4-mapped IPv6 addresses (`::ffff:192.0.2.1`) are converted to IPv4.
   *
   * @param string $ip
   *
   * @return string|null 4 bytes (IPv4) or 16 bytes (IPv6), NULL if the address is not valid.
   */
  protected function toBinary(string $ip): ?string
  {
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) return null;

    $binary = inet_pton($ip);
    if ($binary === false) return null;

    if (strlen($binary) === 16 && str_starts_with($binary, str_repeat("\x00", 10) . "\xff\xff")) {
      $binary = substr($binary, 12);
    }

    return $binary;
  }

}
