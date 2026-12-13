<?php

namespace Hubleto\App\Community\Automat\Models;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Varchar;

/**
 * Log of automats: messages written by actions of automats (see Services\ActionHelper::log()).
 * Entries are created only by the application. Users can only browse them.
 */
class Log extends \Hubleto\Erp\Model
{
  const LEVEL_DEBUG = 'debug';
  const LEVEL_INFO = 'info';
  const LEVEL_WARNING = 'warning';
  const LEVEL_ERROR = 'error';

  const ENUM_LEVELS = [
    self::LEVEL_DEBUG => 'Debug',
    self::LEVEL_INFO => 'Info',
    self::LEVEL_WARNING => 'Warning',
    self::LEVEL_ERROR => 'Error',
  ];

  const ENUM_LEVELS_CSS_CLASSES = [
    self::LEVEL_DEBUG => 'bg-gray-200',
    self::LEVEL_INFO => 'bg-blue-200',
    self::LEVEL_WARNING => 'bg-yellow-300',
    self::LEVEL_ERROR => 'bg-red-300',
  ];

  public string $table = 'automats_logs';
  public string $recordManagerClass = RecordManagers\Log::class;
  public ?string $lookupSqlValue = 'concat("#", {%TABLE%}.id, " ", {%TABLE%}.message)';
  public ?string $lookupUrlDetail = 'automats/logs/{%ID%}';

  /** Entries of this log are not written to the audit log. */
  public bool $disableAuditLog = true;

  public array $relations = [
    'AUTOMAT' => [ self::BELONGS_TO, Automat::class, 'id_automat', 'id' ],
    'USER' => [ self::BELONGS_TO, User::class, 'id_user', 'id' ],
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'logged_on' => (new DateTime($this, $this->translate('Logged on')))->setReadonly()->setDefaultVisible()
        ->setDefaultValue(date('Y-m-d H:i:s')),
      'level' => (new Varchar($this, $this->translate('Level')))->setReadonly()->setDefaultVisible()
        ->setEnumValues(array_map(fn($level) => $this->translate($level), self::ENUM_LEVELS))
        ->setEnumCssClasses(self::ENUM_LEVELS_CSS_CLASSES)
        ->setDefaultValue(self::LEVEL_INFO),
      'id_automat' => (new Lookup($this, $this->translate('Automat'), Automat::class))->setFkOnDelete('SET NULL')
        ->setReadonly()->setDefaultVisible(),
      'action' => (new Varchar($this, $this->translate('Action')))->setReadonly()->setDefaultVisible()
        ->setHint($this->translate('Class of the action which wrote the message.')),
      'message' => (new Text($this, $this->translate('Message')))->setReadonly()->setDefaultVisible(),
      'record_model' => (new Varchar($this, $this->translate('Record model')))->setReadonly()
        ->setHint($this->translate('Model of the record the automat was run for.')),
      'record_id' => (new Integer($this, $this->translate('Record ID')))->setReadonly(),
      'id_user' => (new Lookup($this, $this->translate('User'), User::class))->setFkOnDelete('SET NULL')
        ->setReactComponent('InputUserSelect')->setReadonly()->setDefaultVisible()
        ->setHint($this->translate('User who triggered the automat.')),
    ]);
  }

  /**
   * Record permissions [create, read, update, delete]. Entries are written by the application
   * (record manager's recordCreate() does not check permissions), users can only read them.
   */
  public function getPermissions(array $record): array
  {
    $permissions = parent::getPermissions($record);
    $permissions[0] = false;
    $permissions[2] = false;
    $permissions[3] = false;
    return $permissions;
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();

    $description->ui['title'] = '';
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'footer']);

    // log of one automat (nested table in the automat form): the automat is the same in all rows
    if ($this->router()->urlParamAsInteger('idAutomat') > 0) {
      unset($description->columns['id_automat']);
    }
    $description->permissions['canCreate'] = false;
    $description->permissions['canUpdate'] = false;
    $description->permissions['canDelete'] = false;

    return $description;
  }

  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();

    $description->ui['readonly'] = true;
    $description->permissions['canCreate'] = false;
    $description->permissions['canUpdate'] = false;
    $description->permissions['canDelete'] = false;

    return $description;
  }

}
