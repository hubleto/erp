<?php

namespace Hubleto\App\Community\Deals\Initializers;

use Hubleto\App\Community\Deals\Controllers;

/**
 * Routes of the Deals app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('deals', Controllers\Deals::class);

    $this->router()->get([
      '/^deals\/api\/log-activity\/?$/' => Controllers\Api\LogActivity::class,
      '/^deals\/api\/get-preview-vars\/?$/' => Controllers\Api\GetPreviewVars::class,
      '/^deals\/api\/create-from-lead\/?$/' => Controllers\Api\CreateFromLead::class,
      '/^deals\/api\/generate-quotation-pdf\/?$/' => Controllers\Api\GenerateQuotationPdf::class,
      '/^deals\/api\/generate-invoice\/?$/' => Controllers\Api\GenerateInvoice::class,
      '/^deals\/api\/set-parent-lead\/?$/' => Controllers\Api\SetParentLead::class,

      '/^deals\/boards\/deal-warnings\/?$/' => Controllers\Boards\DealWarnings::class,
      '/^deals\/boards\/most-valuable-deals\/?$/' => Controllers\Boards\MostValuableDeals::class,
      '/^deals\/boards\/deal-value-by-result\/?$/' => Controllers\Boards\DealValueByResult::class,

      '/^deals\/tags\/?$/' => Controllers\Tags::class,
      '/^deals\/lost-reasons\/?$/' => Controllers\LostReasons::class,

      '/^deals\/plan\/?$/' => Controllers\Plan::class,
    ]);
  }

}
