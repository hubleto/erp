<?php

namespace Hubleto\App\Community\Api\Services;

/**
 * API keys: generation, hashing and the prefix shown in the UI.
 *
 * Only the hash of a key is stored (`api_keys.key_hash`). The key itself is shown once, right after it is generated.
 * A key has 256 random bits, so a fast hash (SHA-256) is enough: a key can not be guessed from its hash.
 */
class KeyGenerator extends \Hubleto\Erp\Core
{

  /** Prefix of generated keys. Helps to recognize Hubleto API keys, e.g. by secret scanners. */
  public const PREFIX = 'hbl_';

  /** Length of the prefix of a key shown in the UI (`api_keys.key_prefix`). */
  public const DISPLAYED_PREFIX_LENGTH = 12;

  /**
   * Generates a new key.
   *
   * @return array{key: string, hash: string, prefix: string} The key (show it once), its hash and its displayed prefix (store them).
   */
  public function generate(): array
  {
    $key = self::PREFIX . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

    return [
      'key' => $key,
      'hash' => $this->hash($key),
      'prefix' => $this->getDisplayedPrefix($key),
    ];
  }

  /**
   * Returns the hash of a key, as stored in `api_keys.key_hash`.
   *
   * @param string $key
   *
   * @return string
   */
  public function hash(string $key): string
  {
    return hash('sha256', $key);
  }

  /**
   * Returns the beginning of a key, shown in the UI to recognize the key.
   *
   * @param string $key
   *
   * @return string
   */
  public function getDisplayedPrefix(string $key): string
  {
    return substr($key, 0, self::DISPLAYED_PREFIX_LENGTH);
  }

}
