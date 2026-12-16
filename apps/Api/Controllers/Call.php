<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Auth\Services\OAuthJwksProvider;
use Hubleto\App\Community\Auth\Services\OAuthTokenValidator;
use Hubleto\App\Community\Api\Services\OnBehalfOfUser;
use Hubleto\App\Community\Api\Services\RateLimiter;
use Hubleto\App\Community\Api\Services\Validator;
use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\App\Community\Api\Models\Usage;
use Hubleto\Framework\Exceptions\GeneralException;
use Hubleto\Framework\Exceptions\NotEnoughPermissionsException;

/**
 * Entry point for external systems that call Hubleto (`api/call`).
 *
 * How it works
 *   - Calls must use HTTPS. Plain HTTP can be allowed only for development (API > Settings, config `api/allowHttp`).
 *   - Calls are POST requests with a JSON body: `app`, `controller` and `vars` (parameters of the controller).
 *   - Only API controllers with REST access enabled (ApiController::$restAccessEnabled) can be called, see Validator::isApiController().
 *   - Every call needs an API key, sent in the header `X-Api-Key` (see Models\Key). Only the hash of the key is stored (Services\KeyGenerator).
 *   - The key decides which API controllers may be called (Models\Permission), from which IP addresses (IP lists of the key
 *     and app-wide IP lists in API > Settings), the user on behalf of whom the calls run (`id_on_behalf_of_user`): permissions and record-level restrictions of that user apply,
 *     and the company in which the calls run (`id_on_behalf_of_company`, replaces the active company of the user, see Services\OnBehalfOfUser).
 *   - Calls from a session of a signed-in user are refused. Use the "Test" tab of the key form instead (Controllers\TestKey).
 *   - Calls are logged in the usage log (Models\Usage), also refused ones. The log is used for the rate limit of the key
 *     and for the limit of failed authentications per IP address (Services\RateLimiter). Over a limit, the call gets HTTP status 429.
 *   - Each response has the header X-Request-Id, stored in the usage log. Error responses contain it as `requestId`.
 *   - `api/openapi` (Controllers\OpenApi) returns the OpenAPI 3.1 description of the API controllers the key may call, authenticated the same way.
 *
 * OAuth (optional, configured in API > Settings)
 *   Hubleto is NOT an OAuth server here, it does not issue tokens. It only validates tokens issued by another OAuth server
 *   (e.g. Keycloak, Entra ID, Auth0, Okta). In OAuth terms, Hubleto's API is a "resource server", not an "authorization server".
 *   1. The external system (e.g. an e-shop) is registered as a client on that OAuth server. Hubleto never sees its client secret.
 *   2. The external system gets an access token from that OAuth server (usually with the client credentials grant).
 *   3. The external system calls `api/call` with its API key and the header `Authorization: Bearer <access token>`.
 *   4. Hubleto validates the token locally, with no request to the OAuth server per call (Auth app, Services\OAuthTokenValidator):
 *      - the signature is checked with the public keys of the OAuth server (its JWKS, fetched once and cached for an hour,
 *        or a public key configured in the settings, see Services\OAuthJwksProvider);
 *      - then the issuer, audience and expiration are checked, and the client id and scope required by the key
 *        (`oauth_client_id`, `oauth_required_scope`), if set.
 *   The settings only say which OAuth server to trust: issuer, audience, and the JWKS URI or a static public key.
 *   If OAuth is not configured, calls are authenticated by the API key only.
 *
 * Example of a call (the header `Authorization` only if OAuth is configured):
 *   curl -X POST '{projectUrl}/api/call' \
 *     -H 'Content-Type: application/json' \
 *     -H 'X-Api-Key: {apiKey}' \
 *     -H 'Authorization: Bearer {accessToken}' \
 *     -d '{"app": "Hubleto\\App\\Community\\Projects", "controller": "GetMonthlyOverview", "vars": {"idProject": 1, "month": 12, "year": 2026}}'
 */
class Call extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $requiresAuthenticatedUser = false;

  /** HTTP status codes used for rejected calls. A GeneralException with one of these codes rejects the call. */
  public const REJECTION_STATUS_CODES = [400, 401, 403, 404, 405, 429];

  /** ID of this call, sent to the caller in the header X-Request-Id and stored in the usage log. */
  private string $requestId = '';

  /** Row of the usage log of this call. NULL until the call is logged (see validateCall()). Contains `id` once it is inserted. */
  private ?array $usage = null;

  /**
   * Validates the API call, runs the target API controller on behalf of the user of the API key and logs the usage.
   * Order of validations: method (405), HTTPS (403), signed-in session (400), app-wide IP lists (403), failed authentications of the IP address (429),
   * API key (401), IP lists of the key (401), OAuth token (401, only if configured), rate limit of the key (429), parameters (400),
   * app and controller (404), permissions of the key (403), user of the key (403), permissions of the user (403).
   * Calls refused by the first five validations are not logged, so they cost no database write.
   * Messages are in English only. Error details are returned only if the `api/debug` config is set.
   *
   * @return array
   */
  public function renderJson(): array
  {
    $debug = $this->config()->getAsBool('api/debug');
    $startedAt = microtime(true);

    $this->requestId = bin2hex(random_bytes(8));
    header('X-Request-Id: ' . $this->requestId);

    try {
      $call = $this->validateCall();
      $output = $this->execute($call);

      $httpStatus = (int) (http_response_code() ?: 200);
      $failed = ($output['status'] ?? '') == 'error';
      $usageStatus = $failed ? Usage::STATUS_ERROR : Usage::STATUS_SUCCESS;
      $error = $failed ? (string) ($output['message'] ?? $output['error'] ?? '') : '';
    } catch (\Throwable $e) {
      if ($e instanceof GeneralException && in_array($e->getCode(), self::REJECTION_STATUS_CODES, true)) {
        $httpStatus = (int) $e->getCode();
        $usageStatus = $httpStatus === 429 ? Usage::STATUS_RATE_LIMITED : Usage::STATUS_DENIED;
        $output = $this->errorResponse($httpStatus, $e->getMessage());
      } else {
        $httpStatus = 500;
        $usageStatus = Usage::STATUS_ERROR;
        $output = $this->internalErrorResponse($e, $debug);
      }
      $error = $e->getMessage();
    }

    if (!$debug) {
      unset($output['trace']);
    }

    // after the acting has stopped: the Usage model is read-only while acting
    $this->finishUsage($usageStatus, $httpStatus, $error, $startedAt);

    return $output;
  }

  /**
   * Authenticates the call (see authenticate()), then reads and validates its parameters.
   * Inserts the row of the usage log before the target controller runs, so running calls count for the rate limit.
   *
   * @throws GeneralException With the HTTP status code (see REJECTION_STATUS_CODES) if the call is rejected.
   *
   * @return array{key: KeyRecord, app: string, controller: string, vars: array}
   */
  protected function validateCall(): array
  {
    $router = $this->router();
    $app = trim($router->urlParamAsString('app'), '\\');
    $controller = trim($router->urlParamAsString('controller'), '\\');

    $keyRecord = $this->authenticate($app, $controller);

    // parameters only after the authentication: callers without a valid key always get 401, which counts as a failed authentication
    $vars = $this->parseVars($router->getUrlParams()['vars'] ?? null);

    if (empty($app) || empty($controller)) {
      throw new GeneralException('Missing app or controller.', 400);
    }

    $this->logPendingUsage();

    return [
      'key' => $keyRecord,
      'app' => $app,
      'controller' => $controller,
      'vars' => $vars,
    ];
  }

  /**
   * Validates the method, HTTPS, the IP address, the API key, the OAuth authentication and the rate limits. Used also by Controllers\OpenApi.
   * After the cheap checks (method, HTTPS, session, app-wide IP lists, failed authentications), the call is logged (see finishUsage()).
   *
   * @param string $app App to log in the usage log.
   * @param string $controller Controller to log in the usage log.
   *
   * @throws GeneralException With the HTTP status code (see REJECTION_STATUS_CODES) if the call is rejected.
   *
   * @return KeyRecord The authenticated API key.
   */
  protected function authenticate(string $app, string $controller): KeyRecord
  {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
      header('Allow: POST');
      throw new GeneralException('Only POST is allowed.', 405);
    }

    // the API key and the data would travel in plain text. Plain HTTP can be allowed only for development (API > Settings).
    if (!$this->env()->isHttps() && !$this->config()->getAsBool('api/allowHttp')) {
      throw new GeneralException('HTTPS is required.', 403);
    }

    // API calls run on behalf of the user of the API key, never in a session of a signed-in user
    if ($this->authProvider()->isUserInSession()) {
      throw new GeneralException('API calls can not be made from a signed-in session.', 400);
    }

    /** @var Validator */
    $validator = $this->getService(Validator::class);

    /** @var RateLimiter */
    $rateLimiter = $this->getService(RateLimiter::class);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $validator->validateGlobalIp($ip);
    $rateLimiter->checkFailedAuthentications($ip);

    // from here on, the call is logged

    // the key only from the header: keys in URLs or bodies end up in logs of web servers and proxies
    $key = trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? ''));

    $this->usage = [
      'id_key' => null,
      'app' => substr($app, 0, 255),
      'controller' => substr($controller, 0, 255),
      'used_on' => date('Y-m-d H:i:s'),
      'ip_address' => $ip,
      'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
      'request_id' => $this->requestId,
      'status' => Usage::STATUS_PENDING,
    ];

    $keyRecord = $validator->validateApiKey($key);
    $this->usage['id_key'] = (int) $keyRecord->id;

    $validator->validateKeyIp($keyRecord, $ip);
    $this->authenticateWithOAuth($keyRecord);
    $rateLimiter->checkKey($keyRecord);

    return $keyRecord;
  }

  /**
   * Inserts the row of the usage log with the status 'pending'. It is updated when the call ends (see finishUsage()).
   * Must be called after authenticate() and before AuthProvider::startActAs(): the Usage model is read-only while acting.
   *
   * @return void
   */
  protected function logPendingUsage(): void
  {
    /** @var Usage */
    $mUsage = $this->getModel(Usage::class);
    $this->usage['id'] = (int) $mUsage->record->recordCreate($this->usage)['id'];
  }

  /**
   * Validates the target controller and the permissions of the key, and runs the target controller on behalf of the user of the key.
   * Used also by Controllers\TestKey.
   *
   * @param array{key: KeyRecord, app: string, controller: string, vars: array} $call Call with an authenticated key.
   *
   * @throws GeneralException With the HTTP status code (see REJECTION_STATUS_CODES) if the call is rejected.
   *
   * @return array Output of the target controller.
   */
  protected function execute(array $call): array
  {
    /** @var Validator */
    $validator = $this->getService(Validator::class);

    $validator->validateAppAndController($call['app'], $call['controller']);
    $validator->validatePermission($call['key'], $call['app'], $call['controller']);
    $call['controllerClassName'] = $validator->getFullControllerClassName($call['app'], $call['controller']);

    /** @var OnBehalfOfUser */
    $onBehalfOfUser = $this->getService(OnBehalfOfUser::class);
    return $onBehalfOfUser->run($call['key'], fn() => $this->runTargetController($call));
  }

  /**
   * Runs the target API controller. Must be called on behalf of the user of the API key (see OnBehalfOfUser).
   *
   * @param array $call Validated call, see execute().
   *
   * @throws GeneralException With code 403 if the user of the API key is not allowed to run the target controller.
   *
   * @return array Output of the target controller.
   */
  private function runTargetController(array $call): array
  {
    $router = $this->router();

    // the target controller gets only `vars` as its parameters
    foreach (array_keys($router->getUrlParams()) as $paramName) {
      $router->removeUrlParam((string) $paramName);
    }
    $router->setRouteVars($call['vars']);

    /** @var \Hubleto\Erp\Controllers\ApiController */
    $controllerObject = $this->getService($call['controllerClassName']);

    $this->throwIfTargetNotPermitted($controllerObject, $call['app']);

    $controllerObject->preInit();
    $controllerObject->init();
    $controllerObject->postInit();

    return $controllerObject->renderJson();
  }

  /**
   * Checks that the active user (the user of the API key) may use the app of the target controller
   * and has the permission of the target controller (same rule as in the Renderer).
   *
   * @param \Hubleto\Erp\Controllers\ApiController $controllerObject Target controller.
   * @param string $appNamespace Namespace of the app of the target controller.
   *
   * @throws GeneralException With code 403 if the user is not allowed to run the target controller.
   *
   * @return void
   */
  private function throwIfTargetNotPermitted(\Hubleto\Erp\Controllers\ApiController $controllerObject, string $appNamespace): void
  {
    $error = $this->getTargetPermissionError($controllerObject, $appNamespace);

    if ($error !== '') {
      $controllerClassName = str_replace('\\', '/', get_class($controllerObject));
      $this->logger()->warning('Api call: user #' . $this->authProvider()->getUserId() . ' can not run ' . $controllerClassName . ': ' . $error);
      throw new GeneralException('The user of the API key is not allowed to run the API controller. Check if the user has access to app exposing ' . $controllerClassName . '.', 403);
    }
  }

  /**
   * Returns why the active user (the user of the API key) may not run the target controller, or '' if the user may run it.
   * Used also by Controllers\OpenApi.
   *
   * @param \Hubleto\Erp\Controllers\ApiController $controllerObject Target controller.
   * @param string $appNamespace Namespace of the app of the target controller.
   *
   * @return string
   */
  protected function getTargetPermissionError(\Hubleto\Erp\Controllers\ApiController $controllerObject, string $appNamespace): string
  {
    $permissionsManager = $this->permissionsManager();
    $app = $this->appManager()->getApp($appNamespace);

    try {
      if ($app === null || !$permissionsManager->isAppPermittedForActiveUser($app)) {
        throw new NotEnoughPermissionsException('App is not permitted for the user.');
      }

      if ($controllerObject->requiresAuthenticatedUser && !$controllerObject->permittedForAllUsers) {
        $permissionsManager->check($controllerObject->permission);
      }
    } catch (NotEnoughPermissionsException $e) {
      return $e->getMessage();
    }

    return '';
  }

  /**
   * Parses the `vars` parameter of the call: a JSON object, sent either as an object or as a string.
   *
   * @param mixed $vars Value of the `vars` parameter.
   *
   * @throws GeneralException With code 400 if `vars` is not a JSON object.
   *
   * @return array
   */
  protected function parseVars(mixed $vars): array
  {
    if ($vars === null || $vars === '') {
      return [];
    }

    if (is_string($vars)) {
      $vars = json_decode($vars, true);
    }

    if (!is_array($vars)) {
      throw new GeneralException('Parameter `vars` must be a JSON object.', 400);
    }

    return $vars;
  }

  /**
   * Authenticates the caller with the access token of the configured OAuth server (header `Authorization: Bearer <token>`).
   * Does nothing if OAuth is not configured (see OAuthJwksProvider::isConfigured()).
   * If the key has `oauth_client_id` or `oauth_required_scope`, the token must have this client id or scope.
   * Runs before AuthProvider::startActAs(), because the JWKS cache is stored in config.
   *
   * @param KeyRecord $key Validated API key.
   *
   * @throws GeneralException With code 401 if the OAuth authentication fails. The reason is only logged.
   *
   * @return void
   */
  private function authenticateWithOAuth(KeyRecord $key): void
  {
    if (!$this->getService(OAuthJwksProvider::class)->isConfigured()) {
      return;
    }

    try {
      $token = $this->getBearerToken();
      if ($token === '') {
        throw new GeneralException('Missing bearer token.');
      }

      /** @var OAuthTokenValidator */
      $tokenValidator = $this->getService(OAuthTokenValidator::class);
      $claims = $tokenValidator->validate($token);

      $requiredClientId = (string) ($key->oauth_client_id ?? '');
      if ($requiredClientId !== '' && !hash_equals($requiredClientId, $tokenValidator->getClientId($claims))) {
        throw new GeneralException('Client id of the token does not match the API key.');
      }

      $requiredScope = (string) ($key->oauth_required_scope ?? '');
      if ($requiredScope !== '' && !$tokenValidator->hasScope($claims, $requiredScope)) {
        throw new GeneralException('Token does not have the scope required by the API key.');
      }
    } catch (\Throwable $e) {
      $this->logger()->warning('Api call: OAuth authentication failed (api-key:' . $key->id . '): ' . $e->getMessage());
      header('WWW-Authenticate: Bearer');
      throw new GeneralException('OAuth authentication failed.', 401);
    }
  }

  /**
   * Returns the bearer token from the `Authorization` header, or '' if there is none.
   * Note: some setups (e.g. Apache with PHP-FPM/CGI) do not pass the header to PHP without additional configuration.
   *
   * @return string
   */
  private function getBearerToken(): string
  {
    $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    return preg_match('/^Bearer\s+(\S+)\s*$/i', $header, $m) ? $m[1] : '';
  }

  /**
   * Writes the result of the call to the usage log: updates the row inserted in validateCall(), or inserts it if the call
   * was refused before. Does nothing if the call is not logged. Errors are only logged, the response is returned anyway.
   *
   * @param int $status Status of the call (Usage::STATUS_*).
   * @param int $httpStatus HTTP status of the response.
   * @param string $error Error message, empty on success.
   * @param float $startedAt Start of the call (microtime(true)).
   *
   * @return void
   */
  private function finishUsage(int $status, int $httpStatus, string $error, float $startedAt): void
  {
    if ($this->usage === null) return;

    $usage = array_merge($this->usage, [
      'status' => $status,
      'http_status' => $httpStatus,
      'error' => substr($error, 0, 255),
      'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
    ]);

    try {
      /** @var Usage */
      $mUsage = $this->getModel(Usage::class);
      if (isset($usage['id'])) {
        $mUsage->record->recordUpdate($usage);
      } else {
        $mUsage->record->recordCreate($usage);
      }
    } catch (\Throwable $e) {
      $this->logger()->error('Api call: usage could not be logged: ' . $e->getMessage());
    }
  }

  /**
   * Sets the HTTP status code and returns the response of a rejected call.
   *
   * @param int $statusCode HTTP status code.
   * @param string $message Message for the caller, in English.
   *
   * @return array
   */
  private function errorResponse(int $statusCode, string $message): array
  {
    http_response_code($statusCode);
    return [
      "status" => "error",
      "error" => $message,
      "requestId" => $this->requestId,
    ];
  }

  /**
   * Logs an unexpected error and returns the response with HTTP status 500.
   * The message of the error is returned only in debug mode.
   *
   * @param \Throwable $e The unexpected error.
   * @param bool $debug Value of the `api/debug` config.
   *
   * @return array
   */
  private function internalErrorResponse(\Throwable $e, bool $debug): array
  {
    $this->logger()->error('Api call failed: ' . $e->getMessage());
    return $this->errorResponse(500, $debug ? $e->getMessage() : 'Internal error.');
  }
}
