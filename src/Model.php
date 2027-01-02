<?php

namespace Hubleto\Erp;

use Hubleto\Framework\Helper;
use Hubleto\App\Community\Auth\AuthProvider;

/**
 * Core implementation of model.
 */
class Model extends \Hubleto\Framework\Model
{

  const COLUMN_ID_CUSTOMER_DEFAULT_ICON = 'fas fa-address-card bg-yellow-50 rounded text-yellow-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_ID_SUPPLIER_DEFAULT_ICON = 'fas fa-truck bg-lime-50 rounded text-lime-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_CONTACT_DEFAULT_ICON = 'fas fa-id-badge bg-yellow-50 rounded text-yellow-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_IDENTIFIER_DEFUALT_ICON = 'fas fa-pen bg-blue-50 rounded text-blue-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_NAME_DEFAULT_ICON = 'fas fa-a bg-sky-50 rounded text-sky-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_EMAIL_DEFAULT_ICON = 'fas fa-envelope bg-sky-50 rounded text-sky-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_PHONE_DEFAULT_ICON = 'fas fa-phone bg-sky-50 rounded text-sky-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_ADDRESS_DEFAULT_ICON = 'fas fa-location-dot bg-green-50 rounded text-green-600 p-2 mr-2 w-10 text-center block';
  const COLUMN_COLOR_DEFAULT_ICON = 'fas fa-palette bg-violet-50 rounded text-violet-600 p-2 mr-2 w-10 text-center block';

  public bool $disableAuditLog = false;

  /**
   * Records without a company (id_company is NULL) are readable in all companies (shared records).
   * Set to false for models whose records must always belong to a company.
   */
  public bool $allowSharedCompanyRecords = true;

  /**
   * For models without the column id_company whose records belong to a company through a parent record:
   * name of the BELONGS_TO relation to the parent having id_company (e.g. 'INVOICE' for invoice items).
   * Reading is then limited to records whose parent belongs to the active company.
   */
  public ?string $companyThroughRelation = null;

  /**
   * For models whose records belong to a parent record and may be read only by users who may read the parent:
   * name of the BELONGS_TO relation (a key of $relations) to the parent. NULL means that no parent is checked.
   *
   * Users then read only records whose parent they may read. What is readable is decided by the rules of the parent
   * model: its company, owner, manager, team, shared_with, or its own $readableThroughRelation. If the parent's rules
   * change, this model follows them. It applies to tables, forms and everything else that uses prepareReadQuery() or
   * whereReadableByActiveUser(), but not to saving, deleting and lookups.
   *
   * Example 1: milestones are readable only in projects which the user may read.
   *
   *   class Milestone extends \Hubleto\Erp\Model
   *   {
   *     public ?string $readableThroughRelation = 'PROJECT';
   *
   *     public array $relations = [
   *       'PROJECT' => [ self::BELONGS_TO, Project::class, 'id_project', 'id' ],
   *     ];
   *   }
   *
   * Example 2: a chain of parents. Reports have no id_project, so they name their milestone. The milestone is checked
   * through its project (example 1), so reports of hidden projects are hidden, too.
   *
   *   class MilestoneReport: public ?string $readableThroughRelation = 'MILESTONE';
   *
   * Example 3: a link between two records. ProjectTask has the relations PROJECT and TASK, but only the named one
   * is checked. The user must be able to read the project, the task is not checked.
   *
   *   class ProjectTask: public ?string $readableThroughRelation = 'PROJECT';
   *
   * Good to know:
   *   - If the model has also its own rule (e.g. the column id_owner), both must allow the record.
   *   - Records without a parent (e.g. id_project is NULL) are not readable, not even by administrators.
   *   - A chain must not return to the same model, so a tree (id_parent) can not use its own parent.
   *   - prepareReadQueryOfAllUsers() skips this check.
   *   - Do not use it for data which is only related to the other record and has its own access rules.
   *     E.g. an order may be readable also by users who can not read the project.
   */
  public ?string $readableThroughRelation = null;

  /**
   * Name of the BELONGS_TO relation to a parent record whose `is_readonly` makes also this record read-only
   * (e.g. 'INVOICE' for invoice items). Records with their own column `is_readonly` set are always read-only.
   */
  public ?string $readonlyThroughRelation = null;

  /** @var array<string, bool> Cache of is_readonly of parent records, see isRecordReadonly(). */
  protected array $readonlyParentsCache = [];

  /**
   * For models with a read-only copy of id_company taken from a parent record: name of the BELONGS_TO relation
   * to the parent (e.g. 'LEDGER'). Before create and update, id_company is copied from the parent and the access
   * of the user to the parent's company is checked, see fillCompanyFromParent().
   */
  public ?string $companyFromParentRelation = null;

  /**
   * Copies id_company from the parent record given by $companyFromParentRelation. Throws an exception if the
   * parent belongs to a company which the user cannot access.
   *
   * @param array $record Record being saved.
   *
   * @return array Record with id_company set.
   */
  public function fillCompanyFromParent(array $record): array
  {
    if (empty($this->companyFromParentRelation)) return $record;
    $relation = $this->relations[$this->companyFromParentRelation] ?? null;
    if (!is_array($relation) || ($relation[0] ?? '') != self::BELONGS_TO) return $record;

    $foreignKey = (string) ($relation[2] ?? '');
    $idParent = (int) ($record[$foreignKey] ?? 0);
    if ($idParent <= 0) return $record;

    /** @var \Hubleto\Framework\Model $parentModel */
    $parentModel = $this->getModel($relation[1]);
    $parent = $parentModel->record->newQuery()->where('id', $idParent)->first(); // unscoped: the company is checked below
    if (!$parent) throw new \Exception($this->translate('Parent record was not found.'));

    $idCompany = (int) ($parent->id_company ?? 0);
    if ($idCompany > 0) {
      $this->getService(\Hubleto\Erp\Services\CompanyContext::class)->assertCanAccessCompany($idCompany);
      $record['id_company'] = $idCompany;
    }

    return $record;
  }

  /**
   * Fills id_company from the parent record (see $companyFromParentRelation).
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeCreate(array $record): array
  {
    return $this->fillCompanyFromParent(parent::onBeforeCreate($record));
  }

  /**
   * Fills id_company from the parent record (see $companyFromParentRelation).
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeUpdate(array $record): array
  {
    return $this->fillCompanyFromParent(parent::onBeforeUpdate($record));
  }

  /**
   * [Description for describeColumns]
   *
   * @return array
   * 
   */
  public function describeColumns(): array
  {
    $columns = parent::describeColumns();
    $customColumns = $this->config()->forModel(get_class($this))->getAsJson('customColumns');

    foreach ($customColumns as $colName => $colDef) {
      if (!is_array($colDef)) continue;
      $colClass = 'Hubleto\\Framework\\Db\\Column\\' . ($colDef['class'] ?? '');
      if (class_exists($colClass)) {
        $columns[$colName] = new $colClass($this, $colDef['title'] ?? '')
          ->fromArray($colDef)
          ->setProperty('isCustom', true)
          ->setDefaultVisible()
        ;
      }
    }

    // new records belong to the active company of the user by default
    if (isset($columns['id_company']) && $columns['id_company']->getDefaultValue() === null) {
      $idActiveCompany = (int) ($this->authProvider()->getUser()['id_active_company'] ?? 0);
      if ($idActiveCompany > 0) $columns['id_company']->setDefaultValue($idActiveCompany);
    }

    return $columns;
  }

  /**
   * [Description for getPermissions]
   *
   * @param array $record
   * 
   * @return array
   * 
   */
  public function getPermissions(array $record): array
  {

    $permissions = parent::getPermissions($record);

    // prepare some variables

    $hubleto = \Hubleto\Framework\Loader::getGlobalApp();

    /** @var AuthProvider */
    $authProvider = $hubleto->getService(AuthProvider::class);
    $idUser = $authProvider->getUserId();
    $permissions = $authProvider->getUserPermissions();

    $hasIdOwner = isset($record['id_owner']);
    $hasIdManager = isset($record['id_manager']);
    $hasIdTeam = isset($record['id_team']);
    $hasIdCompany = isset($record['id_company']);

    // a stored record without a company is not shared if the model does not allow it
    if (
      !$hasIdCompany
      && !$this->allowSharedCompanyRecords
      && (int) ($record['id'] ?? 0) > 0
      && $this->hasColumn('id_company')
    ) {
      $hasIdCompany = true;
    }

    $idOwner = $record['id_owner'] ?? 0;
    $idManager = $record['id_manager'] ?? 0;
    $idTeam = $record['id_team'] ?? 0;
    $idCompany = $record['id_company'] ?? 0;
    $sharedWith = @json_decode($record['shared_with'] ?? '', true);

    if (!is_array($sharedWith)) $sharedWith = [];

    $canRead = false;
    $canModify = false;

    $isOwner = $hasIdOwner ? $idOwner > 0 && $idOwner == $idUser : true;
    $isManager = $hasIdManager ? $idManager > 0 && $idManager == $idUser : true;
    $isTeamMember = $hasIdTeam ? $idTeam > 0 && $authProvider->isTeamMember($idTeam) : true;
    $isWithinCompany = $hasIdCompany ? $idCompany > 0 && $authProvider->isWithinCompany($idCompany) : true;

    $shouldBeWithinCompany = $hasIdCompany;

    // enable permissions by certain criteria
    if ($shouldBeWithinCompany && !$isWithinCompany) {
    } else {

      if ($permissions['recordsRead'] == 'owned') {
        $canRead = $isOwner;
      } elseif ($permissions['recordsRead'] == 'owned-and-managed') {
        $canRead = $isOwner || $isManager;
      } else if ($permissions['recordsRead'] == 'owned-managed-and-team') {
        $canRead = $isOwner || $isManager || $isTeamMember;
      } else if ($permissions['recordsRead'] == 'all') {
        $canRead = true;
      } else {
        $canRead = false; // unknown value => no access
      }

      if ($permissions['recordsModify'] == 'owned') {
        $canModify = $isOwner;
      } elseif ($permissions['recordsModify'] == 'owned-and-managed') {
        $canModify = $isOwner || $isManager;
      } else if ($permissions['recordsModify'] == 'owned-managed-and-team') {
        $canModify = $isOwner || $isManager || $isTeamMember;
      } else if ($permissions['recordsModify'] == 'all') {
        $canModify = true;
      } else {
        $canModify = false; // 'none' or unknown value => no access
      }

      if (isset($sharedWith[$idUser])) {
        $canRead = ($sharedWith[$idUser] == 'read' || $sharedWith[$idUser] == 'modify');
        $canModify = $sharedWith[$idUser] == 'modify';
      }
    }

    $permissions = [true, $canRead, $canModify, $canModify];

    // models controlling security or configuration are read-only while acting as another user (e.g. API calls)
    if ($this->readonlyWhileUserActingIsActive && $authProvider->isActingAs()) {
      $permissions[0] = false;
      $permissions[2] = false;
      $permissions[3] = false;
    }

    if ($this->modifiableOnlyByAdministrator && !$this->permissionsManager()->isActiveUserAdministrator()) {
      $permissions[0] = false;
      $permissions[2] = false;
      $permissions[3] = false;
    }

    if (!$this->isReadableByActiveUser()) $permissions[1] = false;

    // read-only records (e.g. posted to the ledger) cannot be changed or deleted,
    // children of read-only records cannot even be created
    if ($this->isRecordReadonly($record)) {
      if ((int) ($record['id'] ?? 0) <= 0) $permissions[0] = false;
      $permissions[2] = false;
      $permissions[3] = false;
    }

    return $permissions;
  }

  /**
   * True if the record is read-only: its column `is_readonly` is set, or the parent record
   * referenced by $readonlyThroughRelation is read-only.
   *
   * @param array $record
   *
   * @return bool
   */
  public function isRecordReadonly(array $record): bool
  {
    if (!empty($record['is_readonly'])) return true;

    if (empty($this->readonlyThroughRelation)) return false;

    $relation = $this->relations[$this->readonlyThroughRelation] ?? null;
    if (!is_array($relation) || ($relation[0] ?? '') != self::BELONGS_TO) return false;

    $parentModelClass = (string) ($relation[1] ?? '');
    $foreignKey = (string) ($relation[2] ?? '');
    $idParent = (int) ($record[$foreignKey] ?? 0);
    if ($idParent <= 0 || $parentModelClass == '') return false;

    $cacheKey = $parentModelClass . ':' . $idParent;
    if (!isset($this->readonlyParentsCache[$cacheKey])) {
      $parentModel = $this->getModel($parentModelClass);
      $this->readonlyParentsCache[$cacheKey] =
        $parentModel->hasColumn('is_readonly')
        && (bool) $parentModel->record->where($parentModel->table . '.id', $idParent)->value('is_readonly')
      ;
    }

    return $this->readonlyParentsCache[$cacheKey];
  }

  /**
   * [Description for getAiAssistantContext]
   *
   * @param int $recordId
   * 
   * @return array
   * 
   */
  public function getAiAssistantContext(int $sensitivityLevel, int $recordId): array
  {
    return [];
  }

  /**
   * Loads data for Document->getPreviewVars()
   *
   * @param int $recordId
   * 
   * @return array
   * 
   */
  public function getDocumentPreviewVars(int $recordId, array $relations = []): array {
    $query = $this->record->prepareReadQuery()->where($this->table . '.id', $recordId);
    foreach ($this->relations as $relName => $relConfig) {
      $query = $query->with($relName);
    }
    foreach ($relations as $relName) $query = $query->with($relName);
    $data = $query->first();
    return $data ? $data->toArray() : [];
  }

  /**
   * [Description for getDocumentDefaultTemplate]
   *
   * @param array $vars
   * 
   * @return string
   * 
   */
  public function getDocumentDefaultTemplate(array $vars = []): string
  {
    $template = "
      <h1>{$this->shortName}</h1>
      <small>Record #{{ id }}</small>
      <br/>
      <br/>
      <table class='table table-dense'>
    ";
    foreach ($vars as $varName => $varValue) {
      $template .= "
        <tr>
          <td>{$varName}</td>
        </tr>
      ";
    }
    $template .= "
      </table>
    ";
    return $template;
  }

}
