<?php

namespace Hubleto\App\Community\Customers\Controllers\Api;


use Hubleto\App\Community\Customers\Models\Customer;
use Hubleto\App\Community\Customers\Models\CustomerActivity;

class LogActivity extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idCustomer' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the customer.'],
    'activity' => ['type' => 'string', 'required' => true, 'description' => 'Text of the activity.'],
  ];

  public function renderJson(): array
  {
    $idCustomer = $this->router()->urlParamAsInteger("idCustomer");
    $activity = $this->router()->urlParamAsString("activity");
    if ($idCustomer > 0 && $activity != '') {
      /** @var Customer */
      $mCustomer = $this->getModel(Customer::class);
      $customer = $mCustomer->record->find($idCustomer)->first()?->toArray();

      if ($customer && $customer['id'] > 0) {
        /** var CustomerActivity */
        $mCustomerActivity = $this->getModel(CustomerActivity::class);
        $mCustomerActivity->record->recordCreate([
          'id_customer' => $idCustomer,
          'subject' => $activity,
          'date_start' => date('Y-m-d'),
          'time_start' => date('H:i:s'),
          'all_day' => true,
          'completed' => true,
          'id_owner' => $this->authProvider()->getUserId(),
        ]);
      }
    }

    return [
      "status" => "success",
      "idCustomer" => $idCustomer,
    ];
  }

}
