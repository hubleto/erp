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


/**
 * Log of API calls (api/call), written by Controllers\Call. Also used to count calls for the rate limits (see Services\RateLimiter).
 */
class Usage extends \Hubleto\Erp\Model
{
  /** The call is running (the row is inserted before the target controller runs and updated after it). */
  public const STATUS_PENDING = 0;
  /** The target controller ran successfully. */
  public const STATUS_SUCCESS = 1;
  /** The target controller returned an error, or an unexpected error occurred. */
  public const STATUS_ERROR = 2;
  /** The call was refused (invalid parameters, API key, IP address, OAuth token or permissions). */
  public const STATUS_DENIED = 3;
  /** The call was refused, because the rate limit of the API key was exceeded. */
  public const STATUS_RATE_LIMITED = 4;

  public string $table = 'api_usages';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Usage::class;
  public ?string $lookupSqlValue = 'concat("Api usage #", {%TABLE%}.id)';
  public ?string $lookupUrlDetail = 'api/usages/{%ID%}';

  public array $relations = [
    'KEY' => [ self::BELONGS_TO, Key::class, 'id_key', 'id' ],
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'id_key' => (new Lookup($this, $this->translate('Key'), Key::class))->setDefaultVisible()->setReadonly(),
      'app' => (new Varchar($this, $this->translate('App')))->setDefaultVisible()->addIndex('INDEX `app` (`app`)')->setReadonly(),
      'controller' => (new Varchar($this, $this->translate('Controller')))->setDefaultVisible()->addIndex('INDEX `controller` (`controller`)')->setReadonly(),
      'used_on' => (new DateTime($this, $this->translate('Used on')))->setDefaultVisible()->setDefaultValue(date("Y-m-d H:i:s"))->setReadonly(),
      'ip_address' => (new Varchar($this, $this->translate('IP address')))->setDefaultVisible()->addIndex('INDEX `ip_address` (`ip_address`)')->setReadonly(),
      'status' => (new Varchar($this, $this->translate('Status')))
        ->setDefaultVisible()
        ->setReadonly()
        ->setEnumValues([
          self::STATUS_PENDING => $this->translate('Running'),
          self::STATUS_SUCCESS => $this->translate('Success'),
          self::STATUS_ERROR => $this->translate('Error'),
          self::STATUS_DENIED => $this->translate('Denied'),
          self::STATUS_RATE_LIMITED => $this->translate('Rate limited'),
        ])
      ,
      'http_status' => (new Integer($this, $this->translate('HTTP status')))->setDefaultVisible()->setReadonly(),
      'error' => (new Varchar($this, $this->translate('Error')))->setDefaultVisible()->setReadonly(),
      'duration_ms' => (new Integer($this, $this->translate('Duration (ms)')))->setReadonly(),
      'user_agent' => (new Varchar($this, $this->translate('User agent')))->setReadonly(),
      'request_id' => (new Varchar($this, $this->translate('Request ID')))
        ->setReadonly()
        ->setHint($this->translate('Sent to the caller in the header X-Request-Id, to find the call in this log.')),
    ]);
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate('Add Usage');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);
    return $description;
  }

  /**
   * Only administrators can read the usage log of API keys (see Loader::ADMIN_ONLY_PERMISSION).
   * Records are written by Controllers\Call (via recordCreate(), which does not check these permissions).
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

}
