<?php declare(strict_types=1);

use Hubleto\App\Community\Auth\Services\OAuthTokenValidator;
use Hubleto\Framework\Exceptions\GeneralException;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the JWT validation used by `api/call` when OAuth is configured. Uses an RSA key pair generated in the test.
 */
final class OAuthTokenValidatorTest extends TestCase
{
  private static \OpenSSLAsymmetricKey $privateKey;
  private static array $jwk;
  private static string $publicKeyPem;

  private OAuthTokenValidator $validator;

  /**
   * Generates the RSA key pair used by all tests.
   *
   * @return void
   */
  public static function setUpBeforeClass(): void
  {
    $privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    self::assertNotFalse($privateKey, 'RSA key pair can not be generated: ' . openssl_error_string());
    self::$privateKey = $privateKey;

    $details = openssl_pkey_get_details($privateKey);
    self::$publicKeyPem = $details['key'];
    self::$jwk = [
      'kty' => 'RSA',
      'use' => 'sig',
      'alg' => 'RS256',
      'kid' => 'test-key',
      'n' => self::base64UrlEncode($details['rsa']['n']),
      'e' => self::base64UrlEncode($details['rsa']['e']),
    ];
  }

  /**
   * @return void
   */
  protected function setUp(): void
  {
    $this->validator = new OAuthTokenValidator();
  }

  /**
   * @param string $value
   *
   * @return string
   */
  private static function base64UrlEncode(string $value): string
  {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
  }

  /**
   * Builds a token signed with the test private key (RS256), or with the given signature.
   *
   * @param array $header
   * @param array $claims
   * @param string|null $signature Raw signature. NULL: signed with the test private key.
   *
   * @return string
   */
  private function buildToken(array $header, array $claims, ?string $signature = null): string
  {
    $signingInput = self::base64UrlEncode((string) json_encode($header)) . '.' . self::base64UrlEncode((string) json_encode($claims));
    if ($signature === null) {
      openssl_sign($signingInput, $signature, self::$privateKey, OPENSSL_ALGO_SHA256);
    }
    return $signingInput . '.' . self::base64UrlEncode($signature);
  }

  /**
   * @return array
   */
  private function validClaims(): array
  {
    return ['iss' => 'https://auth.example.com', 'aud' => 'hubleto', 'exp' => time() + 300, 'iat' => time(), 'client_id' => 'eshop', 'scope' => 'read write'];
  }

  /**
   * @return callable
   */
  private function jwkResolver(): callable
  {
    return fn(string $kid) => $kid === self::$jwk['kid'] ? self::$jwk : null;
  }

  /**
   * Asserts that verifying and checking the token fails.
   *
   * @param string $token
   *
   * @return void
   */
  private function assertRejected(string $token): void
  {
    try {
      $claims = $this->validator->verifySignature($token, $this->jwkResolver());
      $this->validator->checkClaims($claims, 'https://auth.example.com', 'hubleto', time());
    } catch (GeneralException $e) {
      $this->assertSame(401, $e->getCode());
      return;
    }
    $this->fail('Token was accepted.');
  }

  public function testValidTokenIsAccepted(): void
  {
    $token = $this->buildToken(['alg' => 'RS256', 'kid' => 'test-key', 'typ' => 'JWT'], $this->validClaims());
    $claims = $this->validator->verifySignature($token, $this->jwkResolver());
    $this->validator->checkClaims($claims, 'https://auth.example.com', 'hubleto', time());
    $this->assertSame('eshop', $claims['client_id']);
  }

  public function testValidTokenIsAcceptedWithPemKey(): void
  {
    $token = $this->buildToken(['alg' => 'RS256'], $this->validClaims());
    $claims = $this->validator->verifySignature($token, fn(string $kid) => ['pem' => self::$publicKeyPem]);
    $this->assertSame('hubleto', $claims['aud']);
  }

  public function testValidTokenIsAcceptedWithX5cKey(): void
  {
    $csr = openssl_csr_new(['commonName' => 'test'], self::$privateKey);
    $certificate = openssl_csr_sign($csr, null, self::$privateKey, 1);
    openssl_x509_export($certificate, $certificatePem);
    $der = base64_decode(preg_replace('/-----[A-Z ]+-----|\s/', '', $certificatePem));

    $token = $this->buildToken(['alg' => 'RS256', 'kid' => 'cert-key'], $this->validClaims());
    $claims = $this->validator->verifySignature($token, fn(string $kid) => ['kty' => 'RSA', 'kid' => 'cert-key', 'x5c' => [base64_encode($der)]]);
    $this->assertSame('eshop', $claims['client_id']);
  }

  public function testTamperedPayloadIsRejected(): void
  {
    $token = $this->buildToken(['alg' => 'RS256', 'kid' => 'test-key'], $this->validClaims());
    [$header, , $signature] = explode('.', $token);
    $tamperedClaims = array_merge($this->validClaims(), ['client_id' => 'attacker']);
    $this->assertRejected($header . '.' . self::base64UrlEncode((string) json_encode($tamperedClaims)) . '.' . $signature);
  }

  public function testAlgNoneIsRejected(): void
  {
    $this->assertRejected($this->buildToken(['alg' => 'none', 'kid' => 'test-key'], $this->validClaims(), ''));
  }

  public function testHs256SignedWithPublicKeyIsRejected(): void
  {
    $header = ['alg' => 'HS256', 'kid' => 'test-key'];
    $signingInput = self::base64UrlEncode((string) json_encode($header)) . '.' . self::base64UrlEncode((string) json_encode($this->validClaims()));
    $this->assertRejected($this->buildToken($header, $this->validClaims(), hash_hmac('sha256', $signingInput, self::$publicKeyPem, true)));
  }

  public function testAlgorithmNotMatchingTheKeyIsRejected(): void
  {
    $header = ['alg' => 'RS512', 'kid' => 'test-key'];
    $signingInput = self::base64UrlEncode((string) json_encode($header)) . '.' . self::base64UrlEncode((string) json_encode($this->validClaims()));
    openssl_sign($signingInput, $signature, self::$privateKey, OPENSSL_ALGO_SHA512);
    $this->assertRejected($this->buildToken($header, $this->validClaims(), $signature));
  }

  public function testUnknownKidIsRejected(): void
  {
    $this->assertRejected($this->buildToken(['alg' => 'RS256', 'kid' => 'other-key'], $this->validClaims()));
  }

  public function testWrongIssuerIsRejected(): void
  {
    $this->assertRejected($this->buildToken(['alg' => 'RS256', 'kid' => 'test-key'], array_merge($this->validClaims(), ['iss' => 'https://evil.example.com'])));
  }

  public function testWrongAudienceIsRejected(): void
  {
    $this->assertRejected($this->buildToken(['alg' => 'RS256', 'kid' => 'test-key'], array_merge($this->validClaims(), ['aud' => ['other']])));
  }

  public function testExpiredTokenIsRejected(): void
  {
    $this->assertRejected($this->buildToken(['alg' => 'RS256', 'kid' => 'test-key'], array_merge($this->validClaims(), ['exp' => time() - 120])));
  }

  public function testTokenWithoutExpirationIsRejected(): void
  {
    $claims = $this->validClaims();
    unset($claims['exp']);
    $this->assertRejected($this->buildToken(['alg' => 'RS256', 'kid' => 'test-key'], $claims));
  }

  public function testTokenNotValidYetIsRejected(): void
  {
    $this->assertRejected($this->buildToken(['alg' => 'RS256', 'kid' => 'test-key'], array_merge($this->validClaims(), ['nbf' => time() + 600])));
  }

  public function testMalformedTokensAreRejected(): void
  {
    $this->assertRejected('abc');
    $this->assertRejected('a.b.c.d');
    $this->assertRejected('a+b.c.d');
    $this->assertRejected(str_repeat('a', OAuthTokenValidator::MAX_TOKEN_LENGTH + 1));
  }

  public function testGetClientId(): void
  {
    $this->assertSame('a', $this->validator->getClientId(['client_id' => 'a', 'azp' => 'b', 'aud' => 'c']));
    $this->assertSame('b', $this->validator->getClientId(['azp' => 'b', 'aud' => 'c']));
    $this->assertSame('c', $this->validator->getClientId(['aud' => ['c']]));
    $this->assertSame('', $this->validator->getClientId(['aud' => ['c', 'd']]));
    $this->assertSame('', $this->validator->getClientId([]));
  }

  public function testHasScope(): void
  {
    $this->assertTrue($this->validator->hasScope(['scope' => 'read write'], 'write'));
    $this->assertTrue($this->validator->hasScope(['scp' => ['read', 'write']], 'read'));
    $this->assertFalse($this->validator->hasScope(['scope' => 'read write'], 'rea'));
    $this->assertFalse($this->validator->hasScope([], 'read'));
  }
}
