<?php

namespace Hubleto\App\Community\Customers;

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

    $this->addSearchSwitch('c', 'customers');

    // calendars (Calendar app)
    $this->getService(Initializers\Calendars::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);
  }

  /**
   * [Description for upgradeSchema]
   *
   * @param int $round
   * 
   * @return void
   * 
   */
  public function installApp(int $round): void
  {

    if ($round == 1) {
      $mCustomer = $this->getModel(Models\Customer::class);
      $mCustomerDocument = $this->getModel(Models\CustomerDocument::class);
      $mCustomerTag = $this->getModel(Models\Tag::class);
      $mCrossCustomerTag = $this->getModel(Models\CustomerTag::class);

      $mCustomer->upgradeSchema();
      $mCustomerTag->upgradeSchema();
      $mCrossCustomerTag->upgradeSchema();
      $mCustomerDocument->upgradeSchema();

      $mCustomerTag->record->recordCreate([ 'name' => $this->translate("VIP"), 'color' => '#D33115' ]);
      $mCustomerTag->record->recordCreate([ 'name' => $this->translate("Partner"), 'color' => '#4caf50' ]);
      $mCustomerTag->record->recordCreate([ 'name' => $this->translate("Public"), 'color' => '#2196f3' ]);
    }

    if ($round == 2) {
      $mCustomerActivity = $this->getModel(\Hubleto\App\Community\Customers\Models\CustomerActivity::class);
      $mCustomerActivity->upgradeSchema();
    }
  }

  /**
   * Implements fulltext search functionality for customers
   *
   * @param array $expressions List of expressions to be searched and glued with logical 'or'.
   * 
   * @return array
   * 
   */
  public function search(array $expressions): array
  {
    $mCustomer = $this->getModel(Models\Customer::class);
    $qCustomers = $mCustomer->record->prepareReadQuery();
    
    foreach ($expressions as $e) {
      $qCustomers = $qCustomers->where(function($q) use ($e) {
        $q->orWhere('customers.name', 'like', '%' . $e . '%');
        $q->orWhere('customers.city', 'like', '%' . $e . '%');
        $q->orWhere('customers.vat_id', 'like', '%' . $e . '%');
        $q->orWhere('customers.tax_id', 'like', '%' . $e . '%');
        $q->orWhere('customers.company_id', 'like', '%' . $e . '%');
      });
    }

    $customers = $qCustomers->get()->toArray();

    $results = [];

    foreach ($customers as $customer) {
      $results[] = [
        "id" => $customer['id'],
        "label" => $customer['name'],
        "url" => 'customers/' . $customer['id'],
        "description" => $customer['company_id'] . ' ' . $customer['city'],
      ];
    }

    return $results;
  }

}
