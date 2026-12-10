<?php

namespace Hubleto\App\Community\Automat\Models;

use Hubleto\Framework\Db\Column\Json;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Integer;

class Automat extends \Hubleto\Erp\Model
{
  const TRIGGER_ON_MODEL_AFTER_UPDATE = 'onModelAfterUpdate';
  const TRIGGER_ON_AFTER_USER_SIGN_IN = 'onAfterUserSignIn';

  const ENUM_TRIGGERS = [
    self::TRIGGER_ON_MODEL_AFTER_UPDATE => 'onModelAfterUpdate',
    self::TRIGGER_ON_AFTER_USER_SIGN_IN => 'onAfterUserSignIn',
  ];

  public string $table = 'automats';
  public string $recordManagerClass = RecordManagers\Automat::class;
  public ?string $lookupSqlValue = '{%TABLE%}.name';

  public array $relations = [
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'name' => (new Varchar($this, $this->translate('Name')))->setRequired()->setDefaultVisible(),
      'trigger' => (new Varchar($this, $this->translate('Trigger')))->setRequired()->setDefaultVisible()->setEnumValues(self::ENUM_TRIGGERS)
        ->setDefaultValue('onModelAfterUpdate')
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

  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $this->loadRecordModels();
    return parent::describeForm();
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $this->loadRecordModels();
    $description = parent::describeTable();

    // $description->ui['title'] = 'Automats';
    $description->ui['addButtonText'] = $this->translate('Add automat');
    $description->ui['showHeader'] = true;
    $description->ui['showFulltextSearch'] = true;
    $description->ui['showFooter'] = false;

    return $description;
  }

}
