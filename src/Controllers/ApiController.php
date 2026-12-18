<?php declare(strict_types=1);

namespace Hubleto\Erp\Controllers;

class ApiController extends \Hubleto\Erp\Controller
{
  public int $returnType = self::RETURN_TYPE_JSON;
  public bool $permittedForAllUsers = false;
  public bool $disableLogUsage = true;

  /**
   * TRUE if external systems may call the controller via `api/call` (Api app). Only such controllers can be added
   * to the permissions of API keys and are described by `api/openapi`.
   * Enable it only for controllers useful for integrations that respect the permissions and record-level restrictions
   * of the user (records are read with prepareReadQuery(), no arbitrary class names, mail accounts or record IDs
   * are used without a check). Declare it as the default value of the property: it is read without creating the controller.
   */
  public bool $restAccessEnabled = false;

  /**
   * Parameters of the controller, i.e. what it reads with `$this->router()->urlParamAs...()`.
   * Used for the OpenAPI description of the API (Api app, route `api/openapi`). Not validated when the controller runs.
   * Key: name of the parameter. Value: its JSON schema - `type` (string, integer, number, boolean, array, object),
   * `description` in English, optionally `enum`, `default`, `items`, ... - and `required` => true if the controller cannot work without it.
   * Declare it as the default value of the property: it is read without creating the controller.
   *
   * Example: ['idDeal' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the deal.']]
   *
   * @var array<string, array<string, mixed>>
   */
  public array $parameters = [];

  public function response(): array
  {
    return [];
  }

  public function renderJson(): array
  {
    try {
      return $this->response();
    } catch (\Throwable $e) {
      http_response_code(400);

      return [
        'status' => 'error',
        'code' => (int) $e->getCode(),
        // 'trace' => $e->getTraceAsString(),
        'message' => $e->getMessage(),
        'source' => 'api-controller',
      ];
    }
  }
}
