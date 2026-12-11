<?php

namespace Hubleto\App\Community\Deals;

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
    $this->getService(Routes::class)->init($this);

    
    $this->addSearchSwitch('d', 'deals');

    // settings (Settings app)
    $this->getService(Integrations\Settings::class)->init($this);

    // calendars (Calendar app)
    $this->getService(Integrations\Calendar::class)->init($this);

    // workflows (Workflow app)
    $this->getService(Integrations\Workflow::class)->init($this);

    // boards of dashboards (Dashboards app)
    $this->getService(Integrations\Dashboards::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Integrations\Automat::class)->init($this);

    // app menu and second sidebar (Desktop app)
    $this->getService(Integrations\Desktop::class)->init($this);

    // mail template variables (Mail app)
    $this->getService(Integrations\Mail::class)->init($this);

    // product types (Products app)
    $this->getService(Integrations\Products::class)->init($this);

    // pricing by price lists (PriceLists app)
    $this->getService(Integrations\PriceLists::class)->init($this);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mDeal = $this->getModel(Models\Deal::class);
      $mDealHistory = $this->getModel(Models\DealHistory::class);
      $mDealTag = $this->getModel(Models\Tag::class);
      $mCrossDealTag = $this->getModel(Models\DealTag::class);
      $mDealLead = $this->getModel(Models\DealLead::class);
      $mDealTask = $this->getModel(Models\DealTask::class);
      $mItem = $this->getModel(Models\Item::class);
      $mDealActivity = $this->getModel(Models\DealActivity::class);
      $mDealDocument = $this->getModel(Models\DealDocument::class);
      $mLostReasons = $this->getModel(Models\LostReason::class);

      $mLostReasons->upgradeSchema();
      $mDeal->upgradeSchema();
      $mDealHistory->upgradeSchema();
      $mDealTag->upgradeSchema();
      $mDealLead->upgradeSchema();
      $mDealTask->upgradeSchema();
      $mCrossDealTag->upgradeSchema();
      $mItem->upgradeSchema();
      $mDealActivity->upgradeSchema();
      $mDealDocument->upgradeSchema();

      $mDealTag->record->recordCreate([ 'name' => $this->translate("Important"), 'color' => '#fc2c03' ]);
      $mDealTag->record->recordCreate([ 'name' => $this->translate("ASAP"), 'color' => '#62fc03' ]);
      $mDealTag->record->recordCreate([ 'name' => $this->translate("Extenstion"), 'color' => '#033dfc' ]);
      $mDealTag->record->recordCreate([ 'name' => $this->translate("New Customer"), 'color' => '#fcdb03' ]);
      $mDealTag->record->recordCreate([ 'name' => $this->translate("Existing Customer"), 'color' => '#5203fc' ]);

      $mLostReasons->record->recordCreate(["reason" => $this->translate("Price")]);
      $mLostReasons->record->recordCreate(["reason" => $this->translate("Solution")]);
      $mLostReasons->record->recordCreate(["reason" => $this->translate("Demand canceled by customer")]);
      $mLostReasons->record->recordCreate(["reason" => $this->translate("Other")]);
    }
  }

  /**
   * Implements fulltext search functionality for tasks
   *
   * @param array $expressions List of expressions to be searched and glued with logical 'or'.
   * 
   * @return array
   * 
   */
  public function search(array $expressions): array
  {
    $mDeal = $this->getModel(Models\Deal::class);
    $qDeals = $mDeal->record->prepareReadQuery();
    
    foreach ($expressions as $e) {
      $qDeals = $qDeals->where(function($q) use ($e) {
        $q->orWhere('deals.identifier', 'like', '%' . $e . '%');
        $q->orWhere('deals.title', 'like', '%' . $e . '%');
      })
      ->where('deals.is_closed', false);
    }

    $deals = $qDeals->get()->toArray();

    $results = [];

    foreach ($deals as $deal) {
      $results[] = [
        "id" => $deal['id'],
        "label" => $deal['identifier'] . ' ' . $deal['title'],
        "url" => 'deals/' . $deal['id'],
        // "description" => $task[''],
      ];
    }

    return $results;
  }
}
