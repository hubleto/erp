<?php

namespace Hubleto\App\Community\Contacts\Controllers\Api;

use Hubleto\App\Community\Contacts\Models\Contact;
use Hubleto\App\Community\Contacts\Models\ContactTag;
use Hubleto\App\Community\Contacts\Models\Tag;
use Hubleto\App\Community\Customers\Models\Customer;

class GetContacts extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idCustomer' => ['type' => 'integer', 'description' => 'Returns only contacts of this customer.'],
  ];

  public bool $restAccessEnabled = true;

  /**
   * Returns contacts readable by the user, optionally only of one customer. Record-level restrictions of the user
   * apply (see \Hubleto\Erp\RecordManager::prepareReadQuery()). Contacts have no company: they are limited to the active
   * company through their customer, contacts without a customer are shared by all companies.
   *
   * @return array
   */
  public function renderJson(): array
  {
    $idCustomer = $this->router()->urlParamAsInteger('idCustomer');

    /** @var Contact */
    $mContact = $this->getModel(Contact::class);

    /** @var Customer */
    $mCustomer = $this->getModel(Customer::class);

    $query = $mContact->record->prepareReadQuery()
      ->where(function ($q) use ($mContact, $mCustomer) {
        $q
          ->whereHas('CUSTOMER', function ($qCustomer) use ($mCustomer) {
            $mCustomer->record->addCompanyScopeToQuery($qCustomer);
          })
          ->orWhereNull($mContact->table . '.id_customer')
        ;
      })
    ;
    if ($idCustomer > 0) $query = $query->where($mContact->table . '.id_customer', $idCustomer);

    $contacts = $query->get();

    return [
      'status' => 'success',
      'contacts' => $contacts,
    ];
  }
}
