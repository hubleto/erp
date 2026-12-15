<?php

namespace Hubleto\App\Community\Mail\Models;

use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Password;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Color;
use Hubleto\Framework\Db\Column\Lookup;

use Hubleto\App\Community\Auth\Models\User;

use Hubleto\App\Community\Crypto\KeyManager;
use Hubleto\App\Community\Settings\Models\Company;

class Account extends \Hubleto\Erp\Model
{

  public string $table = 'mails_accounts';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Account::class;
  public ?string $lookupSqlValue = '{%TABLE%}.name';
  public ?string $lookupUrlAdd = 'mail/accounts/add';
  public ?string $lookupUrlDetail = 'mail/accounts/{%ID%}';

  public array $relations = [
    'OWNER' => [ self::BELONGS_TO, User::class, 'id_owner', 'id'],
    'MANAGER' => [ self::BELONGS_TO, User::class, 'id_manager', 'id'],
    'COMPANY' => [ self::BELONGS_TO, Company::class, 'id_company', 'id' ],
    'MAILBOXES' => [ self::HAS_MANY, Mailbox::class, 'id_account', 'id'],
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'name' => (new Varchar($this, $this->translate('Name')))->setRequired()->setCssClass('font-bold'),
      'color' => (new Color($this, $this->translate('Color'))),
      'id_owner' => (new Lookup($this, $this->translate('Owner'), User::class))->setReactComponent('InputUserSelect')->setDefaultValue($this->authProvider()->getUserId()),
      'id_manager' => (new Lookup($this, $this->translate('Manager'), User::class))->setReactComponent('InputUserSelect')->setDefaultValue($this->authProvider()->getUserId()),
      'id_company' => new Lookup($this, $this->translate('Company'), Company::class)->setRequired()->setDefaultValue($this->authProvider()->getUser()['id_active_company']),
      'sender_email' => (new Varchar($this, $this->translate('Sender email address'))),
      'sender_name' => (new Varchar($this, $this->translate('Sender name'))),
      'max_attachment_size' => (new Decimal($this, $this->translate('Max. attachment size')))->setUnit("MB"),
      'imap_host' => (new Varchar($this, $this->translate('IMAP host'))),
      'imap_port' => (new Integer($this, $this->translate('IMAP port'))),
      'imap_encryption' => (new Varchar($this, $this->translate('IMAP encryption')))->setEnumValues(['ssl' => 'ssl', 'tls' => 'tls']),
      'imap_username' => (new Varchar($this, $this->translate('IMAP username'))),
      'imap_password' => (new Password($this, $this->translate('IMAP password'))),
      'smtp_host' => (new Varchar($this, $this->translate('SMTP host'))),
      'smtp_port' => (new Integer($this, $this->translate('SMTP port'))),
      'smtp_encryption' => (new Varchar($this, $this->translate('SMTP encryption')))->setEnumValues(['ssl' => 'ssl', 'tls' => 'tls']),
      'smtp_username' => (new Varchar($this, $this->translate('SMTP username'))),
      'smtp_password' => (new Password($this, $this->translate('SMTP password'))),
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

    $description->ui['addButtonText'] = $this->translate('Add account');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    return $description;
  }

  public function encryptPassword(string $original): string
  {
    return KeyManager::encryptString($original);
  }

  public function decryptPassword(string $encrypted): string
  {
    return KeyManager::decryptString($encrypted);
  }

}
