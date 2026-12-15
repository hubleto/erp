<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Services\Validator;

/**
 * Lists the API controllers of the enabled apps (route `api/controllers`), for the picker in the permissions of a key.
 * For administrators only.
 */
class ApiControllers extends \Hubleto\Erp\Controllers\ApiController
{

  /**
   * Restricts the controller to administrators (see Loader::ADMIN_ONLY_PERMISSION).
   */
  public function __construct()
  {
    parent::__construct();
    $this->permission = \Hubleto\App\Community\Api\Loader::ADMIN_ONLY_PERMISSION;
  }

  /**
   * Returns the apps with their API controllers, see Validator::getApiControllers().
   *
   * @return array{status: string, apps: array, allControllers: string}
   */
  public function response(): array
  {
    /** @var Validator */
    $validator = $this->getService(Validator::class);

    return [
      'status' => 'success',
      'apps' => $validator->getApiControllers(),
      'allControllers' => Validator::ALL_CONTROLLERS,
    ];
  }

}
