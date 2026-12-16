<?php

namespace Hubleto\App\Community\Api\Models;

use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Color;
use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\File;
use Hubleto\Framework\Db\Column\Image;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Password;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Exceptions\GeneralException;
use Hubleto\App\Community\Api\Services\Validator;


class Permission extends \Hubleto\Erp\Model
{
  public string $table = 'api_permissions';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Permission::class;
  public ?string $lookupSqlValue = 'concat("Api permission #", {%TABLE%}.id)';
  public ?string $lookupUrlDetail = 'api/permissions/{%ID%}';

  public array $relations = [
    'KEY' => [ self::BELONGS_TO, Key::class, 'id_key', 'id' ],
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'id_key' => (new Lookup($this, $this->translate('Key'), Key::class))->setDefaultVisible()->setRequired()->setReadonly(),
      'app' => (new Varchar($this, $this->translate('App')))->setDefaultVisible()->setRequired()->setHint($this->translate('Namespace of an enabled app, e.g. `Hubleto\App\Community\Deals`.'))->setDefaultVisible(),
      'controller' => (new Varchar($this, $this->translate('Controller')))->setDefaultVisible()->setRequired()
        ->setHint($this->translate('Name of an API controller of the app with REST access enabled (in its folder Controllers/Api), e.g. `CreateFromDeal`, or * for all such API controllers of the app.')),
    ]);
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate('Add Permission');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);
    return $description;
  }

  /**
   * Only administrators can read and manage permissions of API keys (see Loader::ADMIN_ONLY_PERMISSION).
   *
   * @param array $record
   *
   * @return array
   */
  public function getPermissions(array $record): array
  {
    if (!$this->permissionsManager()->isActiveUserAdministrator()) return [false, false, false, false];
    return parent::getPermissions($record);
  }

  /**
   * Only administrators can create permissions of API keys. Validates the app and the controller.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeCreate(array $record): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    return parent::onBeforeCreate($this->validateTarget($record));
  }

  /**
   * Only administrators can update permissions of API keys. Validates the app and the controller.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeUpdate(array $record): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    return parent::onBeforeUpdate($this->validateTarget($record));
  }

  /**
   * Only administrators can delete permissions of API keys.
   *
   * @param int $id
   *
   * @return int
   */
  public function onBeforeDelete(int $id): int
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    return parent::onBeforeDelete($id);
  }

  /**
   * Normalizes and validates the app and the controller of a saved record: the app must be enabled, and the controller must be
   * an API controller of the app, or Validator::ALL_CONTROLLERS for all API controllers of the app.
   * Skipped if the record does not contain both columns.
   *
   * @param array $record
   *
   * @throws GeneralException If the app or the controller is not valid.
   *
   * @return array The record with the app and the controller trimmed.
   */
  public function validateTarget(array $record): array
  {
    if (!array_key_exists('app', $record) || !array_key_exists('controller', $record)) return $record;

    $record['app'] = trim((string) $record['app'], " \\\t\n\r");
    $record['controller'] = trim((string) $record['controller'], " \\\t\n\r");

    if ($this->appManager()->getApp($record['app']) === null) {
      throw new GeneralException($this->translate('The app {{ app }} is not enabled.', ['app' => $record['app']]));
    }

    $isAllControllers = $record['controller'] === Validator::ALL_CONTROLLERS;
    if (!$isAllControllers && !$this->getService(Validator::class)->isApiController($record['app'], $record['controller'])) {
      throw new GeneralException($this->translate(
        '{{ controller }} is not an API controller of the app {{ app }} with REST access enabled.',
        ['controller' => $record['controller'], 'app' => $record['app']]
      ));
    }

    return $record;
  }

}
