<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Version_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('documents_versions', 'version', 'int(8)', index: true);

    $this->addColumn('documents_versions', 'created_on', 'datetime', index: true);

    $this->addColumn('documents_versions', 'id_created_by', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents_versions', 'version');
    $this->dropColumn('documents_versions', 'created_on');
    $this->dropColumn('documents_versions', 'id_created_by');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('documents_versions', 'id_created_by', 'users', name: 'fk__documents_versions__id_created_by');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents_versions', 'id_created_by', 'fk__documents_versions__id_created_by');
  }
}