<?php

namespace Hubleto\App\Community\Deals\Controllers\Api;

use Exception;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Deals\Models\DealLead;
use Hubleto\App\Community\Leads\Models\Lead;
use Hubleto\App\Community\Workflow\Models\Workflow;

class CreateFromLead extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idLead' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the lead to create the deal from.'],
  ];

  public function renderJson(): array
  {

    $idLead = $this->router()->urlParamAsInteger("idLead");

    if ($idLead <= 0) {
      return [
        "status" => "failed",
        "error" => $this->translate("The lead for converting was not set")
      ];
    }

    /** @var Lead */
    $mLead = $this->getModel(Lead::class);

    /** @var DealLead */
    $mDealLead = $this->getModel(DealLead::class);

    /** @var Deal */
    $mDeal = $this->getModel(Deal::class);

    /** @var Workflow */
    $mWorkflow = $this->getModel(Workflow::class);

    try {
      $lead = $mLead->record->where("id", $idLead)->first();

      $deal = $mDeal->record->recordCreate([
        "identifier" => $lead->identifier,
        "title" => $lead->title,
        "id_customer" => $lead->id_customer,
        "id_contact" => $lead->id_contact,
        "price_excl_vat" => $lead->price,
        "id_currency" => $lead->id_currency,
        "date_expected_close" => $lead->date_expected_close,
        "date_created" => date("Y-m-d H:i:s"),
        "id_owner" => $lead->id_owner,
        "shared_folder" => $lead->shared_folder,
        "source_channel" => $lead->source_channel,
        "id_lead" => $lead->id,
        "deal_result" => $mDeal::RESULT_UNKNOWN,
      ]);

      $deal = $mWorkflow->applyDefaultWorkflow($deal, 'deals');

      $mDealLead->record->recordCreate([
        'id_deal' => $deal['id'],
        'id_lead' => $idLead,
      ]);

    } catch (Exception $e) {
      return [
        "status" => "failed",
        "error" => $e
      ];
    }

    return [
      "status" => "success",
      "idDeal" => $deal['id'],
      "title" => str_replace(" ", "+", (string) $deal['title'])
    ];
  }

}
