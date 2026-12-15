<?php

namespace Hubleto\App\Community\Auth\Services;

use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Provides public keys of the configured OAuth server, used by OAuthTokenValidator.
 *
 * Configuration (see the Api app, Controllers\Settings):
 *   - `api/oauth/issuer`: issuer of the tokens. Keys are read from its OIDC discovery document (`jwks_uri`).
 *   - `api/oauth/jwksUri`: optional, for servers without discovery.
 *   - `api/oauth/publicKeyPem`: optional, a static public key used instead of the JWKS (for OAuth servers that publish no JWKS).
 *
 * The JWKS is cached in config (`api/oauth/jwksCache`, `api/oauth/jwksFetchedAt`) for CACHE_TTL seconds. A token with an unknown
 * key id (key rotation) causes a re-fetch, but not more often than MIN_REFRESH_INTERVAL. The cache must be written before
 * AuthProvider::startActAs(), because config is read-only while acting.
 */
class OAuthJwksProvider extends \Hubleto\Erp\Core
{

  /** How long is the cached JWKS used, in seconds. */
  public const CACHE_TTL = 3600;

  /** Minimum time between two fetches of the JWKS, in seconds. Protects the OAuth server against floods of unknown key ids. */
  public const MIN_REFRESH_INTERVAL = 300;

  /** Timeout of outbound requests, in seconds. */
  public const HTTP_TIMEOUT = 5;

  /** Maximum size of a fetched document, in bytes. */
  public const MAX_RESPONSE_SIZE = 1048576;

  /**
   * Returns TRUE if OAuth is configured: the issuer or the static public key is set.
   *
   * @return bool
   */
  public function isConfigured(): bool
  {
    return
      $this->config()->getAsString('api/oauth/issuer') !== ''
      || $this->config()->getAsString('api/oauth/publicKeyPem') !== ''
    ;
  }

  /**
   * Returns the JWK for the key id. With a static public key, returns `['pem' => ...]` for any key id.
   *
   * @param string $kid Key id from the header of the token.
   *
   * @throws GeneralException If the JWKS can not be fetched.
   *
   * @return array|null The JWK, or NULL if not found.
   */
  public function findJwk(string $kid): ?array
  {
    $pem = $this->config()->getAsString('api/oauth/publicKeyPem');
    if ($pem !== '') {
      return ['pem' => $pem];
    }

    if ($kid === '') {
      return null;
    }

    $fetchedAt = $this->config()->getAsInteger('api/oauth/jwksFetchedAt');
    $keys = json_decode($this->config()->getAsString('api/oauth/jwksCache'), true);
    if (!is_array($keys)) $keys = [];

    $jwk = $this->findInKeySet($keys, $kid);

    $isExpired = time() - $fetchedAt > self::CACHE_TTL;
    $mayRefresh = time() - $fetchedAt > self::MIN_REFRESH_INTERVAL;

    if ($isExpired || ($jwk === null && $mayRefresh)) {
      try {
        $jwk = $this->findInKeySet($this->refresh(), $kid);
      } catch (\Throwable $e) {
        // the OAuth server is not available: the cached key (if any) is used until the next attempt
        $this->logger()->warning('Api OAuth: JWKS can not be fetched: ' . $e->getMessage());
        if ($jwk === null) throw $e;
      }
    }

    return $jwk;
  }

  /**
   * Fetches the JWKS from the OAuth server and stores it in the cache. The time of the attempt is stored
   * before the fetch, so a failing OAuth server is asked again only after MIN_REFRESH_INTERVAL (or CACHE_TTL).
   *
   * @throws GeneralException If the JWKS can not be fetched.
   *
   * @return array Keys of the JWKS.
   */
  public function refresh(): array
  {
    $this->config()->save('api/oauth/jwksFetchedAt', (string) time());

    $jwks = $this->fetchJson($this->getJwksUri());

    if (!isset($jwks['keys']) || !is_array($jwks['keys'])) {
      throw new GeneralException('JWKS has no keys.');
    }

    $this->config()->save('api/oauth/jwksCache', (string) json_encode($jwks['keys']));

    return $jwks['keys'];
  }

  /**
   * Deletes the cached JWKS, e.g. when the configuration changes.
   *
   * @return void
   */
  public function clearCache(): void
  {
    foreach (['api/oauth/jwksCache', 'api/oauth/jwksFetchedAt'] as $path) {
      $this->config()->delete($path);
      $this->config()->set($path, null); // delete() does not change the config loaded in this request
    }
  }

  /**
   * Returns the URI of the JWKS: `api/oauth/jwksUri`, or `jwks_uri` from the discovery document of the issuer.
   *
   * @throws GeneralException If neither is configured or the discovery fails.
   *
   * @return string
   */
  public function getJwksUri(): string
  {
    $jwksUri = $this->config()->getAsString('api/oauth/jwksUri');
    if ($jwksUri !== '') {
      return $jwksUri;
    }

    $issuer = $this->config()->getAsString('api/oauth/issuer');
    if ($issuer === '') {
      throw new GeneralException('Neither the issuer nor the JWKS URI is configured.');
    }

    $discovery = $this->fetchJson(rtrim($issuer, '/') . '/.well-known/openid-configuration');
    if (!is_string($discovery['jwks_uri'] ?? null) || $discovery['jwks_uri'] === '') {
      throw new GeneralException('Discovery document has no `jwks_uri`.');
    }

    return $discovery['jwks_uri'];
  }

  /**
   * Returns the signing RSA key with the key id from a key set.
   *
   * @param array $keys Keys of a JWKS.
   * @param string $kid Key id.
   *
   * @return array|null
   */
  protected function findInKeySet(array $keys, string $kid): ?array
  {
    foreach ($keys as $key) {
      if (
        is_array($key)
        && ($key['kid'] ?? null) === $kid
        && ($key['kty'] ?? null) === 'RSA'
        && ($key['use'] ?? 'sig') === 'sig'
      ) {
        return $key;
      }
    }

    return null;
  }

  /**
   * Fetches a JSON document over HTTPS (TLS verified, no redirects, with timeout and size limit).
   *
   * @param string $url
   *
   * @throws GeneralException If the URL is not HTTPS or the request fails.
   *
   * @return array
   */
  protected function fetchJson(string $url): array
  {
    if (!str_starts_with(strtolower($url), 'https://')) {
      throw new GeneralException('Only HTTPS URLs are allowed: ' . $url);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => false,
      CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2,
      CURLOPT_CONNECTTIMEOUT => self::HTTP_TIMEOUT,
      CURLOPT_TIMEOUT => self::HTTP_TIMEOUT,
      CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);

    if (!is_string($response) || $httpCode !== 200) {
      throw new GeneralException('Request to ' . $url . ' failed (HTTP ' . $httpCode . '): ' . $error);
    }

    if (strlen($response) > self::MAX_RESPONSE_SIZE) {
      throw new GeneralException('Response of ' . $url . ' is too large.');
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
      throw new GeneralException('Response of ' . $url . ' is not a JSON object.');
    }

    return $data;
  }

}
