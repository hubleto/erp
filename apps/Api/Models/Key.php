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
use Hubleto\Framework\Db\Column\Virtual;
use Hubleto\App\Community\Projects\Models\Project;
use Hubleto\App\Community\Auth\Models\User;
use Hubleto\Framework\Exceptions\GeneralException;
use Hubleto\App\Community\Api\Services\IpFilter;
use Hubleto\App\Community\Api\Services\OnBehalfOf;
use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\Erp\Services\CompanyContext;

use Hubleto\App\Community\Workflow\Models\Workflow;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;

class Key extends \Hubleto\Erp\Model
{
  /** Rate limit of new keys: calls per period (`rate_limit_period`, default 1 minute). Existing keys have 0 (unlimited). */
  public const DEFAULT_RATE_LIMIT_MAX_REQUESTS = 60;

  public string $table = 'api_keys';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Key::class;
  public ?string $lookupSqlValue = 'concat(ifnull(nullif({%TABLE%}.name, ""), "-"), " (", ifnull({%TABLE%}.key_prefix, "-"), " ...)")';
  public ?string $lookupUrlDetail = 'api/keys/{%ID%}';

  public array $relations = [
    'PERMISSIONS' => [ self::HAS_MANY, Permission::class, 'id_key', 'id'],
    'ON_BEHALF_OF_USER' => [ self::BELONGS_TO, User::class, 'id_on_behalf_of_user', 'id' ],
    'ON_BEHALF_OF_COMPANY' => [ self::BELONGS_TO, Company::class, 'id_on_behalf_of_company', 'id' ],
  ];

  /**
   * [Description for describeColumns]
   *
   * @return array
   * 
   */
  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'name' => (new Varchar($this, $this->translate('Name')))
        ->setDefaultVisible()
        ->setHint($this->translate('Name of the key, to recognize it. E.g. the name of the integration using the key.')),
      // only the hash of the key is stored (`key_hash`, see Services\KeyGenerator). It is not a column of the model,
      // so it is not loaded to forms and tables and can not be changed by saving the form.
      'key_prefix' => (new Varchar($this, $this->translate('Key')))
        ->setDefaultVisible()
        ->setReadonly()
        ->setHint($this->translate('Beginning of the key, to recognize it. Only the hash of the key is stored, the key itself is shown only once, when it is generated.')),
      'valid_from' => (new DateTime($this, $this->translate('Valid from')))
        ->setHint($this->translate('If set, the key can not be used before this time. E.g. for a successor of a rotated key.')),
      'valid_until' =>(new DateTime($this, $this->translate('Valid until')))->setDefaultVisible()->setDefaultValue(date("Y-m-d H:i:s", strtotime("+14 days"))),
      'is_enabled' => (new Boolean($this, $this->translate('Enabled')))->setDefaultValue(true)->setDefaultVisible(),
      'id_on_behalf_of_user' => (new Lookup($this, $this->translate('On behalf of user'), User::class))
        ->setReactComponent('InputUserSelect')
        ->setRequired()
        ->setDefaultVisible()
        ->setHint($this->translate(
          'API calls made with this key run as this user. The user\'s roles and permissions decide '
          . 'which data the calls can read and change, and records created by the calls are owned by this user '
          . '(e.g. owner of an activity, issuer of an invoice). Use a dedicated user for each integration '
          . '(e.g. "API - E-shop") with a role that grants only what the integration needs. '
          . 'Administrators can not be selected. If this user is deactivated, the key stops working.'
        )),
      'id_on_behalf_of_company' => (new Lookup($this, $this->translate('On behalf of company'), Company::class))
        ->setRequired()
        ->setDefaultVisible()
        ->setHint($this->translate(
          'API calls made with this key run in this company, regardless of the active company of the user: '
          . 'records are read and created in this company, and the user\'s apps and permissions set for this company apply. '
          . 'The user must have access to this company (Settings > Users).'
        )),
      'oauth_client_id' => (new Varchar($this, $this->translate('OAuth client ID')))
        ->setHint($this->translate(
          'Used only when OAuth is configured (API > Settings). Recommended. The access token sent with the API calls must be issued '
          . 'to this client of the OAuth server. If empty, tokens of any client of the OAuth server are accepted with this key.'
        )),
      'oauth_required_scope' => (new Varchar($this, $this->translate('OAuth required scope')))
        ->setHint($this->translate(
          'Used only when OAuth is configured (API > Settings). If set, the access token sent with the API calls must have this scope.'
        )),
      'rate_limit_max_requests' => (new Integer($this, $this->translate('Rate limit')))
        ->setDefaultValue(self::DEFAULT_RATE_LIMIT_MAX_REQUESTS)
        ->setHint($this->translate(
          'Maximum number of API calls with this key in one period. 0 = unlimited. '
          . 'Further calls are refused with HTTP status 429 until older calls leave the period.'
        )),
      'rate_limit_period' => (new Integer($this, $this->translate('Rate limit period')))
        ->setEnumValues([
          60 => $this->translate('per minute'),
          3600 => $this->translate('per hour'),
          86400 => $this->translate('per day'),
        ])
        ->setDefaultValue(60),
      'notes' => (new Text($this, $this->translate('Notes'))),
      'ip_address_blacklist' => (new Text($this, $this->translate('IP Address blacklist')))
        ->setHint($this->translate(
          'API calls from these addresses are refused, even if they are in the whitelist. One IP address or CIDR range per line '
          . '(or separated by commas), e.g. 203.0.113.7, 10.0.0.0/8, 2001:db8::/32. Text after # is a comment.'
        )),
      'ip_address_whitelist' => (new Text($this, $this->translate('IP Address whitelist')))
        ->setHint($this->translate(
          'If not empty, API calls are allowed only from these addresses. One IP address or CIDR range per line '
          . '(or separated by commas), e.g. 203.0.113.7, 10.0.0.0/8, 2001:db8::/32. Text after # is a comment. '
          . 'App-wide lists are in API > Settings.'
        )),
      'id_created_by' => (new Lookup($this, $this->translate('Created by'), User::class))->setReactComponent('InputUserSelect')->setDefaultVisible()->setRequired()->setDefaultValue($this->authProvider()->getUserId()),
      'created' => (new DateTime($this, $this->translate('Created')))->setReadonly()->setDefaultValue(date("Y-m-d H:i:s")),
    ]);
  }

  /**
   * [Description for describeTable]
   *
   * @return \Hubleto\Framework\Description\Table
   * 
   */
  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate('Add Key');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    return $description;
  }

  /**
   * [Description for describeForm]
   *
   * @return \Hubleto\Framework\Description\Form
   * 
   */
  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    return parent::describeForm();
  }

  /**
   * Only administrators can read and manage API keys (see Loader::ADMIN_ONLY_PERMISSION).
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
   * Only administrators can create API keys. Validates the on-behalf-of user and company.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeCreate(array $record): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    $this->validateOnBehalfOfUser($record);
    $this->validateOnBehalfOfCompany($record);
    $this->validateIpLists($record);
    $this->validateRateLimit($record);
    return parent::onBeforeCreate($record);
  }

  /**
   * Only administrators can update API keys. Validates the on-behalf-of user and company.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeUpdate(array $record): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();
    $this->validateOnBehalfOfUser($record);
    $this->validateOnBehalfOfCompany($record);
    $this->validateIpLists($record);
    $this->validateRateLimit($record);
    return parent::onBeforeUpdate($record);
  }

  /**
   * Only administrators can delete API keys.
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
   * Validates `id_on_behalf_of_user` of a saved record: it must be an active user that is not an administrator,
   * because API calls run as this user (see AuthProvider::startActAs()). Skipped if the record does not contain the column.
   *
   * @param array $record
   *
   * @throws GeneralException If the user is not set, does not exist, is not active or is an administrator.
   *
   * @return void
   */
  public function validateOnBehalfOfUser(array $record): void
  {
    if (!array_key_exists('id_on_behalf_of_user', $record)) return;

    $idUser = (int) $record['id_on_behalf_of_user'];
    if ($idUser <= 0) {
      throw new GeneralException($this->translate('Select the user on behalf of whom the API calls run.'));
    }

    /** @disregard P1013 */
    $user = $this->authProvider()->createUserModel()->loadUser($idUser);
    if (empty($user['id'])) {
      throw new GeneralException($this->translate('The user on behalf of whom the API calls run must be active.'));
    }

    if ($this->permissionsManager()->isAdministrator((array) ($user['ROLES'] ?? []), (int) ($user['type'] ?? 0))) {
      throw new GeneralException($this->translate('The user on behalf of whom the API calls run can not be an administrator.'));
    }
  }

  /**
   * Validates the column id_on_behalf_of_company of a saved record: the company must exist and the on-behalf-of user
   * must have access to it (Settings > Users, see CompanyContext::hasAccessToCompany()), because API calls run in this company.
   * Skipped if the record contains neither the company nor the user.
   *
   * @param array $record
   *
   * @throws GeneralException If the company is not set or does not exist, or the user has no access to it.
   *
   * @return void
   */
  public function validateOnBehalfOfCompany(array $record): void
  {
    if (!array_key_exists('id_on_behalf_of_company', $record) && !array_key_exists('id_on_behalf_of_user', $record)) return;

    $idCompany = (int) ($record['id_on_behalf_of_company'] ?? 0);
    if ($idCompany <= 0) {
      throw new GeneralException($this->translate('Select the company on behalf of which the API calls run.'));
    }

    /** @var OnBehalfOf */
    $onBehalfOf = $this->getService(OnBehalfOf::class);
    $company = $onBehalfOf->loadCompany($idCompany);
    if ($company === null) {
      throw new GeneralException($this->translate('The company on behalf of which the API calls run does not exist.'));
    }

    $idUser = (int) ($record['id_on_behalf_of_user'] ?? 0);
    if ($idUser <= 0) return; // reported by validateOnBehalfOfUser()

    $authProvider = $this->authProvider();
    /** @disregard P1013 */
    $user = $authProvider->normalizeUserProfile((array) $authProvider->createUserModel()->loadUser($idUser));

    /** @var CompanyContext */
    $companyContext = $this->getService(CompanyContext::class);
    if (!$companyContext->hasAccessToCompany($user, $idCompany)) {
      throw new GeneralException($this->translate(
        'The user on behalf of whom the API calls run has no access to the company {{ company }}. Give the user access in Settings > Users.',
        ['company' => (string) ($company['name'] ?? '')]
      ));
    }
  }

  /**
   * Validates the IP lists of a saved record: each entry must be an IP address or a CIDR range (see Services\IpFilter).
   *
   * @param array $record
   *
   * @throws GeneralException If a list contains an invalid entry.
   *
   * @return void
   */
  public function validateIpLists(array $record): void
  {
    /** @var IpFilter */
    $ipFilter = $this->getService(IpFilter::class);

    foreach (['ip_address_whitelist', 'ip_address_blacklist'] as $column) {
      $invalidEntries = $ipFilter->getInvalidEntries((string) ($record[$column] ?? ''));
      if (count($invalidEntries) > 0) {
        throw new GeneralException($this->translate(
          'Invalid IP address or CIDR range: {{ entries }}',
          ['entries' => implode(', ', $invalidEntries)]
        ));
      }
    }
  }

  /**
   * Validates the rate limit of a saved record: the maximum must not be negative and the period must be one of the offered values.
   * Skipped for columns that the record does not contain.
   *
   * @param array $record
   *
   * @throws GeneralException If the rate limit is not valid.
   *
   * @return void
   */
  public function validateRateLimit(array $record): void
  {
    if (array_key_exists('rate_limit_max_requests', $record) && (int) $record['rate_limit_max_requests'] < 0) {
      throw new GeneralException($this->translate('Rate limit can not be negative. Use 0 for unlimited.'));
    }

    if (
      array_key_exists('rate_limit_period', $record)
      && !array_key_exists((int) $record['rate_limit_period'], $this->getColumn('rate_limit_period')->getEnumValues())
    ) {
      throw new GeneralException($this->translate('Invalid rate limit period.'));
    }
  }

}
