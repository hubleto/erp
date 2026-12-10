<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

// Automats can be disabled. Only enabled automats are run. Existing automats stay enabled.
class Automat_0003 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->db->execute("ALTER TABLE `automats` ADD COLUMN `is_enabled` int(1) NOT NULL DEFAULT 1 AFTER `name`");
    $this->db->execute("ALTER TABLE `automats` ADD INDEX `is_enabled` (`is_enabled`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("ALTER TABLE `automats` DROP INDEX `is_enabled`");
    $this->db->execute("ALTER TABLE `automats` DROP COLUMN `is_enabled`");
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
