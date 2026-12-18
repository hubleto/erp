<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Models\Key;
use Hubleto\App\Community\Api\Models\Permission;
use Hubleto\App\Community\Api\Services\Csrf;
use Hubleto\App\Community\Api\Services\KeyGenerator;
use Hubleto\App\Community\Api\Services\Validator;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Generates the secret of an API key (route `api/keys/{id}/secret`), for administrators only. Used by the key form.
 * The generated key is returned only in this response: only its hash is stored (see Services\KeyGenerator).
 *
 * Actions:
 *   - `generate`: generates a new key for the record. The previous key stops working immediately.
 *   - `rotate`: creates a successor record (same settings and permissions) with a new key. The previous key stays valid
 *     for ROTATION_OVERLAP_DAYS, so the integration can switch to the new key without an outage.
 */
class KeySecret extends \Hubleto\Erp\Controllers\ApiController
{

  /** How long the previous key stays valid after a rotation, in days. */
  public const ROTATION_OVERLAP_DAYS = 7;

  /** Columns copied to the successor of a rotated key. */
  public const ROTATED_COLUMNS = [
    'name',
    'is_enabled',
    'id_on_behalf_of_user',
    'id_on_behalf_of_company',
    'oauth_client_id',
    'oauth_required_scope',
    'rate_limit_max_requests',
    'rate_limit_period',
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
   * Runs the action.
   *
   * @throws GeneralException If the request is not valid.
   *
   * @return array{status: string, idKey: int, key: string, keyPrefix: string}
   */
  public function response(): array
  {
    if (!$this->getService(Csrf::class)->isJsonPost()) {
      throw new GeneralException('The request must be sent as JSON.');
    }

    $this->permissionsManager()->throwIfNotAdministrator();

    /** @var Key */
    $mKey = $this->getModel(Key::class);

    $keyRecord = $mKey->record->with('PERMISSIONS')->find($this->router()->urlParamAsInteger('recordId'));
    if ($keyRecord === null) {
      throw new GeneralException('API key not found.');
    }

    $action = $this->router()->urlParamAsString('action');

    if ($action === 'generate') {
      $idKey = (int) $keyRecord->id;
    } elseif ($action === 'rotate') {
      $idKey = $this->createSuccessor($keyRecord);
    } else {
      throw new GeneralException('Unknown action.');
    }

    $generated = $this->getService(KeyGenerator::class)->generate();
    $mKey->record->where('id', $idKey)->update(['key_hash' => $generated['hash'], 'key_prefix' => $generated['prefix']]);

    $this->logger()->info('Api key: ' . $action . ' api-key:' . $idKey . ' by user #' . $this->authProvider()->getUserId());

    return [
      'status' => 'success',
      'idKey' => $idKey,
      'key' => $generated['key'],
      'keyPrefix' => $generated['prefix'],
    ];
  }

  /**
   * Creates the successor of a rotated key: same settings and permissions, the same validity period starting now.
   * Permissions which are no longer valid (disabled app, controller without REST access) are not copied.
   * The previous key stays valid for ROTATION_OVERLAP_DAYS at most.
   *
   * @param \Hubleto\App\Community\Api\Models\RecordManagers\Key $keyRecord The rotated key, with its permissions.
   *
   * @return int ID of the successor.
   */
  protected function createSuccessor(\Hubleto\App\Community\Api\Models\RecordManagers\Key $keyRecord): int
  {
    /** @var Key */
    $mKey = $this->getModel(Key::class);

    /** @var Permission */
    $mPermission = $this->getModel(Permission::class);

    $now = time();

    $successor = [];
    foreach (self::ROTATED_COLUMNS as $column) {
      $successor[$column] = $keyRecord->$column;
    }

    $validityPeriod = empty($keyRecord->valid_until) || empty($keyRecord->created)
      ? 0
      : strtotime((string) $keyRecord->valid_until) - strtotime((string) $keyRecord->created)
    ;

    $successor['valid_until'] = $validityPeriod > 0 ? date('Y-m-d H:i:s', $now + $validityPeriod) : null;
    $successor['created'] = date('Y-m-d H:i:s', $now);
    $successor['id_created_by'] = $this->authProvider()->getUserId();
    $successor['notes'] = trim(
      $this->translate('Successor of the key {{ prefix }}... (rotated on {{ date }}).', [
        'prefix' => (string) $keyRecord->key_prefix,
        'date' => date('Y-m-d', $now),
      ])
      . "\n" . (string) $keyRecord->notes
    );

    return (int) $mKey->record->getConnection()->transaction(function () use ($mKey, $mPermission, $keyRecord, $successor, $now) {
      $idSuccessor = (int) $mKey->record->recordCreate($successor)['id'];

      /** @var Validator */
      $validator = $this->getService(Validator::class);

      foreach ($keyRecord->PERMISSIONS as $permission) {
        // permissions of disabled apps or of controllers without REST access are not copied
        if (
          $this->appManager()->getApp((string) $permission->app) === null
          || ($permission->controller !== Validator::ALL_CONTROLLERS && !$validator->isApiController((string) $permission->app, (string) $permission->controller))
        ) {
          continue;
        }

        $mPermission->record->recordCreate([
          'id_key' => $idSuccessor,
          'app' => $permission->app,
          'controller' => $permission->controller,
        ]);
      }

      $overlapEnd = $now + self::ROTATION_OVERLAP_DAYS * 86400;
      if (empty($keyRecord->valid_until) || strtotime((string) $keyRecord->valid_until) > $overlapEnd) {
        $mKey->record->where('id', $keyRecord->id)->update(['valid_until' => date('Y-m-d H:i:s', $overlapEnd)]);
      }

      return $idSuccessor;
    });
  }

}
