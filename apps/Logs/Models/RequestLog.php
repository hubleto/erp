<?php

namespace Hubleto\App\Community\Logs\Models;

use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\App\Community\Auth\Models\User;

/**
 * Log of requests of signed-in users. Written by Services\RequestLogger.
 */
class RequestLog extends \Hubleto\Erp\Model
{
  public string $table = 'logs_requests';
  public string $recordManagerClass = RecordManagers\RequestLog::class;
  public bool $disableAuditLog = true;

  public array $relations = [
    'USER' => [ self::BELONGS_TO, User::class, 'id_user', 'id' ],
  ];

  /**
   * Describes columns of the model.
   *
   * @return array
   */
  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'datetime' => (new DateTime($this, $this->translate('Time')))->setRequired(),
      'ip' => (new Varchar($this, $this->translate('IP')))->setRequired(),
      'route' => (new Varchar($this, $this->translate('Route')))->setRequired(),
      'params' => (new Varchar($this, $this->translate('Params'))),
      'message' => (new Varchar($this, $this->translate('Message'))),
      'id_user' => (new Lookup($this, $this->translate('User'), User::class))->setReactComponent('InputUserSelect')->setRequired(),
    ]);
  }

  /**
   * Describes the table: read-only, newest first.
   *
   * @return \Hubleto\Framework\Description\Table
   */
  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();
    $description->columns['id'] = $this->columns['id'];
    $description->permissions['canCreate'] = false;
    $description->permissions['canUpdate'] = false;
    $description->permissions['canDelete'] = false;
    $description->ui['orderBy'] = 'datetime desc';

    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    return $description;
  }

  /**
   * Describes the form: read-only.
   *
   * @return \Hubleto\Framework\Description\Form
   */
  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();
    $description->ui['readonly'] = true;
    $description->permissions['canCreate'] = false;
    $description->permissions['canDelete'] = false;
    $description->permissions['canUpdate'] = false;
    return $description;
  }

}
