<?php

namespace Hubleto\App\Community\Products\Models;

use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Image;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Exceptions\RecordSaveException;

class Product extends \Hubleto\Erp\Model
{
  public const TYPE_CONSUMABLE = 1;
  public const TYPE_STORABLE = 2;
  public const TYPE_SERVICE = 3;

  public const INVOICING_POLICY_ORDER = 1;
  public const INVOICING_POLICY_DELIVERY = 2;
  public const INVOICING_POLICY_MANUAL = 99;

  const TYPE_ENUM_VALUES = [
    self::TYPE_CONSUMABLE => "Consumable",
    self::TYPE_STORABLE => "Storable",
    self::TYPE_SERVICE => "Service",
  ];

  const INVOICING_POLICY_ENUM_VALUES = [
    self::INVOICING_POLICY_ORDER => "Order",
    self::INVOICING_POLICY_DELIVERY => "Delivery",
    self::INVOICING_POLICY_MANUAL => "Manual",
  ];

  // The base unit is a fixed measure, not a DB row. measure -> what it counts; symbol -> how it shows.
  public const BASE_MEASURE_COUNT = 1;
  public const BASE_MEASURE_MASS = 2;
  public const BASE_MEASURE_VOLUME = 3;
  public const BASE_MEASURE_LENGTH = 4;

  const BASE_MEASURE_ENUM_VALUES = [
    self::BASE_MEASURE_COUNT => "Count (pieces)",
    self::BASE_MEASURE_MASS => "Mass (weight)",
    self::BASE_MEASURE_VOLUME => "Volume (capacity)",
    self::BASE_MEASURE_LENGTH => "Length (distance)",
  ];

  const BASE_MEASURE_SYMBOLS = [
    self::BASE_MEASURE_COUNT => 'pcs',
    self::BASE_MEASURE_MASS => 'kg',
    self::BASE_MEASURE_VOLUME => 'l',
    self::BASE_MEASURE_LENGTH => 'm',
  ];

  public function baseMeasureSymbol(?int $measure): string
  {
    return self::BASE_MEASURE_SYMBOLS[$measure ?? self::BASE_MEASURE_COUNT] ?? 'pcs';
  }

  protected function physicalFacts(?float $length, ?float $width, ?float $height, ?float $weight, ?float $netWeight = null): array
  {
    $volume = ($length > 0 && $width > 0 && $height > 0) ? $length * $width * $height : null;
    return array_filter([
      $length > 0 ? $this->translate('length') . ' ' . $length . ' m' : null,
      $width > 0 ? $this->translate('width') . ' ' . $width . ' m' : null,
      $height > 0 ? $this->translate('height') . ' ' . $height . ' m' : null,
      $volume !== null ? $this->translate('volume') . ' ' . round($volume, 4) . ' m3' : null,
      $weight > 0 ? $this->translate('gross weight') . ' ' . $weight . ' kg' : null,
      $netWeight > 0 ? $this->translate('net weight') . ' ' . $netWeight . ' kg' : null,
    ]);
  }

  public string $table = 'products';
  public string $recordManagerClass = RecordManagers\Product::class;
  public ?string $lookupSqlValue = 'concat("[", ifnull({%TABLE%}.ean, ""), "] ", ifnull({%TABLE%}.name, ""))';
  public ?string $lookupUrlAdd = 'products/add';
  public ?string $lookupUrlDetail = 'products/{%ID%}';

  public array $relations = [
    'GROUP' => [ self::HAS_ONE, Group::class, 'id', 'id_group'],
    'CATEGORY' => [ self::HAS_ONE, Category::class, 'id', 'id_category'],
    'PACKAGING' => [ self::HAS_MANY, ProductPackaging::class, 'id_product', 'id'],
  ];

  // Gross is the goods plus their sales packaging, so it cannot be the smaller of the two. The form
  // shows the difference back as the packaging weight, but an import or the API reaches neither.
  // Only guard the pair when both are filled in - either one alone is a legitimate half-entry.
  public function validateWeights(array $record): void
  {
    $gross = (float) ($record['base_weight'] ?? 0);
    $net = (float) ($record['base_net_weight'] ?? 0);
    if ($gross > 0 && $net > 0 && $net > $gross) {
      throw new RecordSaveException($this->translate('Net weight cannot be higher than gross weight.'));
    }
  }

  public function onBeforeCreate(array $record): array
  {
    $record = parent::onBeforeCreate($record);
    $this->validateWeights($record);
    return $record;
  }

  public function onBeforeUpdate(array $record): array
  {
    $record = parent::onBeforeUpdate($record);
    $this->validateWeights($record);
    return $record;
  }

  public function describeColumns(): array
  {
    // joined with +, because array_merge() would renumber the types from 0 and wrong values would be saved
    $typeEnumValues = array_map(fn($v) => $this->translate($v), self::TYPE_ENUM_VALUES)
      + $this->getService(\Hubleto\App\Community\Products\Services\Integrations::class)->getProductTypes()
    ;

    $typeDescription = 
      $this->translate('Consumables are physical products for which you do not manage inventory levels - they are always available. ')
      . $this->translate('Storable products are physical items for which you manage inventory levels.')
    ;

    $invoicingPolicyDescription = 
      $this->translate('Order: An invoice is generated immediately after a sales order is confirmed. ')
      . $this->translate('Delivery: An invoice is generated immediately after the delivery is completed. ')
      . $this->translate('Manual: Invoice is not automatically generated.')
    ;

    return array_merge(parent::describeColumns(), [
      'ean' => (new Varchar($this, $this->translate('EAN')))->setDefaultVisible(),
      'name' => (new Varchar($this, $this->translate('Name')))->setRequired()->setDefaultVisible()->setIcon(self::COLUMN_NAME_DEFAULT_ICON),
      'id_group' => (new Lookup($this, $this->translate('Group'), Group::class)),
      'id_category' => (new Lookup($this, $this->translate('Category'), Category::class)),
      'type' => (new Integer($this, $this->translate('Product Type')))->setEnumValues($typeEnumValues)->setHint($typeDescription)->setDefaultVisible(),
      'invoicing_policy' => (new Integer($this, $this->translate('Invoicing policy')))->setEnumValues(array_map(fn($v) => $this->translate($v), self::INVOICING_POLICY_ENUM_VALUES))->setHint($invoicingPolicyDescription),
      'is_on_sale' => new Boolean($this, $this->translate('On sale'))->setDefaultVisible(),
      'image_1' => new Image($this, $this->translate('Image 1')),
      'image_2' => new Image($this, $this->translate('Image 2')),
      'image_3' => new Image($this, $this->translate('Image 3')),
      'image_4' => new Image($this, $this->translate('Image 4')),
      'image_5' => new Image($this, $this->translate('Image 5')),
      'description' => new Text($this, $this->translate('Description')),
      'notes' => new Text($this, $this->translate('Internal notes')),
      'sales_price' => (new Decimal($this, $this->translate('Sales price')))->setDefaultVisible()->setUnit($this->locale()->getCurrencySymbol()),
      'base_measure' => (new Integer($this, $this->translate('Base unit')))->setEnumValues(array_map(fn($v) => $this->translate($v), self::BASE_MEASURE_ENUM_VALUES))->setDefaultValue(self::BASE_MEASURE_COUNT)->setDefaultVisible(),
      // gross = goods + their own sales packaging; this is what ships and what loads a rack
      'base_weight' => (new Decimal($this, $this->translate('Base unit gross weight')))->setUnit('kg')
        ->setHint($this->translate('Weight of one base unit including its sales packaging. Used for shipping and warehouse load.')),
      'base_net_weight' => (new Decimal($this, $this->translate('Base unit net weight')))->setUnit('kg')
        ->setHint($this->translate('Weight of the goods alone, without any packaging. Used for labelling, recipes and customs.')),
      'base_length' => (new Decimal($this, $this->translate('Base unit length')))->setUnit('m'),
      'base_width' => (new Decimal($this, $this->translate('Base unit width')))->setUnit('m'),
      'base_height' => (new Decimal($this, $this->translate('Base unit height')))->setUnit('m'),
      'is_lot_tracked' => (new Boolean($this, $this->translate('Track lots/batches')))->setDefaultValue(false)
        ->setHint($this->translate('Stock of this product is identified per lot/batch.')),
      'margin' => (new Decimal($this, $this->translate('Margin')))->setUnit("%")->setColorScale('bg-light-blue-to-dark-blue'),
      'vat' => (new Decimal($this, $this->translate('VAT')))->setUnit("%"),
      'qr_code_data' => new Varchar($this, $this->translate('Data ')),
      'is_single_order_possible' => new Boolean($this, $this->translate('Single unit order possible')),
      'sale_ended' => new Date($this, $this->translate('Sale ended')),
      'show_price' => new Boolean($this, $this->translate('Show price to customer')),
      'price_after_reweight' => new Boolean($this, $this->translate('Set price after reweight?')),
      'needs_reordering' => new Boolean($this, $this->translate('Needs reordering?')),
      'storage_rules' => new Text($this, $this->translate('Storage rules')),
    ]);
  }

  /**
   * [Description for describeTable]
   *
   * @return \Hubleto\Framework\Description\Table
   * 
   */
  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();

    $description->ui['title'] = $this->translate('Products');
    $description->ui["addButtonText"] = $this->translate("Add product");
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    $description->addFilter('fProductType', [
      'title' => $this->translate('Type'),
      'type' => 'multipleSelectButtons',
      'options' => array_map(fn($v) => $this->translate($v), self::TYPE_ENUM_VALUES)
    ]);

    $description->addFilter('fProductInvoicingPolicy', [
      'title' => $this->translate('Invoicing policy'),
      'type' => 'multipleSelectButtons',
      'options' => array_map(fn($v) => $this->translate($v), self::INVOICING_POLICY_ENUM_VALUES)
    ]);

    $fGroupOptions = [];
    foreach ($this->getModel(Group::class)->record->get() as $value) {
      $fGroupOptions[$value->id] = $value->title;
    }
    $description->addFilter('fProductGroup', [
      'title' => $this->translate('Group'),
      'type' => 'multipleSelectButtons',
      'options' => $fGroupOptions,
    ]);

    return $description;
  }

  /**
   * [Description for getAiAssistantContext]
   *
   * @param int $sensitivityLevel
   * @param int $recordId
   * 
   * @return array
   * 
   */
  public function getAiAssistantContext(int $sensitivityLevel, int $recordId): array
  {
    $product = $this->record->prepareReadQuery()
      ->where('products.id', $recordId)
      ->with('GROUP')
      ->with('CATEGORY')
      ->with('PACKAGING')
      ->with('PACKAGING.UNIT')
      ->first()
    ;

    if (!$product) return [];

    $context = [
      'EAN code' => $product->ean,
      'Product name' => $product->name,
      'Product group' => $product->GROUP?->name,
      'Product category' => $product->CATEGORY?->name,
      'Product category description' => $product->CATEGORY?->short_description,
      'Product image #1' => $this->env()->uploadUrl . '/' . $product->image_1,
      'Product image #2' => $this->env()->uploadUrl . '/' . $product->image_2,
      'Product image #3' => $this->env()->uploadUrl . '/' . $product->image_3,
      'Product image #4' => $this->env()->uploadUrl . '/' . $product->image_4,
      'Product image #5' => $this->env()->uploadUrl . '/' . $product->image_5,
      'Product description' => $product->description,
      'Product sales price' => $product->sales_price,
      'Product base unit' => $this->baseMeasureSymbol($product->base_measure),
      'Product base unit size' => implode(', ', $this->physicalFacts($product->base_length, $product->base_width, $product->base_height, $product->base_weight, $product->base_net_weight)),
      'Product sales margin' => $product->margin,
    ];

    foreach ($product->PACKAGING ?? [] as $packaging) {
      $packagingUnitName = $packaging->UNIT?->name ?? $this->translate('package');
      $packagingFacts = $this->physicalFacts($packaging->length, $packaging->width, $packaging->height, $packaging->weight);
      if ($packaging->description) $packagingFacts[] = $packaging->description;
      $context['Packaging: ' . $packagingUnitName] = implode(', ', $packagingFacts);
    }

    return $context;
  }
}
