<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class OrderDeal_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('orders_deals');
    $this->createTable('orders_deals', [
      'id' => 'int(8) primary key auto_increment',
      'id_order' => 'int(8) NULL default NULL',
      'id_deal' => 'int(8) NULL default NULL',
    ], ['id', 'id_order', 'id_deal']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('orders_deals');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_deals', 'id_order', 'orders');
    $this->addForeignKey('orders_deals', 'id_deal', 'deals');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_deals', 'id_order');
    $this->dropForeignKey('orders_deals', 'id_deal');
  }
}