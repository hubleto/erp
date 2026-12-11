<?php

namespace Hubleto\App\Community\Contacts;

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

    // app menu (Desktop app)
    $this->getService(Initializers\AppMenu::class)->init($this);
  }

  public function getMcpTools(): array
  {
    return [
      [McpTools\ContactsTool::class, 'getContactByEmail']
    ];
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mCategory = $this->getModel(Models\Category::class);
      $mContact = $this->getModel(Models\Contact::class);
      $mValue = $this->getModel(Models\Value::class);
      $mTag = $this->getModel(Models\Tag::class);
      $mContactTag = $this->getModel(Models\ContactTag::class);

      $mCategory->upgradeSchema();
      $mContact->upgradeSchema();
      $mValue->upgradeSchema();
      $mTag->upgradeSchema();
      $mContactTag->upgradeSchema();

      $mCategory->record->recordCreate([ 'name' => $this->translate('Work') ]);
      $mCategory->record->recordCreate([ 'name' => $this->translate('Home') ]);
      $mCategory->record->recordCreate([ 'name' => $this->translate('Other') ]);

      $mTag->record->recordCreate([ 'name' => $this->translate("IT manager"), 'color' => '#D33115' ]);
      $mTag->record->recordCreate([ 'name' => $this->translate("CEO"), 'color' => '#4caf50' ]);
      $mTag->record->recordCreate([ 'name' => $this->translate("Desicion Maker"), 'color' => '#fcc203' ]);
      $mTag->record->recordCreate([ 'name' => $this->translate("Sales"), 'color' => '#2196f3' ]);
      $mTag->record->recordCreate([ 'name' => $this->translate("Support"), 'color' => '#03fc8c' ]);
      $mTag->record->recordCreate([ 'name' => $this->translate("Other"), 'color' => '#b3b3b3' ]);
    }
  }

  /**
   * Implements fulltext search functionality for the contacts
   *
   * @param array $expressions List of expressions to be searched and glued with logical 'or'.
   *
   * @return array
   *
   */
  public function search(array $expressions): array
  {
    $mContact = $this->getModel(Models\Contact::class);
    $qContacts = $mContact->record->prepareReadQuery();

    foreach ($expressions as $e) {
      $qContacts = $qContacts->where(function($q) use ($e) {
        $q->orWhere('contacts.first_name', 'like', '%' . $e . '%');
        $q->orWhere('contacts.last_name', 'like', '%' . $e . '%');
      });
    }

    $contacts = $qContacts->get()->toArray();

    $results = [];

    foreach ($contacts as $contact) {
      $results[] = [
        "id" => $contact['id'],
        "label" => $contact['first_name'] . ' ' . $contact['last_name'],
        "url" => 'contacts/' . $contact['id'],
        "description" => $contact['date_created'],
      ];
    }

    return $results;
  }

}
