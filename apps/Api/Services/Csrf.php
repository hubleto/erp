<?php

namespace Hubleto\App\Community\Api\Services;

/**
 * CSRF protection of the settings forms of the Api app (e.g. Controllers\OAuth): a random token is stored
 * in the session once and rendered as a hidden input. A form submission is accepted only with this token.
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

}
