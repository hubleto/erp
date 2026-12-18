<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Versions of documents: adds notes of the version (`notes`), e.g. the period of a generated report.
 */
class Version_0003 extends Migration
{

  /**
   * Adds the column `notes`.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('documents_versions', 'notes', 'text NULL DEFAULT NULL');
  }

  /**
   * Drops the column `notes`.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('documents_versions', 'notes');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
