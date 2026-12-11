<?php

namespace Hubleto\App\Community\PriceLists\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of integrations of other apps with price lists:
 *   - item adapters: document-item models (items of orders, deals, invoices, receipts, ...) which price lists can price,
 *   - price calculator consumers: apps which read the config key `priceCalculatorService`.
 *
 * Apps register them in the class Integrations\PriceLists of the app (AppName/Integrations/PriceLists.php),
 * whose init() is called only when the PriceLists app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $priceListsIntegrations = $this->getService(\Hubleto\App\Community\PriceLists\Services\Integrations::class);
 *   $priceListsIntegrations->addItemAdapter($this->app, Models\Item::class, [ 'productField' => 'id_product', ... ]);
 *   $priceListsIntegrations->addPriceCalculatorConsumer($this->app, [ 'title' => ..., 'configPath' => ... ]);
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** Item adapters registered by addItemAdapter(), [ itemModelClass => adapter ]. */
  protected array $itemAdapters = [];

  /** Price calculator consumers registered by addPriceCalculatorConsumer(), [ appClass => consumer ]. */
  protected array $priceCalculatorConsumers = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the PriceLists app (their Integrations\PriceLists classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('PriceLists');
  }

  /**
   * Registers a document-item model which price lists can price.
   *
   * The adapter maps the item model to the field names price lists need:
   *   productField, quantityField, priceField, discountField (nullable), vatField (nullable),
   *   outputMap (canonical calculator key => column; empty if the item model recalculates its own prices),
   *   parent => [
   *     model (FQN of the parent document model), fkField (column of the item pointing to the parent),
   *     customerField, supplierField, currencyField, dateField, typeField, purchaseValue,
   *     shopField, cashRegisterField  (all optional)
   *   ]
   *
   * @param AppInterface $app App providing the item model.
   * @param string $itemModelClass Class of the item model.
   * @param array $adapter The adapter.
   *
   * @return void
   */
  public function addItemAdapter(AppInterface $app, string $itemModelClass, array $adapter): void
  {
    $this->itemAdapters[$itemModelClass] = $adapter;
  }

  /**
   * Returns item adapters registered by addItemAdapter().
   *
   * @return array<string, array> [ itemModelClass => adapter ]
   */
  public function getItemAdapters(): array
  {
    $this->lazyLoadIntegrations();
    return $this->itemAdapters;
  }

  /**
   * Registers the app as a consumer of the price calculator: the app reads the config key `priceCalculatorService`
   * (a class implementing Hubleto\Erp\Interfaces\PriceCalculatorInterface). The Settings page of price lists
   * offers a switch for each consumer.
   *
   * The consumer is an array:
   *   - title: translated title shown in the Settings page
   *   - configPath: path of the config key, e.g. 'apps/Hubleto\\App\\Community\\Orders/priceCalculatorService'
   *
   * @param AppInterface $app The consuming app.
   * @param array $consumer The consumer.
   *
   * @return void
   */
  public function addPriceCalculatorConsumer(AppInterface $app, array $consumer): void
  {
    $this->priceCalculatorConsumers[get_class($app)] = $consumer;
  }

  /**
   * Returns price calculator consumers registered by addPriceCalculatorConsumer().
   *
   * @return array<string, array> [ appClass => consumer ]
   */
  public function getPriceCalculatorConsumers(): array
  {
    $this->lazyLoadIntegrations();
    return $this->priceCalculatorConsumers;
  }

}
