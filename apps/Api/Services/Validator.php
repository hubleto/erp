<?php

namespace Hubleto\App\Community\Api\Services;

use Hubleto\App\Community\Api\Models\Key;
use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Validates API calls made via `api/call`: the IP address, the API key, the target app and controller, and the permissions of the key.
 * Every validation throws GeneralException whose code is the HTTP status code of the response.
 * Messages are in English only, they are returned to external callers.
 */
class Validator extends \Hubleto\Erp\Core
{

  /** Controller of a permission that permits all API controllers of the app. */
  public const ALL_CONTROLLERS = '*';

  /**
   * Returns the full class name of an API controller of an app.
   *
   * @param string $app Namespace of the app, e.g. `Hubleto\App\Community\Contacts`.
   * @param string $controller Name of the controller in the `Controllers\Api` folder of the app, e.g. `GetContacts`.
   *
   * @return string
   */
  public function getFullControllerClassName(string $app, string $controller): string
  {
    return $app . '\\Controllers\\Api\\' . $controller;
  }

  /**
   * Validates the API key and returns its record, including its permissions.
   * The key is looked up by its hash (see KeyGenerator).
   * All failures (unknown, disabled, not yet valid or expired key) give the same message, so the response does not reveal which keys exist.
   * A key without `valid_from` is valid immediately, a key without `valid_until` never expires.
   *
   * @param string $key The API key sent by the caller.
   *
   * @throws GeneralException With code 401 if the key is not valid.
   *
   * @return KeyRecord
   */
  public function validateApiKey(string $key): KeyRecord
  {
    /** @var Key */
    $mKey = $this->getModel(Key::class);

    $keyRecord = $key === '' ? null : $mKey->record->with('PERMISSIONS')
      ->where('key_hash', $this->getService(KeyGenerator::class)->hash($key))
      ->first()
    ;

    if (
      !$keyRecord
      || !$keyRecord->is_enabled
      || (!empty($keyRecord->valid_from) && strtotime((string) $keyRecord->valid_from) > time())
      || (!empty($keyRecord->valid_until) && strtotime((string) $keyRecord->valid_until) < time())
    ) {
      throw new GeneralException('Invalid API key.', 401);
    }

    return $keyRecord;
  }

  /**
   * Validates the IP address of the caller against the app-wide IP lists (config `api/ipWhitelist`, `api/ipBlacklist`).
   * Runs before the API key is looked up, so blocked addresses cost no database query.
   *
   * @param string $ip IP address of the caller.
   *
   * @throws GeneralException With code 403 if the IP address is not allowed.
   *
   * @return void
   */
  public function validateGlobalIp(string $ip): void
  {
    $allowed = $this->getService(IpFilter::class)->isAllowed(
      $ip,
      $this->config()->getAsString('api/ipWhitelist'),
      $this->config()->getAsString('api/ipBlacklist')
    );

    if (!$allowed) {
      $this->logger()->warning('Api call: IP address ' . $ip . ' is not allowed by the app-wide IP lists.');
      throw new GeneralException('Access denied.', 403);
    }
  }

  /**
   * Validates the IP address of the caller against the IP lists of the API key.
   * Fails with the same response as an invalid key, so a caller from a not allowed address can not tell whether the key is valid.
   *
   * @param KeyRecord $keyRecord Record of the API key, as returned by validateApiKey().
   * @param string $ip IP address of the caller.
   *
   * @throws GeneralException With code 401 if the IP address is not allowed.
   *
   * @return void
   */
  public function validateKeyIp(KeyRecord $keyRecord, string $ip): void
  {
    $allowed = $this->getService(IpFilter::class)->isAllowed(
      $ip,
      (string) ($keyRecord->ip_address_whitelist ?? ''),
      (string) ($keyRecord->ip_address_blacklist ?? '')
    );

    if (!$allowed) {
      $this->logger()->warning('Api call: IP address ' . $ip . ' is not allowed by the IP lists of api-key:' . $keyRecord->id . '.');
      throw new GeneralException('Invalid API key.', 401);
    }
  }

  /**
   * Validates that the app is enabled and that the controller is an API controller of the app.
   *
   * @param string $app Namespace of the app.
   * @param string $controller Name of the controller in the `Controllers\Api` folder of the app.
   *
   * @throws GeneralException With code 404 if the app or the controller is unknown or can not be called via the API.
   *
   * @return void
   */
  public function validateAppAndController(string $app, string $controller): void
  {
    if (!$this->isApiController($app, $controller)) {
      throw new GeneralException('Unknown app or controller.', 404);
    }
  }

  /**
   * Returns TRUE if the app is enabled and the controller is an API controller of the app (a subclass of ApiController
   * in the `Controllers\Api` folder of the app) with REST access enabled (see isRestAccessEnabled()).
   *
   * @param string $app Namespace of the app.
   * @param string $controller Name of the controller in the `Controllers\Api` folder of the app.
   *
   * @return bool
   */
  public function isApiController(string $app, string $controller): bool
  {
    $className = $this->getFullControllerClassName($app, $controller);

    return
      preg_match('/^[A-Za-z0-9_\\\\]+$/', $app)
      && preg_match('/^[A-Za-z0-9_\\\\]+$/', $controller)
      && $this->appManager()->getApp($app) !== null
      && class_exists($className)
      && is_subclass_of($className, \Hubleto\Erp\Controllers\ApiController::class)
      && $this->isRestAccessEnabled($className)
    ;
  }

  /**
   * Returns TRUE if the API controller may be called by external systems (ApiController::$restAccessEnabled).
   * The flag is read as the default value of the property, without creating the controller.
   *
   * @param string $className Full class name of an API controller.
   *
   * @return bool
   */
  public function isRestAccessEnabled(string $className): bool
  {
    return (bool) ((new \ReflectionClass($className))->getDefaultProperties()['restAccessEnabled'] ?? false);
  }

  /**
   * Returns the API controllers with REST access enabled of the enabled apps, for the picker in the permissions of a key and for `api/openapi`.
   *
   * @return array<int, array{app: string, controllers: array<int, string>}> Apps with at least one API controller, sorted by namespace.
   *   Controllers are names relative to the `Controllers\Api` folder of the app, e.g. `GetContacts`.
   */
  public function getApiControllers(): array
  {
    $result = [];

    foreach ($this->appManager()->getEnabledApps() as $app) {
      $prefix = $app->namespace . '\\Controllers\\Api\\';
      $controllers = [];

      foreach ($app->getAvailableControllerClasses() as $className) {
        if (
          str_starts_with($className, $prefix)
          && is_subclass_of($className, \Hubleto\Erp\Controllers\ApiController::class)
          && $this->isRestAccessEnabled($className)
        ) {
          $controllers[] = substr($className, strlen($prefix));
        }
      }

      if (count($controllers) > 0) {
        sort($controllers);
        $result[] = ['app' => $app->namespace, 'controllers' => $controllers];
      }
    }

    usort($result, fn($a, $b) => strcmp($a['app'], $b['app']));

    return $result;
  }

  /**
   * Validates that the API key is permitted to call the controller of the app.
   * A permission with the controller ALL_CONTROLLERS permits all API controllers of the app.
   *
   * @param KeyRecord $keyRecord Record of the API key, as returned by validateApiKey().
   * @param string $app Namespace of the app.
   * @param string $controller Name of the controller in the `Controllers\Api` folder of the app.
   *
   * @throws GeneralException With code 403 if the key has no permission for the controller.
   *
   * @return void
   */
  public function validatePermission(KeyRecord $keyRecord, string $app, string $controller): void
  {
    if (!$this->isPermitted($keyRecord, $app, $controller)) {
      throw new GeneralException('Not enough permissions to run the API controller.', 403);
    }
  }

  /**
   * Returns TRUE if the API key has a permission for the controller of the app (the controller itself or ALL_CONTROLLERS).
   *
   * @param KeyRecord $keyRecord Record of the API key, with its permissions.
   * @param string $app Namespace of the app.
   * @param string $controller Name of the controller in the `Controllers\Api` folder of the app.
   *
   * @return bool
   */
  public function isPermitted(KeyRecord $keyRecord, string $app, string $controller): bool
  {
    foreach ($keyRecord->PERMISSIONS as $permission) {
      if ($permission->app == $app && ($permission->controller == $controller || $permission->controller === self::ALL_CONTROLLERS)) {
        return true;
      }
    }

    return false;
  }

}
