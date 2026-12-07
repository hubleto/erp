<?php

namespace Hubleto\App\Community\Leads\Models\RecordManagers;


use Hubleto\App\Community\Auth\Models\RecordManagers\User;

use Hubleto\App\Community\Contacts\Models\RecordManagers\Contact;
use Hubleto\App\Community\Customers\Models\RecordManagers\Customer;
use Hubleto\App\Community\Deals\Models\RecordManagers\Deal;
use Hubleto\App\Community\Settings\Models\RecordManagers\Company;
use Hubleto\App\Community\Settings\Models\RecordManagers\Currency;
use Hubleto\App\Community\Settings\Models\RecordManagers\Team;
use Hubleto\App\Community\Workflow\Models\RecordManagers\Workflow;
use Hubleto\App\Community\Workflow\Models\RecordManagers\WorkflowStep;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;

class Lead extends \Hubleto\Erp\RecordManager
{
  public $table = 'leads';

  /** @return hasOne<Deal, covariant Lead> */
  public function DEAL(): HasOne
  {
    return $this->hasOne(Deal::class, 'id_lead', 'id');
  }

  /** @return BelongsTo<Customer, covariant Lead> */
  public function CUSTOMER(): BelongsTo
  {
    return $this->belongsTo(Customer::class, 'id_customer', 'id');
  }

  /** @return BelongsTo<User, covariant Lead> */
  public function OWNER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_owner', 'id');
  }

  /** @return BelongsTo<User, covariant Lead> */
  public function TEAM(): BelongsTo
  {
    return $this->belongsTo(Team::class, 'id_team', 'id');
  }

  /** @return BelongsTo<User, covariant Lead> */
  public function MANAGER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_manager', 'id');
  }

  /** @return BelongsTo<User, covariant Customer> */
  public function COMPANY(): BelongsTo
  {
    return $this->belongsTo(Company::class, 'id_company', 'id');
  }

  /** @return hasOne<Contact, covariant Lead> */
  public function CONTACT(): HasOne
  {
    return $this->hasOne(Contact::class, 'id', 'id_contact');
  }

  /** @return hasOne<Currency, covariant Lead> */
  public function CURRENCY(): HasOne
  {
    return $this->hasOne(Currency::class, 'id', 'id_currency');
  }

  /** @return hasMany<LeadHistory, covariant Lead> */
  public function HISTORY(): HasMany
  {
    return $this->hasMany(LeadHistory::class, 'id_lead', 'id');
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

  /** @return hasMany<LeadTag, covariant Lead> */
  public function TAGS(): HasMany
  {
    return $this->hasMany(LeadTag::class, 'id_lead', 'id');
  }

  /** @return hasMany<LeadActivity, covariant Lead> */
  public function ACTIVITIES(): HasMany
  {
    return $this->hasMany(LeadActivity::class, 'id_lead', 'id');
  }

  /** @return hasMany<LeadDocument, covariant Lead> */
  public function DOCUMENTS(): HasMany
  {
    return $this->hasMany(LeadDocument::class, 'id_lead', 'id');
  }

  /** @return HasMany<DealTask, covariant Deal> */
  public function TASKS(): HasMany
  {
    return $this->hasMany(LeadTask::class, 'id_lead', 'id');
  }

  /**
   * [Description for prepareReadQuery]
   *
   * @param mixed|null $query
   * @param int $level
   * @param array|null|null $includeRelations
   * 
   * @return mixed
   * 
   */
  public function prepareReadQuery(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $query = parent::prepareReadQuery($query, $level, $includeRelations);

    // Virtual tag count
    $query->selectSub(function($sub) {
      $sub->from('cross_lead_tags')
        ->join('lead_tags', 'lead_tags.id', '=', 'cross_lead_tags.id_tag')
        ->whereColumn('cross_lead_tags.id_lead', 'leads.id')
        ->selectRaw("COUNT(DISTINCT lead_tags.id)");
    }, 'tags_count');

    if (isset($filters["fLeadWithPlan"])) {
      switch ($filters["fLeadWithPlan"]) {
        case 1:
          $query = $query
            ->whereHas('ACTIVITIES', function($q) {
              $q->where('completed', false);
              $q->whereDate('date_start', '>=', date("Y-m-d"));
            })
          ;
        break;
        case 2:
          $query = $query
            ->whereDoesntHave('ACTIVITIES', function($q) {
              $q->where('completed', false);
              $q->whereDate('date_start', '>=', date("Y-m-d"));
            })
          ;
        break;
      }
    }

    return $query;
  }

  /**
   * [Description for addUrlFiltersToQuery]
   *
   * @param mixed $query
   * 
   * @return mixed
   * 
   */
  public function addUrlFiltersToQuery(mixed $query): mixed
  {
    $query = parent::addUrlFiltersToQuery($query);

    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();

    if ($hubleto->router()->urlParamAsInteger("idCustomer") > 0) {
      $query = $query->where("leads.id_customer", $hubleto->router()->urlParamAsInteger("idCustomer"));
    }

    $filters = $hubleto->router()->urlParamAsArray("filters");

    $query = Workflow::applyWorkflowStepFilter(
      $this->model,
      $query,
      (array) ($filters['fLeadWorkflowStep'] ?? [])
    );

    if (isset($filters["fLeadOwnership"])) {
      switch ($filters["fLeadOwnership"]) {
        case 1: $query = $query->where("leads.id_owner", $hubleto->authProvider()->getUserId());
          break;
        case 2: $query = $query->where("leads.id_manager", $hubleto->authProvider()->getUserId());
          break;
      }
    }

    $fLeadClosed = $filters['fLeadClosed'] ?? 1;
    if ($fLeadClosed == 1) $query = $query->where("leads.is_closed", false);
    if ($fLeadClosed == 2) $query = $query->where("leads.is_closed", true);

    if (isset($filters["fLeadWithPlan"])) {
      switch ($filters["fLeadWithPlan"]) {
        case 1:
          $query = $query
            ->whereHas('ACTIVITIES', function($q) {
              $q->where('completed', false);
              $q->whereDate('date_start', '>=', date("Y-m-d"));
            })
          ;
        break;
        case 2:
          $query = $query
            ->whereDoesntHave('ACTIVITIES', function($q) {
              $q->where('completed', false);
              $q->whereDate('date_start', '>=', date("Y-m-d"));
            })
          ;
        break;
      }
    }

    return $query;

  }

  /**
   * [Description for addOrderByToQuery]
   *
   * @param mixed $query
   * @param array $orderBy
   * 
   * @return mixed
   * 
   */
  public function addOrderByToQuery(mixed $query, array $orderBy): mixed
  {
    if (($orderBy['field'] ?? null) === 'virt_tags') {
      return $query->orderBy('tags_count', $orderBy['direction']);
    }
    return parent::addOrderByToQuery($query, $orderBy);
  }

  /**
   * [Description for addFulltextSearchToQuery]
   *
   * @param mixed $query
   * @param string $fulltextSearch
   * 
   * @return mixed
   * 
   */
  public function addFulltextSearchToQuery(mixed $query, string $fulltextSearch): mixed
  {
    if (!empty($fulltextSearch)) {
      $query = parent::addFulltextSearchToQuery($query, $fulltextSearch);
      $like = "%{$fulltextSearch}%";
      $query->having('virt_tags', 'like', "%{$like}%");
    }
    return $query;
  }

}
