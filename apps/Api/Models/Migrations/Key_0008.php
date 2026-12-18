<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * API keys: adds the name of the key (`name`), to recognize the key. Existing keys stay without a name.
 */
class Key_0008 extends Migration
{

  /**
   * Adds the column `name`.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_keys', 'name', 'varchar(255) NULL DEFAULT NULL', after: 'id');
  }

  /**
   * Drops the column `name`.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('api_keys', 'name');
  }


  /**
   * Adds the foreign key to `companies`.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
  }

  /**
   * Drops the foreign key to `companies`.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
  }
}
