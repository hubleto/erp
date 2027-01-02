<?php

namespace Hubleto\App\Community\Auth\Models;

use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\App\Community\Settings\Models\UserHasCompany;
use Hubleto\Framework\Exceptions\GeneralException;
use Hubleto\App\Community\Auth\Models\UserHasRole;
use Hubleto\Erp\Model;
use Hubleto\Framework\Db\Column\Image;
use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Password;
use Hubleto\Framework\Db\Column\Varchar;

use Hubleto\Framework\Models\User as UserModel;
use Hubleto\Framework\Interfaces\UserModelInterface;

class User extends UserModel implements UserModelInterface
{

  public const int TYPE_NOT_SPECIFIED = 0;
  public const int TYPE_ADMINISTRATOR = 1;
  public const int TYPE_CHIEF_OFFICER = 2;
  public const int TYPE_MANAGER = 3;
  public const int TYPE_EMPLOYEE = 4;
  public const int TYPE_ASSISTANT = 5;
  public const int TYPE_EXTERNAL = 6;

  public const TYPE_ENUM_VALUES = [
    self::TYPE_NOT_SPECIFIED => '---',
    self::TYPE_ADMINISTRATOR => 'Administrator',
    self::TYPE_CHIEF_OFFICER => 'Chief Officer',
    self::TYPE_MANAGER => 'Manager',
    self::TYPE_EMPLOYEE => 'Employee',
    self::TYPE_ASSISTANT => 'Assistant',
    self::TYPE_EXTERNAL => 'External',
  ];

  public const ENUM_LANGUAGES = [
    'en' => 'English',
    'de' => 'Deutsch',
    'fr' => 'Francais',
    'es' => 'Español',
    'sk' => 'Slovensky',
    'cs' => 'Česky',
    'pl' => 'Polski',
    'ro' => 'Română',
  ];

  public string $table = 'users';
  public bool $readonlyWhileUserActingIsActive = true;
  public bool $modifiableOnlyByAdministrator = true;
  public string $recordManagerClass = RecordManagers\User::class;
  public ?string $lookupSqlValue = 'ifnull({%TABLE%}.nick, {%TABLE%}.email)';

  public string $translationContext = 'Hubleto\\App\\Community\\Settings\\Loader::Models\\User';
  public string $permission = 'Hubleto/App/Community/Settings/Loader::Models/User';
  public array $rolePermissions = [ ];

  public array $relations = [
    'COMPANIES' => [ self::HAS_MANY, UserHasCompany::class, 'id_user', 'id' ],
  ];

  public ?array $junctions = [
    'roles' => [
      'junctionModel' => UserHasRole::class,
      'masterKeyColumn' => 'id_user',
      'optionKeyColumn' => 'id_role',
    ],
    'tokens' => [
      'junctionModel' => UserHasToken::class,
      'masterKeyColumn' => 'id_user',
      'optionKeyColumn' => 'id_token',
    ],
  ];

  public function indexes(array $indexes = []): array
  {
    return parent::indexes([
      "login" => [
        "type" => "unique",
        "columns" => [
          "login" => [
            "order" => "asc",
          ],
        ],
      ],
    ]);
  }

  public function __construct()
  {
    parent::__construct();

    /** @var Token $tokenModel */
    $tokenModel = $this->getModel(Token::class);

    if (!$tokenModel->isTokenTypeRegistered(Token::TOKEN_TYPE_USER_FORGOT_PASSWORD)) {
      $tokenModel->registerTokenType(Token::TOKEN_TYPE_USER_FORGOT_PASSWORD);
    }

    if (!$tokenModel->isTokenTypeRegistered(Token::TOKEN_TYPE_USER_REMEMBER_ME)) {
      $tokenModel->registerTokenType(Token::TOKEN_TYPE_USER_REMEMBER_ME);
    }

    if (!$tokenModel->isTokenTypeRegistered(Token::TOKEN_TYPE_USER_SIGN_IN_CODE)) {
      $tokenModel->registerTokenType(Token::TOKEN_TYPE_USER_SIGN_IN_CODE);
    }
  }

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'login' => new Varchar($this, $this->translate('Login')),
      'password' => new Password($this, $this->translate('Password')),
      'is_active' => new Boolean($this, $this->translate('Active')),
      'force_signout' => (new Boolean($this, $this->translate('Force signout')))->setHidden(),
      'last_login_time' => new DateTime($this, $this->translate('Time of last login')),
      'last_login_ip' => new Varchar($this, $this->translate('Last login IP')),
      'last_access_time' => new DateTime($this, $this->translate('Time of last access')),
      'last_access_ip' => new Varchar($this, $this->translate('Last access IP')),
      'type' => (new Integer($this, $this->translate('Type')))->setEnumValues(array_map(fn($v) => $this->translate($v), self::TYPE_ENUM_VALUES)),
      'first_name' => (new Varchar($this, $this->translate('First name'))),
      'last_name' => (new Varchar($this, $this->translate('Last name'))),
      'nick' => (new Varchar($this, $this->translate('Nick'))),
      'email' => (new Varchar($this, $this->translate('Email')))->setRequired(),
      'position' => (new Varchar($this, $this->translate('Position'))),
      'phone_1' => (new Varchar($this, $this->translate('Phone number #1'))),
      'phone_2' => (new Varchar($this, $this->translate('Phone number #2'))),
      'photo' => (new Image($this, $this->translate('Photo'))),
      'language' => (new Varchar($this, $this->translate('Language')))->setEnumValues(self::ENUM_LANGUAGES)->setRequired(),
      'timezone' => (new Varchar($this, $this->translate('Timezone')))->setPredefinedValues($this->locale()->getTimezones()),
      'id_active_company' => (new Lookup($this, $this->translate("Active company"), Company::class)),
      'apps' => (new Json($this, $this->translate('Apps'))),
      'permissions' => (new Json($this, $this->translate('Permissions'))),
      'password_last_change' => new DateTime($this, $this->translate('Password last change')),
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

    unset($description->columns['password']);

    $description->ui['title'] = '';
    $description->ui['addButtonText'] = $this->translate('Add User');
    $description->ui['showHeader'] = true;
    $description->ui['showFulltextSearch'] = true;
    $description->ui['showFooter'] = false;

    $description->permissions['canDelete'] = false;

    $description->columns = [
      'type' => $description->columns['type'],
      'photo' => $description->columns['photo'],
      'first_name' => $description->columns['first_name'],
      'last_name' => $description->columns['last_name'],
      'nick' => $description->columns['nick'],
      'email' => $description->columns['email'],
      'language' => $description->columns['language'],
      'id_active_company' => $description->columns['id_active_company'],
      'is_active' => $description->columns['is_active'],
      'roles' => (new Varchar($this, $this->translate('Roles'))),
      'teams' => (new Varchar($this, $this->translate('Teams'))),
      'permissions' => $description->columns['permissions'],
    ];

    $description->addFilter('fUserActive', [
      'title' => $this->translate('Active'),
      'direction' => 'horizontal',
      'options' => [ 1 => $this->translate('Active'), 2 => $this->translate('Not active') ],
      'default' => 1,
    ]);

    $description->addFilter('fUserType', [
      'title' => $this->translate('Type'),
      'type' => 'multipleSelectButtons',
      'options' => array_map(fn($v) => $this->translate($v), self::TYPE_ENUM_VALUES),
    ]);

    $description->addFilter('fUserCompany', [
      'title' => $this->translate('Access to companies'),
      'type' => 'multipleSelectButtons',
      'options' => $this->getModel(Company::class)->record->orderBy('name')->pluck('name', 'id')->toArray(),
    ]);

    $description->addFilter('fUserRole', [
      'title' => $this->translate('Roles'),
      'type' => 'multipleSelectButtons',
      'options' => $this->getModel(UserRole::class)->record->orderBy('role')->pluck('role', 'id')->toArray(),
    ]);

    return $description;
  }

  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();
    return $description;
  }

  /**
   * Validates the active company of the updated user (see validateActiveCompany()).
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeUpdate(array $record): array
  {
    $record = parent::onBeforeUpdate($record);
    $this->validateActiveCompany($record);
    return $record;
  }

  /**
   * Validates `id_active_company` of a saved user: the user must have access to the company (Settings\Models\UserHasCompany).
   * Administrators have access to all companies. The companies are taken from the record if it contains them
   * (relation COMPANIES, saved together with the user by the user form), otherwise from the database.
   * Skipped if the record does not contain the active company, or it is empty.
   *
   * @param array $record
   *
   * @throws GeneralException If the user has no access to the active company.
   *
   * @return void
   */
  public function validateActiveCompany(array $record): void
  {
    $idCompany = (int) ($record['id_active_company'] ?? 0);
    if ($idCompany <= 0) return;

    $original = $this->record
      ->where($this->table . '.id', (int) ($record['id'] ?? 0))
      ->with('ROLES')
      ->with('COMPANIES')
      ->first()
      ?->toArray() ?? [];

    $type = (int) ($record['type'] ?? ($original['type'] ?? 0));
    if ($this->permissionsManager()->isAdministrator((array) ($original['ROLES'] ?? []), $type)) return;

    $companies = is_array($record['COMPANIES'] ?? null) ? $record['COMPANIES'] : (array) ($original['COMPANIES'] ?? []);
    foreach ($companies as $company) {
      if (is_array($company) && empty($company['_toBeDeleted_']) && (int) ($company['id_company'] ?? 0) === $idCompany) return;
    }

    throw new GeneralException($this->translate('The user has no access to the active company. Give the user access to the company, or change the active company.'));
  }

  public function onAfterUpdate(array $originalRecord, array $savedRecord): array
  {
    $savedRecord = parent::onAfterUpdate($originalRecord, $savedRecord);

    $reactivatedUser = array_key_exists('is_active', $savedRecord)
      && (int) ($originalRecord['is_active'] ?? 0) === 0
      && (int) $savedRecord['is_active'] === 1;

    $forceSignout = (
      (array_key_exists('is_active', $savedRecord) && (int) $savedRecord['is_active'] === 0)
      || (array_key_exists('apps', $savedRecord) && (string) ($savedRecord['apps'] ?? '') !== (string) ($originalRecord['apps'] ?? ''))
      || (array_key_exists('permissions', $savedRecord) && (string) ($savedRecord['permissions'] ?? '') !== (string) ($originalRecord['permissions'] ?? ''))
      || (array_key_exists('password', $savedRecord) && is_array($savedRecord['password']) && (string) ($savedRecord['password'][0] ?? '') !== '')
    );

    if ($reactivatedUser) {
      $this->record->where('id', (int) $savedRecord['id'])->update(['force_signout' => 0]);
    } else if ($forceSignout) {
      $this->record->where('id', (int) $savedRecord['id'])->update(['force_signout' => 1]);
    }

    return $savedRecord;
  }

  /**
   * [Description for loadUser]
   *
   * @param mixed $uidUser
   * 
   * @return array
   * 
   */
  public function loadUser(mixed $uidUser): array
  {
    $idUser = (int) $uidUser;

    $user = $this->record
      ->with('ROLES')
      ->with('TEAMS')
      ->with('ACTIVE_COMPANY')
      ->with('COMPANIES')
      ->where('id', $idUser)
      ->where('is_active', '<>', 0)
      ->first()
      ?->toArray()
    ;

    $tmpRoles = [];
    if (is_array($user['ROLES'])) {
      foreach ($user['ROLES'] as $role) {
        $tmpRoles[] = (int) $role['pivot']['id_role']; // @phpstan-ignore-line
      }
    }
    $user['ROLES'] = $tmpRoles;

    return $user;
  }

  /**
   * [Description for isUserActive]
   *
   * @param array $user
   * 
   * @return bool
   * 
   */
  public function isUserActive(array $user): bool
  {
    return $user['is_active'] == 1;
  }

  /**
   * [Description for findUsersByLogin]
   *
   * @param string $login
   * 
   * @return array
   * 
   */
  public function findUsersByLogin(string $login): array
  {
    return $this->record
      ->where('email', trim($login))
      ->where('is_active', '<>', 0)
      ->get()
      ->makeVisible(['password'])
      ->toArray()
    ;
  }

  /**
   * [Description for authCookieGetLogin]
   *
   * @return string
   * 
   */
  public function authCookieGetLogin(): string
  {
    if (!empty($_COOKIE[$this->sessionManager()->getSalt() . '-user'])) {
      list($tmpHash, $tmpLogin) = explode(",", $_COOKIE[$this->sessionManager()->getSalt() . '-user']);
      return $tmpLogin;
    } else {
      return '';
    }
  }

  /**
   * [Description for encryptPassword]
   *
   * @param string $password
   * 
   * @return string
   * 
   */
  public function encryptPassword(string $password): string
  {
    return password_hash($password, PASSWORD_DEFAULT);
  }

  /**
   * [Description for updatePassword]
   *
   * @param mixed $uidUser
   * @param string $password
   * 
   * @return void
   * 
   */
  public function updatePassword(mixed $uidUser, string $password): void
  {
    $idUser = (int) $uidUser;
    $this->record
      ->where('id', $idUser)
      ->update([
        'password' => $this->encryptPassword($password),
        'password_last_change' => date("Y-m-d H:i:s"),
      ]);

    $this->authProvider()->updateUserInSession($this->authProvider()->getUserFromDatabase());
  }

  /**
   * [Description for verifyPassword]
   *
   * @param array $user
   * @param string $password
   * 
   * @return bool
   * 
   */
  public function verifyPassword(array $user, string $password): bool
  {
    return password_verify($password, $user['password'] ?? '');
  }

}
