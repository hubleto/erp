<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\App\Community\Api\Services\OnBehalfOfUser;
use Hubleto\App\Community\Api\Services\OpenApiGenerator;
use Hubleto\App\Community\Api\Services\Validator;

/**
 * Returns the OpenAPI 3.1 description of the API for the presented API key (route `api/openapi`, see Services\OpenApiGenerator).
 * Authenticated exactly like `api/call` (HTTPS, POST, header X-Api-Key, IP lists, OAuth, rate limit) and logged in the usage log.
 * An API controller is described if its app is enabled, the key has a permission for it (see Validator::isPermitted())
 * and the user of the key may run it (see Call::getTargetPermissionError()). No parameters.
 *
 * Example:
 *   curl -X POST '{projectUrl}/api/openapi' -H 'X-Api-Key: {apiKey}' -o hubleto-openapi.json
 */
class OpenApi extends Call
{

  /** App and controller of these calls in the usage log. */
  public const USAGE_APP = 'Hubleto\\App\\Community\\Api';
  public const USAGE_CONTROLLER = 'OpenApi';

  /**
   * Authenticates the call. The call has no parameters.
   *
   * @return array{key: KeyRecord, app: string, controller: string, vars: array}
   */
  protected function validateCall(): array
  {
    $keyRecord = $this->authenticate(self::USAGE_APP, self::USAGE_CONTROLLER);
    $this->logPendingUsage();

    return [
      'key' => $keyRecord,
      'app' => self::USAGE_APP,
      'controller' => self::USAGE_CONTROLLER,
      'vars' => [],
    ];
  }

  /**
   * Returns the OpenAPI description of the API controllers that the key may call.
   *
   * @param array{key: KeyRecord, app: string, controller: string, vars: array} $call Authenticated call.
   *
   * @return array OpenAPI document.
   */
  protected function execute(array $call): array
  {
    /** @var OpenApiGenerator */
    $generator = $this->getService(OpenApiGenerator::class);

    return $generator->generate($this->getPermittedEndpoints($call['key']));
  }

  /**
   * Returns the API controllers that the key may call, checked on behalf of the user of the key.
   *
   * @param KeyRecord $keyRecord Authenticated API key.
   *
   * @return array<int, array{app: string, controller: string}>
   */
  protected function getPermittedEndpoints(KeyRecord $keyRecord): array
  {
    /** @var Validator */
    $validator = $this->getService(Validator::class);

    $candidates = [];
    foreach ($validator->getApiControllers() as $appControllers) {
      foreach ($appControllers['controllers'] as $controller) {
        if ($validator->isPermitted($keyRecord, $appControllers['app'], $controller)) {
          $candidates[] = ['app' => $appControllers['app'], 'controller' => $controller];
        }
      }
    }

    /** @var OnBehalfOfUser */
    $onBehalfOfUser = $this->getService(OnBehalfOfUser::class);

    return $onBehalfOfUser->run($keyRecord, function () use ($validator, $candidates) {
      $endpoints = [];

      foreach ($candidates as $candidate) {
        /** @var \Hubleto\Erp\Controllers\ApiController */
        $controllerObject = $this->getService($validator->getFullControllerClassName($candidate['app'], $candidate['controller']));

        if ($this->getTargetPermissionError($controllerObject, $candidate['app']) === '') {
          $endpoints[] = $candidate;
        }
      }

      return $endpoints;
    });
  }

}
