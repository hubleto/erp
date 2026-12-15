<?php

namespace Hubleto\App\Community\Automat\Models;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Automat\Services\Integrations;
use Hubleto\App\Community\Automat\Automats\Triggers\OnModelAfterUpdate;
use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Integer;

class Automat extends \Hubleto\Erp\Model
{
  public string $table = 'automats';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Automat::class;
  public ?string $lookupSqlValue = '{%TABLE%}.name';

  public array $relations = [
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'name' => (new Varchar($this, $this->translate('Name')))->setRequired()->setDefaultVisible(),
      'is_enabled' => (new Boolean($this, $this->translate('Enabled')))->setDefaultVisible()
        ->setDefaultValue(true)
        ->setHint($this->translate('Only enabled automats are run. Disable an automat to stop it without deleting it.')),
      // Available triggers are registered by apps (Services\Integrations::addTrigger()), see loadTriggers().
      'trigger' => (new Varchar($this, $this->translate('Trigger')))->setRequired()->setDefaultVisible()
        ->setDefaultValue(OnModelAfterUpdate::TRIGGER)
        ->setHint($this->translate('Event which starts evaluation of this automat.')),
      'model' => (new Varchar($this, $this->translate('Record model')))->setDefaultVisible()
        ->setDefaultValue('')
        ->setHint($this->translate('Model of records this automat is evaluated for. Leave empty to evaluate it for records of any model.')),
      'execution_order' => (new Integer($this, $this->translate('Execution order')))->setRequired()->setDefaultVisible()
        ->setDefaultValue(1)
        ->setHint($this->translate('Automats with the same trigger are evaluated from the lowest to the highest number.')),
      'description' => (new Varchar($this, $this->translate('Description')))->setDefaultVisible(),
      'conditions' => (new Json($this, $this->translate('Conditions')))->setDefaultVisible()->setDefaultValue('[]'),
      'actions' => (new Json($this, $this->translate('Actions')))->setDefaultVisible()->setDefaultValue('[]'),
    ]);
  }

  /**
   * Returns record models (models of enabled apps) which an automat can be limited to.
   * Built only when the UI is described, because it instantiates all models.
   *
   * @return array<string, string> [ 'fully\qualified\ModelClass' => 'App name > Model' ]
   */
  public function getRecordModelEnumValues(): array
  {
    $recordModels = [];
    foreach ($this->appManager()->getEnabledApps() as $app) {
      $appName = (string) ($app->manifest['name'] ?? '');
      foreach ($app->getAvailableModelClasses() as $modelClass) {
        $shortName = substr((string) strrchr('\\' . $modelClass, '\\'), 1);
        $recordModels[$modelClass] = ($appName == '' ? '' : $appName . ' > ') . $shortName;
      }
    }
    asort($recordModels, SORT_NATURAL | SORT_FLAG_CASE);

    return array_merge(['' => $this->translate('-- Any record model --')], $recordModels);
  }

  /**
   * Fills the list of available record models into the `model` column.
   *
   * @return void
   */
  protected function loadRecordModels(): void
  {
    $column = $this->getColumns()['model'] ?? null;
    if ($column && empty($column->getEnumValues())) {
      $column->setEnumValues($this->getRecordModelEnumValues());
    }
  }

  /**
   * Fills titles of triggers provided by enabled apps into the `trigger` column.
   * Built only when the UI is described.
   *
   * @return void
   */
  protected function loadTriggers(): void
  {
    $column = $this->getColumns()['trigger'] ?? null;
    if (!$column || !empty($column->getEnumValues())) return;

    $enumValues = [];
    foreach ($this->getService(Integrations::class)->getTriggers() as $trigger => $definition) {
      $enumValues[$trigger] = ($definition['app'] == '' ? '' : $definition['app'] . ' > ') . $definition['title'];
    }

    if (!empty($enumValues)) $column->setEnumValues($enumValues);
  }

  /**
   * Only administrators can create, modify and delete automats. Other users can only read them.
   */
  public function isUserAllowedToModify(): bool
  {
    return $this->authProvider()->getUserType() == User::TYPE_ADMINISTRATOR;
  }

  /**
   * Record permissions [create, read, update, delete]. Checked by the record manager when saving or deleting.
   */
  public function getPermissions(array $record): array
  {
    $permissions = parent::getPermissions($record);

    if (!$this->isUserAllowedToModify()) {
      $permissions[0] = false;
      $permissions[2] = false;
      $permissions[3] = false;
    }

    return $permissions;
  }

  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $this->loadRecordModels();
    $this->loadTriggers();
    $description = parent::describeForm();

    if (!$this->isUserAllowedToModify()) {
      $description->permissions['canCreate'] = false;
      $description->permissions['canUpdate'] = false;
      $description->permissions['canDelete'] = false;
    }

    return $description;
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $this->loadRecordModels();
    $this->loadTriggers();
    $description = parent::describeTable();

    // $description->ui['title'] = 'Automats';
    $description->ui['addButtonText'] = $this->translate('Add automat');
    $description->ui['showHeader'] = true;
    $description->ui['showFulltextSearch'] = true;
    $description->ui['showFooter'] = false;

    if (!$this->isUserAllowedToModify()) {
      $description->permissions['canCreate'] = false;
      $description->permissions['canUpdate'] = false;
      $description->permissions['canDelete'] = false;
    }

    return $description;
  }

}
