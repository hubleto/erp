<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class History_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('order_histories');
    $this->createTable('order_histories', [
      'id' => 'int(8) primary key auto_increment',
      'id_order' => 'int(8) NULL default NULL',
      'short_description' => 'varchar(255)',
      'long_description' => 'text',
      'date_time' => 'datetime',
    ], ['id', 'id_order', 'date_time']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('order_histories');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('order_histories', 'id_order', 'orders');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('order_histories', 'id_order');
  }
}