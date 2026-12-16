<?php

namespace Hubleto\App\Community\Customers\Controllers\Api;

use Hubleto\App\Community\Customers\Models\Customer;

class GetCustomer extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'search' => ['type' => 'string', 'description' => 'Text to search in the customers.'],
  ];

  public function renderJson(): array
  {
    /** @var Customer */
    $mCustomer = $this->getModel(Customer::class);
    $customers = null;
    $customerArray = [];

    try {
      $customers = $mCustomer->record->selectRaw("*, name as _LOOKUP");
      /**
       * The string needs to be at least two characters long for the search to activate
       * due to the lookup inputs not clearing the search parameter when empty
       */

      $search = $this->router()->urlParamAsString("search");
      if (strlen($search) > 1) {
        $customers
          ->where("name", "LIKE", "%" . $search . "%")
          ->orWhere("tax_id", "LIKE", "%" . $search . "%")
          ->orWhere("company_id", "LIKE", "%" . $search . "%")
          ->orWhere("vat_id", "LIKE", "%" . $search . "%")
        ;
      }

      $customers = $customers->get()->toArray();
    } catch (\Exception $e) {
      return [
        "status" => "failed",
        "error" => $e
      ];
    }

    foreach ($customers as $customer) { //@phpstan-ignore-line
      $customer['_URL_DETAIL'] = 'customers/' . $customer['id'];
      $customerArray[$customer["id"]] = $customer;
    }

    return $customerArray;
  }
}
