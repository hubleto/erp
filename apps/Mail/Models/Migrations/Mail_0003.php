<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Failed sending of an e-mail: time and error message of the last failed attempt.
 * Failed e-mails are listed in Mail > Failed to send and can be sent again.
 */
class Mail_0003 extends Migration
{

  /**
   * The migration may run on a database where the columns already exist
   * (e.g. added by hand or by an interrupted run), so it is idempotent.
   */
  protected function columnExists(string $table, string $column): bool
  {
    $rows = $this->db->fetchAll("
      select 1 from information_schema.columns
      where table_schema = database() and table_name = :table and column_name = :column
    ", ['table' => $table, 'column' => $column]);
    return !empty($rows);
  }

  protected function indexExists(string $table, string $index): bool
  {
    $rows = $this->db->fetchAll("
      select 1 from information_schema.statistics
      where table_schema = database() and table_name = :table and index_name = :index
    ", ['table' => $table, 'index' => $index]);
    return !empty($rows);
  }

  public function upgradeSchema(): void
  {
    if (!$this->columnExists('mails', 'datetime_send_failed')) {
      $this->db->execute("alter table `mails` add `datetime_send_failed` datetime NULL default NULL");
    }
    if (!$this->columnExists('mails', 'send_error')) {
      $this->db->execute("alter table `mails` add `send_error` text NULL");
    }
    if (!$this->indexExists('mails', 'datetime_send_failed')) {
      $this->db->execute("alter table `mails` add index `datetime_send_failed` (`datetime_send_failed`)");
    }
  }

  public function downgradeSchema(): void
  {
    foreach (['datetime_send_failed', 'send_error'] as $column) {
      if ($this->columnExists('mails', $column)) {
        $this->db->execute("alter table `mails` drop `{$column}`");
      }
    }
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
