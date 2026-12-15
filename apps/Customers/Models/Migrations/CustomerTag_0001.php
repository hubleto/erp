<?php

namespace Hubleto\App\Community\Customers\Models\Migrations;

use Hubleto\Framework\Migration;

class CustomerTag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('cross_customer_tags');
    $this->createTable('cross_customer_tags', [
      'id' => 'int(8) primary key auto_increment',
      'id_customer' => 'int(8) NULL default NULL',
      'id_tag' => 'int(8) NULL default NULL',
    ], ['id', 'id_customer', 'id_tag']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('cross_customer_tags');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cross_customer_tags', 'id_customer', 'customers');
    $this->addForeignKey('cross_customer_tags', 'id_tag', 'customer_tags');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cross_customer_tags', 'id_customer');
    $this->dropForeignKey('cross_customer_tags', 'id_tag');
  }
}