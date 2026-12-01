<?php

namespace Hubleto\App\Community\Projects\Models\RecordManagers;


use Hubleto\App\Community\Contacts\Models\RecordManagers\Contact;
use Hubleto\App\Community\Customers\Models\RecordManagers\Customer;
use Hubleto\App\Community\Workflow\Models\RecordManagers\Workflow;
use Hubleto\App\Community\Workflow\Models\RecordManagers\WorkflowStep;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Hubleto\App\Community\Auth\Models\RecordManagers\User;

class Project extends \Hubleto\Erp\RecordManager
{
  public $table = 'projects';

  public function MAIN_DEVELOPER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_main_developer', 'id');
  }

  public function PROJECT_MANAGER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_project_manager', 'id');
  }

  public function ACCOUNT_MANAGER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_account_manager', 'id');
  }

  public function CUSTOMER(): BelongsTo
  {
    return $this->belongsTo(Customer::class, 'id_customer', 'id');
  }

  public function CONTACT(): BelongsTo
  {
    return $this->belongsTo(Contact::class, 'id_contact', 'id');
  }

  public function OWNER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_owner', 'id');
  }

  public function MANAGER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_manager', 'id');
  }

  /** @return HasOne<Workflow, covariant Deal> */
  public function WORKFLOW(): HasOne
  {
    return $this->hasOne(Workflow::class, 'id', 'id_workflow');
  }

  /** @return HasOne<WorkflowStep, covariant Deal> */
  public function WORKFLOW_STEP(): HasOne
  {
    return $this->hasOne(WorkflowStep::class, 'id', 'id_workflow_step');
  }

  /** @return hasMany<LeadDocument, covariant Lead> */
  public function ORDERS(): HasMany
  {
    return $this->hasMany(ProjectOrder::class, 'id_project', 'id');
  }

  /** @return HasMany<ProjectTask, covariant Deal> */
  public function TASKS(): HasMany
  {
    return $this->hasMany(ProjectTask::class, 'id_project', 'id');
  }

  /** @return HasMany<ProjectTask, covariant Deal> */
  public function MILESTONES(): HasMany
  {
    return $this->hasMany(Milestone::class, 'id_project', 'id');
  }

  public function prepareReadQuery(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $query = parent::prepareReadQuery($query, $level, $includeRelations);
    return $query;
  }

  /**
   * [Description for addUrlFiltersToQuery]
   *
   * @param mixed|null $query
   * 
   * @return mixed
   * 
   */
  public function addUrlFiltersToQuery(mixed $query): mixed
  {
    $query = parent::addUrlFiltersToQuery($query);

    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();

    $configuration = $hubleto->router()->urlParamAsString('configuration');
    if ($configuration == 'briefOverview') $query = $query->where($this->table . '.is_closed', false);

    if ($hubleto->router()->urlParamAsInteger("idDeal") > 0) {
      $query = $query->where($this->table . '.id_deal', $hubleto->router()->urlParamAsInteger("idDeal"));
    }
    
    $filters = $hubleto->router()->urlParamAsArray("filters");
    if ($hubleto->router()->urlParamAsInteger("idDeal") > 0) {
      $query = $query->whereIn($this->table . '.', $hubleto->router()->urlParamAsInteger("idDeal"));
    }

    $query = Workflow::applyWorkflowStepFilter(
      $this->model,
      $query,
      (array) ($filters['fProjectWorkflowStep'] ?? [])
    );

    $fProjectClosed = $filters['fProjectClosed'] ?? 1;
    if ($fProjectClosed == 1) $query = $query->where("projects.is_closed", false);
    if ($fProjectClosed == 2) $query = $query->where("projects.is_closed", true);


    return $query;
  }
  
}
