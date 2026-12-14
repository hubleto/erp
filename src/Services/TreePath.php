<?php

namespace Hubleto\Erp\Services;

/**
 * Materialized paths of tree records (e.g. "/1/5/23/" = record 23 under 5 under 1). A path column makes reading
 * of whole sub-trees cheap (`path LIKE '/1/5/%'`), e.g. for roll-up sums in charts of accounts.
 *
 * Usage in a model: call update() in onAfterCreate() and onAfterUpdate(), and assertNoCycle() in onBeforeUpdate().
 */
class TreePath extends \Hubleto\Erp\Core
{

  /**
   * Returns the path of a record from its parent's path.
   *
   * @param string $parentPath Path of the parent ('' for roots).
   * @param int $id
   *
   * @return string
   */
  public function buildPath(string $parentPath, int $id): string
  {
    $parentPath = $parentPath === '' ? '/' : rtrim($parentPath, '/') . '/';
    return $parentPath . $id . '/';
  }

  /**
   * Updates the path of a record and of all its descendants (after the record was created or moved).
   *
   * @param \Hubleto\Framework\Model $model
   * @param int $id
   * @param string $parentColumn
   * @param string $pathColumn
   *
   * @return string The new path of the record.
   */
  public function update(\Hubleto\Framework\Model $model, int $id, string $parentColumn = 'id_parent', string $pathColumn = 'tree_path'): string
  {
    $record = $model->record->newQuery()->where('id', $id)->first([$parentColumn, $pathColumn]);
    if (!$record) return '';

    $idParent = (int) ($record->{$parentColumn} ?? 0);
    $parentPath = '';
    if ($idParent > 0) {
      $parentPath = (string) $model->record->newQuery()->where('id', $idParent)->value($pathColumn);
      if ($parentPath === '') $parentPath = $this->update($model, $idParent, $parentColumn, $pathColumn);
    }

    $oldPath = (string) ($record->{$pathColumn} ?? '');
    $newPath = $this->buildPath($parentPath, $id);
    if ($oldPath === $newPath) return $newPath;

    $model->record->newQuery()->where('id', $id)->update([$pathColumn => $newPath]);

    if ($oldPath !== '') {
      // move the sub-tree
      $table = $model->table;
      $model->record->getConnection()->update(
        'update `' . $table . '` set `' . $pathColumn . '` = concat(?, substring(`' . $pathColumn . '`, ?)) where `' . $pathColumn . '` like ? and id <> ?',
        [$newPath, strlen($oldPath) + 1, addcslashes($oldPath, '%_\\') . '%', $id]
      );
    }

    return $newPath;
  }

  /**
   * Throws an exception if the new parent of a record is the record itself or one of its descendants.
   *
   * @param \Hubleto\Framework\Model $model
   * @param int $id
   * @param int $idNewParent
   * @param string $parentColumn
   *
   * @return void
   */
  public function assertNoCycle(\Hubleto\Framework\Model $model, int $id, int $idNewParent, string $parentColumn = 'id_parent'): void
  {
    $visited = [];
    $idCurrent = $idNewParent;
    while ($idCurrent > 0) {
      if ($idCurrent == $id) throw new \Exception($this->translate('A record cannot be placed under itself or under its own child.'));
      if (isset($visited[$idCurrent])) break;
      $visited[$idCurrent] = true;
      $idCurrent = (int) $model->record->newQuery()->where('id', $idCurrent)->value($parentColumn);
    }
  }

}
