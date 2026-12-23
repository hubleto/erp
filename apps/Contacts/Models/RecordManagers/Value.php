<?php

namespace Hubleto\App\Community\Contacts\Models\RecordManagers;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Value extends \Hubleto\Erp\RecordManager
{
  public $table = 'contact_values';

  /** @return BelongsTo<Contact, covariant Contact> */
  public function CONTACT(): BelongsTo
  {
    return $this->belongsTo(Contact::class, 'id_contact');
  }

  /** @return BelongsTo<Category, covariant Contact> */
  public function CATEGORY(): BelongsTo
  {
    return $this->belongsTo(Category::class, 'id_category', 'id');
  }

  /**
   * Values (e-mails, phone numbers) of the contacts the active user may read (F-078).
   */
  public function applyOwnershipFilter(mixed $query): mixed
  {
    $query = parent::applyOwnershipFilter($query);
    $customerIds = Contact::getReadableCustomerIdsQuery();
    if ($customerIds !== null) {
      $query = $query->whereIn($this->table . '.id_contact', function ($q) use ($customerIds) {
        $q->select('contacts.id')->from('contacts')->whereIn('contacts.id_customer', $customerIds);
      });
    }
    return $query;
  }

  public function prepareReadQuery(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $query = parent::prepareReadQuery($query, $level, $includeRelations);

    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();

    if ($hubleto->router()->urlParamAsInteger("idContact") > 0) {
      $query = $query->where($this->table . '.id_contact', $hubleto->router()->urlParamAsInteger("idContact"));
    }

    return $query;
  }

}
