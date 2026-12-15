<?php

namespace Hubleto\App\Community\Auth\Services;

use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Validates OAuth access tokens (JWT), e.g. those sent by callers of `api/call` (Api app), locally and without any library:
 * the signature is checked with the `openssl` extension, using public keys of the configured OAuth server
 * (see OAuthJwksProvider), then the claims are checked.
 *
 * Only RS256, RS384 and RS512 are supported. `none`, `HS*` and other algorithms are rejected.
 * All methods throw GeneralException with a detailed message. The message is meant for the log, not for the caller.
 */
class OAuthTokenValidator extends \Hubleto\Erp\Core
{

  /** Supported algorithms and their openssl digests. */
  public const ALGORITHMS = [
    'RS256' => OPENSSL_ALGO_SHA256,
    'RS384' => OPENSSL_ALGO_SHA384,
    'RS512' => OPENSSL_ALGO_SHA512,
  ];

  /** Maximum length of a token, in bytes. */
  public const MAX_TOKEN_LENGTH = 8192;

  /** Allowed clock difference between Hubleto and the OAuth server, in seconds. */
  public const LEEWAY = 60;

  /**
   * Validates the token with the configured OAuth server (see OAuthJwksProvider) and the configured
   * issuer (`api/oauth/issuer`) and audience (`api/oauth/audience`, default: `accountUid`).
   *
   * @param string $jwt The access token.
   *
   * @throws GeneralException If the token is not valid.
   *
   * @return array Claims of the token.
   */
  public function validate(string $jwt): array
  {
    /** @var OAuthJwksProvider */
    $jwksProvider = $this->getService(OAuthJwksProvider::class);

    $claims = $this->verifySignature($jwt, fn(string $kid) => $jwksProvider->findJwk($kid));

    $this->checkClaims(
      $claims,
      $this->config()->getAsString('api/oauth/issuer'),
      $this->config()->getAsString('api/oauth/audience', $this->config()->getAsString('accountUid')),
      time()
    );

    return $claims;
  }

  /**
   * Parses the token and verifies its signature.
   *
   * @param string $jwt The access token.
   * @param callable $findJwk Returns the JWK (array) for a key id (`kid` of the token, '' if not set), or NULL if not found.
   *   The JWK may be `['pem' => '...']` for a public key given in PEM format.
   *
   * @throws GeneralException If the token is malformed, uses a not supported algorithm, the key is not found or the signature is not valid.
   *
   * @return array Claims of the token (not checked yet, see checkClaims()).
   */
  public function verifySignature(string $jwt, callable $findJwk): array
  {
    if (strlen($jwt) > self::MAX_TOKEN_LENGTH) {
      throw new GeneralException('Token is too long.', 401);
    }

    $segments = explode('.', $jwt);
    if (count($segments) !== 3) {
      throw new GeneralException('Token must have three segments.', 401);
    }

    [$headerB64, $payloadB64, $signatureB64] = $segments;

    $header = json_decode($this->base64UrlDecode($headerB64), true);
    $claims = json_decode($this->base64UrlDecode($payloadB64), true);
    $signature = $this->base64UrlDecode($signatureB64);

    if (!is_array($header) || !is_array($claims)) {
      throw new GeneralException('Header or payload of the token is not a JSON object.', 401);
    }

    $alg = (string) ($header['alg'] ?? '');
    if (!isset(self::ALGORITHMS[$alg])) {
      throw new GeneralException('Algorithm `' . $alg . '` is not supported.', 401);
    }

    $kid = (string) ($header['kid'] ?? '');
    $jwk = $findJwk($kid);
    if (!is_array($jwk)) {
      throw new GeneralException('Key `' . $kid . '` was not found.', 401);
    }

    if (isset($jwk['alg']) && $jwk['alg'] !== $alg) {
      throw new GeneralException('Algorithm of the token does not match the algorithm of the key.', 401);
    }

    $publicKey = $this->getPublicKey($jwk);

    if (openssl_verify($headerB64 . '.' . $payloadB64, $signature, $publicKey, self::ALGORITHMS[$alg]) !== 1) {
      throw new GeneralException('Signature of the token is not valid.', 401);
    }

    return $claims;
  }

  /**
   * Checks the claims of a token with a verified signature.
   *
   * @param array $claims Claims of the token.
   * @param string $issuer Expected `iss`. Not checked if empty.
   * @param string $audience Expected `aud` (or one of them). Not checked if empty.
   * @param int $now Current time (unix timestamp).
   *
   * @throws GeneralException If a claim is not valid.
   *
   * @return void
   */
  public function checkClaims(array $claims, string $issuer, string $audience, int $now): void
  {
    if (!isset($claims['exp']) || !is_numeric($claims['exp'])) {
      throw new GeneralException('Token has no expiration.', 401);
    }

    if ($now - self::LEEWAY >= (int) $claims['exp']) {
      throw new GeneralException('Token has expired.', 401);
    }

    if (isset($claims['nbf']) && (!is_numeric($claims['nbf']) || $now + self::LEEWAY < (int) $claims['nbf'])) {
      throw new GeneralException('Token is not valid yet.', 401);
    }

    if (isset($claims['iat']) && (!is_numeric($claims['iat']) || $now + self::LEEWAY < (int) $claims['iat'])) {
      throw new GeneralException('Token is issued in the future.', 401);
    }

    if ($issuer !== '' && ($claims['iss'] ?? null) !== $issuer) {
      throw new GeneralException('Issuer of the token is not valid.', 401);
    }

    if ($audience !== '' && !in_array($audience, (array) ($claims['aud'] ?? []), true)) {
      throw new GeneralException('Audience of the token is not valid.', 401);
    }
  }

  /**
   * Returns the client id of the token: claim `client_id` (RFC 9068), `azp` (e.g. Keycloak)
   * or `aud` with one value (e.g. league/oauth2-server), in this order.
   *
   * @param array $claims Claims of the token.
   *
   * @return string Client id, or '' if the token has none.
   */
  public function getClientId(array $claims): string
  {
    if (is_string($claims['client_id'] ?? null)) return $claims['client_id'];
    if (is_string($claims['azp'] ?? null)) return $claims['azp'];

    $aud = (array) ($claims['aud'] ?? []);
    return count($aud) === 1 && is_string(reset($aud)) ? reset($aud) : '';
  }

  /**
   * Returns TRUE if the token has the scope: claim `scope` (space-separated, RFC 9068) or `scp` (string or array, e.g. Entra ID).
   *
   * @param array $claims Claims of the token.
   * @param string $scope The required scope.
   *
   * @return bool
   */
  public function hasScope(array $claims, string $scope): bool
  {
    $scopes = [];
    foreach (['scope', 'scp'] as $claim) {
      $value = $claims[$claim] ?? [];
      $scopes = array_merge($scopes, is_string($value) ? explode(' ', $value) : (array) $value);
    }

    return in_array($scope, $scopes, true);
  }

  /**
   * Returns the RSA public key of a JWK: from `pem`, from the certificate in `x5c`, or from the modulus `n` and exponent `e`.
   *
   * @param array $jwk The JWK.
   *
   * @throws GeneralException If the key can not be read or is not an RSA key.
   *
   * @return \OpenSSLAsymmetricKey
   */
  public function getPublicKey(array $jwk): \OpenSSLAsymmetricKey
  {
    if (isset($jwk['pem'])) {
      $pem = (string) $jwk['pem'];
    } elseif (isset($jwk['x5c'][0])) {
      $pem = "-----BEGIN CERTIFICATE-----\n" . chunk_split((string) $jwk['x5c'][0], 64, "\n") . "-----END CERTIFICATE-----\n";
    } elseif (isset($jwk['n'], $jwk['e'])) {
      $pem = $this->buildRsaPublicKeyPem($this->base64UrlDecode((string) $jwk['n']), $this->base64UrlDecode((string) $jwk['e']));
    } else {
      throw new GeneralException('Key has no public key data.', 401);
    }

    $publicKey = openssl_pkey_get_public($pem);
    if ($publicKey === false) {
      throw new GeneralException('Public key can not be read.', 401);
    }

    $details = openssl_pkey_get_details($publicKey);
    if (($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA) {
      throw new GeneralException('Public key is not an RSA key.', 401);
    }

    return $publicKey;
  }

  /**
   * Decodes a base64url string strictly (RFC 7515, no padding needed).
   *
   * @param string $value
   *
   * @throws GeneralException If the value is not valid base64url.
   *
   * @return string
   */
  protected function base64UrlDecode(string $value): string
  {
    $decoded = base64_decode(strtr($value, '-_', '+/'), true);
    if ($decoded === false || preg_match('/[^A-Za-z0-9\-_]/', $value)) {
      throw new GeneralException('Value is not valid base64url.', 401);
    }

    return $decoded;
  }

  /**
   * Builds a PEM public key (DER SubjectPublicKeyInfo) from the modulus and exponent of an RSA key.
   *
   * @param string $modulus Modulus, unsigned big-endian bytes.
   * @param string $exponent Exponent, unsigned big-endian bytes.
   *
   * @return string
   */
  protected function buildRsaPublicKeyPem(string $modulus, string $exponent): string
  {
    $rsaPublicKey = $this->derSequence($this->derInteger($modulus) . $this->derInteger($exponent));

    // AlgorithmIdentifier: OID 1.2.840.113549.1.1.1 (rsaEncryption), NULL parameters
    $algorithmIdentifier = hex2bin('300d06092a864886f70d0101010500');

    // subjectPublicKey: BIT STRING with no unused bits
    $bitString = "\x03" . $this->derLength(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;

    $der = $this->derSequence($algorithmIdentifier . $bitString);

    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
  }

  /**
   * Encodes an unsigned big-endian number as DER INTEGER.
   *
   * @param string $value
   *
   * @return string
   */
  protected function derInteger(string $value): string
  {
    $value = ltrim($value, "\x00");
    if ($value === '' || ord($value[0]) > 0x7f) $value = "\x00" . $value;
    return "\x02" . $this->derLength(strlen($value)) . $value;
  }

  /**
   * Encodes content as DER SEQUENCE.
   *
   * @param string $content
   *
   * @return string
   */
  protected function derSequence(string $content): string
  {
    return "\x30" . $this->derLength(strlen($content)) . $content;
  }

  /**
   * Encodes a DER length.
   *
   * @param int $length
   *
   * @return string
   */
  protected function derLength(int $length): string
  {
    if ($length < 0x80) return chr($length);
    $bytes = ltrim(pack('N', $length), "\x00");
    return chr(0x80 | strlen($bytes)) . $bytes;
  }

}
