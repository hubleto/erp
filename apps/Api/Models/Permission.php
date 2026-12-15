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
      'app' => (new Varchar($this, $this->translate('App')))->setDefaultVisible()->setRequired()->setHint($this->translate('Namespace of the app, e.g. `Hubleto\App\Community\Deals`.'))->setDefaultVisible(),
      'controller' => (new Varchar($this, $this->translate('Controller')))->setDefaultVisible()->setRequired()->setDefaultVisible(),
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
   * Only administrators can create permissions of API keys.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeCreate(array $record): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    return parent::onBeforeCreate($record);
  }

  /**
   * Only administrators can update permissions of API keys.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeUpdate(array $record): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    return parent::onBeforeUpdate($record);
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

}
