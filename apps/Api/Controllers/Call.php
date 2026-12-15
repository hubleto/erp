<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

// Example of usage:

// POST {projectUrl}/api/call
//   -H 'Content-type: application/json'
//   -d '{
//     "key": "{apiKey}",
//     "app": "Hubleto\\App\\Community\\Contacts",
//     "controller": "GetContacts",
//     "vars": {}
//   }'

use Hubleto\App\Community\Api\Services\OnBehalfOfUser;
use Hubleto\App\Community\Api\Services\Validator;
use Hubleto\App\Community\Api\Models\Usage;
use Hubleto\App\Community\Api\OAuth;
use Hubleto\Framework\Exceptions\GeneralException;
use Hubleto\Framework\Exceptions\NotEnoughPermissionsException;

class Call extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $requiresAuthenticatedUser = false;

  /** HTTP status codes used for rejected calls. A GeneralException with one of these codes rejects the call. */
  public const REJECTION_STATUS_CODES = [400, 401, 403, 404];

  /**
   * Validates the API call, runs the target API controller on behalf of the user of the API key and logs the usage.
   * Order of validations: signed-in session (400), parameters (400), API key (401), app and controller (404),
   * permissions of the key (403), OAuth (401, only if configured), user of the key (403), permissions of the user (403).
   * Messages are in English only. Error details are returned only if the `api/debug` config is set.
   *
   * @return array
   */
  public function renderJson(): array
  {
    $debug = $this->config()->getAsBool('api/debug');

    try {
      $call = $this->validateCall();

      /** @var OnBehalfOfUser */
      $onBehalfOfUser = $this->getService(OnBehalfOfUser::class);
      $output = $onBehalfOfUser->run($call['key'], fn() => $this->runTargetController($call));
    } catch (\Throwable $e) {
      if ($e instanceof GeneralException && in_array($e->getCode(), self::REJECTION_STATUS_CODES, true)) {
        return $this->errorResponse($e->getCode(), $e->getMessage());
      } else {
        return $this->internalErrorResponse($e, $debug);
      }
    }

    if (!$debug) {
      unset($output['trace']);
    }

    // after the acting has stopped: the Usage model is read-only while acting
    try {
      /** @var Usage */
      $mUsage = $this->getModel(Usage::class);
      $mUsage->record->recordCreate([
        'id_key' => $call['key']->id,
        'app' => $call['app'],
        'controller' => $call['controller'],
        'used_on' => date("Y-m-d H:i:s"),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'status' => (($output['status'] ?? '') == 'error' ? 2 : 1),
      ]);
    } catch (\Throwable $e) {
      // the target controller has already run, its output is returned anyway
      $this->logger()->error('Api call: usage could not be logged: ' . $e->getMessage());
    }

    return $output;
  }

  /**
   * Reads the parameters of the call and validates them, the API key, the target controller and the OAuth authentication.
   *
   * @throws GeneralException With the HTTP status code (see REJECTION_STATUS_CODES) if the call is rejected.
   *
   * @return array{key: \Hubleto\App\Community\Api\Models\RecordManagers\Key, app: string, controller: string, controllerClassName: string, vars: array}
   */
  private function validateCall(): array
  {
    // API calls run on behalf of the user of the API key, never in a session of a signed-in user
    if ($this->authProvider()->isUserInSession()) {
      throw new GeneralException('API calls can not be made from a signed-in session.', 400);
    }

    $router = $this->router();

    $key = $router->urlParamAsString('key');
    $app = trim($router->urlParamAsString('app'), '\\');
    $controller = trim($router->urlParamAsString('controller'), '\\');
    $vars = $this->parseVars($router->getUrlParams()['vars'] ?? null);

    if (empty($app) || empty($controller)) {
      throw new GeneralException('Missing app or controller.', 400);
    }

    /** @var Validator */
    $validator = $this->getService(Validator::class);

    $keyRecord = $validator->validateApiKey($key);
    $validator->validateAppAndController($app, $controller);
    $validator->validatePermission($keyRecord, $app, $controller);

    $this->authenticateWithOAuth();

    return [
      'key' => $keyRecord,
      'app' => $app,
      'controller' => $controller,
      'controllerClassName' => $validator->getFullControllerClassName($app, $controller),
      'vars' => $vars,
    ];
  }

  /**
   * Runs the target API controller. Must be called on behalf of the user of the API key (see OnBehalfOfUser).
   *
   * @param array $call Validated call, see validateCall().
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
      $this->logger()->warning('Api call: user #' . $this->authProvider()->getUserId() . ' can not run ' . get_class($controllerObject) . ': ' . $e->getMessage());
      throw new GeneralException('The user of the API key is not allowed to run the API controller.', 403);
    }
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
  private function parseVars(mixed $vars): array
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
   * Authenticates against the configured OAuth server. Does nothing if OAuth is not configured (`api/oauth/tokenEndpoint` is empty).
   *
   * @throws GeneralException With code 401 if the OAuth authentication fails.
   *
   * @return void
   */
  private function authenticateWithOAuth(): void
  {
    $tokenEndpoint = $this->config()->getAsString('api/oauth/tokenEndpoint');
    if (empty($tokenEndpoint)) {
      return;
    }

    $clientId = $this->config()->getAsString('api/oauth/clientId', $this->config()->getAsString('accountUid'));
    $clientSecret = $this->config()->getAsString('api/oauth/clientSecret');

    try {
      $oauth = new OAuth($tokenEndpoint, $clientId, $clientSecret);
      $oauth->decodeAccessToken($oauth->obtainAccessToken());
    } catch (\Throwable $e) {
      $this->logger()->warning('Api call: OAuth authentication failed: ' . $e->getMessage());
      throw new GeneralException('OAuth authentication failed.', 401);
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
