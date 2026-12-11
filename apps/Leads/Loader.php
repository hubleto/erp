<?php

namespace Hubleto\App\Community\Leads;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Initializers\Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);

    // calendars (Calendar app)
    $this->getService(Initializers\Calendars::class)->init($this);

    // workflows (Workflow app)
    $this->getService(Initializers\Workflows::class)->init($this);

    // boards of dashboards (Dashboards app)
    $this->getService(Initializers\Boards::class)->init($this);

    /** @var \Hubleto\App\Community\Desktop\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\AppMenuManager::class);
    $appMenu->addItem($this, 'leads', $this->translate('Active leads'), 'fas fa-people-arrows');
    $appMenu->addItem($this, 'leads/archive', $this->translate('Archived leads'), 'fas fa-box-archive');

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Initializers\Automats::class)->init($this);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mLead = $this->getModel(Models\Lead::class);
      $mLeadHistory = $this->getModel(Models\LeadHistory::class);
      $mLeadTag = $this->getModel(Models\Tag::class);
      $mCrossLeadTag = $this->getModel(Models\LeadTag::class);
      $mLeadTask = $this->getModel(Models\LeadTask::class);
      $mLeadActivity = $this->getModel(Models\LeadActivity::class);
      $mLeadDocument = $this->getModel(Models\LeadDocument::class);
      $mLostReasons = $this->getModel(Models\LostReason::class);

      $mLostReasons->upgradeSchema();
      $mLead->upgradeSchema();
      $mLeadHistory->upgradeSchema();
      $mLeadTag->upgradeSchema();
      $mCrossLeadTag->upgradeSchema();
      $mLeadActivity->upgradeSchema();
      $mLeadDocument->upgradeSchema();
      $mLeadTask->upgradeSchema();

      $mLeadTag->record->recordCreate([ 'name' => $this->translate("Complex"), 'color' => '#2196f3' ]);
      $mLeadTag->record->recordCreate([ 'name' => $this->translate("Great opportunity"), 'color' => '#4caf50' ]);
      $mLeadTag->record->recordCreate([ 'name' => $this->translate("Duplicate"), 'color' => '#9e9e9e' ]);
      $mLeadTag->record->recordCreate([ 'name' => $this->translate("Needs attention"), 'color' => '#795548' ]);

      $mLostReasons->record->recordCreate(["reason" => $this->translate("Price")]);
      $mLostReasons->record->recordCreate(["reason" => $this->translate("Solution")]);
      $mLostReasons->record->recordCreate(["reason" => $this->translate("Demand canceled by customer")]);
      $mLostReasons->record->recordCreate(["reason" => $this->translate("Other")]);
    }
  }

  /**
   * [Description for getSidebarBadgeNumber]
   *
   * @return int
   *
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);
    return $counter->openLeadsWithoutFuturePlan();
  }
  
  public function renderAlerts(): string
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);
    $openLeadsWithoutFuturePlan = $counter->openLeadsWithoutFuturePlan();

    return 
      ''
      . ($openLeadsWithoutFuturePlan > 0 ? '
        <a href="' . $this->env()->projectUrl . '/leads?filters%5BfLeadClosed%5D=1&filters%5BfLeadWithPlan%5D=2">'
          . $openLeadsWithoutFuturePlan . ' ' . $this->translate('open leads without future plan')
        . '</a><br/>
      ' : '')
    ;

  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   *
   */
  public function renderSecondSidebar(): string
  {

    return '
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('leads/plan', 'fas fa-list-ol', 'Plan') . '
        ' . $this->secondSidebarButton('calendar?show=leads', 'fas fa-calendar-days', 'Calendar') . '
        ' . $this->secondSidebarButton('leads/tags', 'fas fa-tag', 'Tags') . '
      </div>
    ';
  }

}
