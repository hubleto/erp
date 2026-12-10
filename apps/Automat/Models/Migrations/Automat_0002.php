<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

// Record model (fully qualified model class name) the automat is evaluated for. Empty = any record model.
class Automat_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->db->execute("ALTER TABLE `automats` ADD COLUMN `model` varchar(255) NULL DEFAULT NULL AFTER `trigger`");
    $this->db->execute("ALTER TABLE `automats` ADD INDEX `model` (`model`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("ALTER TABLE `automats` DROP INDEX `model`");
    $this->db->execute("ALTER TABLE `automats` DROP COLUMN `model`");
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
