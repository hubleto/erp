<?php

namespace Hubleto\App\Community\Api\Services;

/**
 * CSRF protection of the Api app:
 *   - the settings form (Controllers\Settings): a random token is stored in the session once and rendered as a hidden input.
 *     A form submission is accepted only with this token;
 *   - JSON endpoints used by the UI (Controllers\TestKey, Controllers\KeySecret): only JSON POST requests are accepted.
 */
class Csrf extends \Hubleto\Erp\Core
{

  /** Path of the token in the session. */
  public const SESSION_PATH = 'apiCsrfToken';

  /**
   * Returns the CSRF token of the session. Creates it, if it does not exist yet.
   *
   * @return string
   */
  public function getToken(): string
  {
    $token = $this->sessionManager()->get(self::SESSION_PATH);

    if (!is_string($token) || $token === '') {
      $token = bin2hex(random_bytes(32));
      $this->sessionManager()->set(self::SESSION_PATH, $token);
    }

    return $token;
  }

  /**
   * Returns TRUE if the token matches the CSRF token of the session.
   *
   * @param string $token Token sent with the form.
   *
   * @return bool
   */
  public function verify(string $token): bool
  {
    $expected = $this->sessionManager()->get(self::SESSION_PATH);
    return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
  }

  /**
   * Returns TRUE if the request is a POST with a JSON body. Protects JSON endpoints used by the UI (e.g. Controllers\TestKey):
   * a cross-site HTML form can not send JSON, and a cross-site script can not send it without a CORS preflight.
   *
   * @return bool
   */
  public function isJsonPost(): bool
  {
    return
      ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
      && str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')
    ;
  }

}
