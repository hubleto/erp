<?php

namespace Hubleto\App\Community\PriceLists\Initializers;

use Hubleto\App\Community\PriceLists\Controllers;

/**
 * Routes of the PriceLists app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The PriceLists app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('price-lists', Controllers\PriceLists::class);
    $this->router()->crud('price-lists/items', Controllers\Items::class);
    $this->router()->crud('price-lists/assignments', Controllers\Assignments::class);
    $this->router()->crud('price-lists/rules', Controllers\Rules::class);
    $this->router()->crud('price-lists/histories', Controllers\Histories::class);
    $this->router()->crud('price-lists/resolutions', Controllers\Resolutions::class);
    $this->router()->crud('price-lists/documents', Controllers\PriceListHasDocuments::class);

    $this->router()->get([
      '/^settings\/price-lists\/?$/' => Controllers\Settings::class,
      '/^price-lists\/simulator\/?$/' => Controllers\Simulator::class,
      '/^price-lists\/matrix\/?$/' => Controllers\Matrix::class,

      '/^price-lists\/board\/expiring\/?$/' => Controllers\Boards\ExpiringPriceLists::class,
      '/^price-lists\/board\/margin-warnings\/?$/' => Controllers\Boards\MarginWarnings::class,

      '/^price-lists\/api\/resolve-price\/?$/' => Controllers\Api\ResolvePrice::class,
      '/^price-lists\/api\/resolve-prices\/?$/' => Controllers\Api\ResolvePrices::class,
      '/^price-lists\/api\/explain-price\/?$/' => Controllers\Api\ExplainPrice::class,
      '/^price-lists\/api\/apply-to-document\/?$/' => Controllers\Api\ApplyToDocument::class,
      '/^price-lists\/api\/calculate-item\/?$/' => Controllers\Api\CalculateItem::class,
      '/^price-lists\/api\/calculate-items\/?$/' => Controllers\Api\CalculateItems::class,
      '/^price-lists\/api\/convert-vat\/?$/' => Controllers\Api\ConvertVat::class,
      '/^price-lists\/api\/get-vat-rate\/?$/' => Controllers\Api\GetVatRate::class,
      '/^price-lists\/api\/get-price-lists-for-party\/?$/' => Controllers\Api\GetPriceListsForParty::class,
      '/^price-lists\/api\/copy-price-list\/?$/' => Controllers\Api\CopyPriceList::class,
      '/^price-lists\/api\/bulk-adjust\/?$/' => Controllers\Api\BulkAdjust::class,
      '/^price-lists\/api\/set-status\/?$/' => Controllers\Api\SetStatus::class,
      '/^price-lists\/api\/sync-supplier-prices\/?$/' => Controllers\Api\SyncSupplierPrices::class,
      '/^price-lists\/api\/generate-pdf\/?$/' => Controllers\Api\GeneratePdf::class,
      '/^price-lists\/api\/send-by-email\/?$/' => Controllers\Api\SendByEmail::class,
      '/^price-lists\/api\/get-matrix\/?$/' => Controllers\Api\GetMatrix::class,
      '/^price-lists\/api\/set-matrix-price\/?$/' => Controllers\Api\SetMatrixPrice::class,
    ]);
  }

}
