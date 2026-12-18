<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Models\Key;
use Hubleto\App\Community\Api\Models\Permission;
use Hubleto\App\Community\Api\Services\Csrf;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Applies an example configuration to an API key (route `api/keys/apply-example`), for administrators only. Used by the key form.
 * Saves the key with the values of the example and replaces all its permissions with the permissions of the example.
 * It can not be undone. Only keys whose API key was not generated yet can be changed this way.
 *
 * Parameters (JSON POST):
 *   - `idKey`: ID of the key to change, or 0 (or less) to create a new key.
 *   - `values`: values of the key, see EXAMPLE_COLUMNS. Other columns are ignored.
 *   - `permissions`: list of {app, controller} permitted for the key (validated by Models\Permission).
 */
class ApplyExample extends \Hubleto\Erp\Controllers\ApiController
{

  /** Columns of the key which an example can set. */
  public const EXAMPLE_COLUMNS = [
    'name',
    'is_enabled',
    'valid_from',
    'valid_until',
    'id_on_behalf_of_user',
    'id_on_behalf_of_company',
    'oauth_client_id',
    'oauth_required_scope',
    'rate_limit_max_requests',
    'rate_limit_period',
    'notes',
    'ip_address_whitelist',
    'ip_address_blacklist',
  ];

  /**
   * Restricts the controller to administrators (see Loader::ADMIN_ONLY_PERMISSION).
   */
  public function __construct()
  {
    parent::__construct();
    $this->permission = \Hubleto\App\Community\Api\Loader::ADMIN_ONLY_PERMISSION;
  }

  /**
   * Saves the key and its permissions in one transaction.
   *
   * @throws GeneralException If the request is not valid, the key was already generated, or a value or permission is not valid.
   *
   * @return array{status: string, idKey: int}
   */
  public function response(): array
  {
    if (!$this->getService(Csrf::class)->isJsonPost()) {
      throw new GeneralException('The request must be sent as JSON.');
    }

    $this->permissionsManager()->throwIfNotAdministrator();

    $idKey = $this->router()->urlParamAsInteger('idKey');
    $values = array_intersect_key($this->router()->urlParamAsArray('values'), array_flip(self::EXAMPLE_COLUMNS));
    $permissions = $this->router()->urlParamAsArray('permissions');

    /** @var Key */
    $mKey = $this->getModel(Key::class);

    /** @var Permission */
    $mPermission = $this->getModel(Permission::class);

    $idKey = (int) $mKey->record->getConnection()->transaction(function () use ($mKey, $mPermission, $idKey, $values, $permissions) {
      if ($idKey > 0) {
        $keyRecord = $mKey->record->where('id', $idKey)->lockForUpdate()->first();
        if ($keyRecord === null) {
          throw new GeneralException('API key not found.');
        }
        if (!empty($keyRecord->key_hash)) {
          throw new GeneralException('The API key was already generated. Examples can be applied only to keys which were not generated yet.');
        }

        // all columns are sent: recordUpdate() clears the columns which are missing
        $mKey->record->recordUpdate(array_merge($keyRecord->getAttributes(), $values, ['id' => $idKey]));
        $mPermission->record->where('id_key', $idKey)->delete();
      } else {
        $idKey = (int) $mKey->record->recordCreate(array_merge($values, [
          'id_created_by' => $this->authProvider()->getUserId(),
          'created' => date('Y-m-d H:i:s'),
        ]))['id'];
      }

      foreach ($permissions as $permission) {
        $permission = is_array($permission) ? $permission : [];
        $mPermission->record->recordCreate([
          'id_key' => $idKey,
          'app' => (string) ($permission['app'] ?? ''),
          'controller' => (string) ($permission['controller'] ?? ''),
        ]);
      }

      return $idKey;
    });

    $this->logger()->info('Api key: example applied to api-key:' . $idKey . ' by user #' . $this->authProvider()->getUserId());

    return ['status' => 'success', 'idKey' => $idKey];
  }

}
