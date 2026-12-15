<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Models\Key;
use Hubleto\App\Community\Auth\Services\OAuthJwksProvider;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Test of an API key from the "Test" tab of the key form (route `api/keys/{id}/test`), for administrators only.
 * Runs the same steps as `api/call` after the authentication of the key: validation of the target controller,
 * permissions of the key, and the target controller on behalf of the user of the key.
 * Skipped: the API key itself (enabled, validity), OAuth, and IP lists. The usage is not logged.
 * The response has always HTTP status 200. The status of a real call is in `httpStatus`.
 */
class TestKey extends Call
{
  public bool $requiresAuthenticatedUser = true;

  /**
   * Restricts the controller to administrators (see Loader::ADMIN_ONLY_PERMISSION).
   */
  public function __construct()
  {
    parent::__construct();
    $this->permission = \Hubleto\App\Community\Api\Loader::ADMIN_ONLY_PERMISSION;
  }

  /**
   * Runs the test and returns the response that a real call would get.
   *
   * @return array{status: string, httpStatus: int, response: array, oauthConfigured: bool}
   */
  public function renderJson(): array
  {
    // A cross-site HTML form can not send JSON, and a cross-site script can not send it without a CORS preflight.
    if (!str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
      http_response_code(400);
      return ['status' => 'error', 'error' => 'The test must be sent as JSON.'];
    }

    $httpStatus = 200;

    try {
      $router = $this->router();

      $keyRecord = $this->getModel(Key::class)->record->find($router->urlParamAsInteger('recordId'));
      if ($keyRecord === null) {
        throw new GeneralException('Invalid API key.', 401);
      }

      $response = $this->execute([
        'key' => $keyRecord,
        'app' => trim($router->urlParamAsString('app'), '\\'),
        'controller' => trim($router->urlParamAsString('controller'), '\\'),
        'vars' => $this->parseVars($router->getUrlParams()['vars'] ?? null),
      ]);
    } catch (\Throwable $e) {
      if ($e instanceof GeneralException && in_array($e->getCode(), self::REJECTION_STATUS_CODES, true)) {
        $httpStatus = $e->getCode();
        $response = ['status' => 'error', 'error' => $e->getMessage()];
      } else {
        $this->logger()->error('Api key test failed: ' . $e->getMessage());
        $httpStatus = 500;
        $response = ['status' => 'error', 'error' => $e->getMessage()];
      }
    }

    // the target controller may set an error status, the status of the test is always 200
    $httpStatus = $httpStatus === 200 ? (int) http_response_code() : $httpStatus;
    http_response_code(200);

    return [
      'status' => 'success',
      'httpStatus' => $httpStatus,
      'response' => $response,
      'oauthConfigured' => $this->getService(OAuthJwksProvider::class)->isConfigured(),
    ];
  }

}
