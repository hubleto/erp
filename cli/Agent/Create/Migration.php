<?php declare(strict_types=1);

namespace Hubleto\Erp\Cli\Agent\Create;

use Hubleto\Framework\Interfaces\ModelInterface;
use Hubleto\Framework\Db\ModelSQLCommandsGenerator;

class Migration extends \Hubleto\Erp\Cli\Agent\Command
{
  public function run(): void
  {
    $appNamespace = $this->appManager()->sanitizeAppNamespace((string) ($this->arguments[3] ?? ''));
    $model = (string) ($this->arguments[4] ?? '');
    $noPrompt = (bool) ($this->arguments[5] ?? false);

    $modelSingularForm = $model;
    $modelPluralForm = $model . 's';
    $modelPluralFormKebab = \Hubleto\Framework\Helper::pascalToKebab($modelPluralForm);

    $this->appManager()->init();

    if (empty($appNamespace)) {
      throw new \Exception("<appNamespace> not provided.");
    }
    if (empty($model)) {
      if (!$noPrompt) {
        $allModels = $this->terminal()->confirm("Model name not provided. Do you want to do this for all models in the specified app?");
        if (!$allModels) {
          throw new \Exception("<model> not provided.");
        }
      }
    }

    $app = $this->getService($appNamespace . '\\Loader');

    if (!$app) {
      throw new \Exception("App '{$appNamespace}' does not exist or is not installed.");
    }

    $tplFolder = __DIR__ . '/../../Templates/snippets';
    $this->renderer()->addNamespace($tplFolder, 'snippets');

    if (empty($model)) {
      $queue = $app->getAvailableModelClasses();
    } else {
      $queue = [ $appNamespace . '\\Models\\' . $model];
    }

    /** @var ModelSQLCommandsGenerator */
    $sqlGenerator = $this->getService(ModelSQLCommandsGenerator::class);

    foreach ($queue as $class) {
      $classObject = new $class;

      if (!($classObject instanceof ModelInterface)) {
        throw new \Exception("Class '{$class}' does not implement ModelInterface.");
      }

      $className = basename(str_replace('\\', '/', $class));

      if (!is_file($app->srcFolder . '/Models/' . $className . '.php')) {
        throw new \Exception("Model '{$class}' does not exist in app '{$appNamespace}'.");
      }

      $definition = $sqlGenerator->getMigrationDefinition($classObject);
      $table = $this->exportValue($definition['table']);

      $upgradeSchema = ['$this->dropTable(' . $table . ');', '$this->createTable(' . $table . ', ['];
      foreach ($definition['columns'] as $column => $columnDefinition) {
        $upgradeSchema[] = '  ' . $this->exportValue($column) . ' => ' . $this->exportValue($columnDefinition) . ',';
      }
      $createTableTail = ']';
      if (!empty($definition['indexes']) || !empty($definition['uniques'])) {
        $createTableTail .= ', ' . $this->exportIndexes($definition['indexes']);
      }
      if (!empty($definition['uniques'])) {
        $createTableTail .= ', ' . $this->exportIndexes($definition['uniques']);
      }
      if (strtolower($definition['engine']) != 'innodb') {
        $createTableTail .= ', engine: ' . $this->exportValue($definition['engine']);
      }
      $upgradeSchema[] = $createTableTail . ');';

      $upgradeForeignKeys = [];
      $downgradeForeignKeys = [];
      foreach ($definition['foreignKeys'] as $fk) {
        $upgradeForeignKeys[] = '$this->addForeignKey(' . $table . ', ' . $this->exportValue($fk['column']) . ', ' . $this->exportValue($fk['refTable'])
          . ($fk['refColumn'] == 'id' ? '' : ', refColumn: ' . $this->exportValue($fk['refColumn']))
          . (strtoupper($fk['onDelete']) == 'RESTRICT' ? '' : ', onDelete: ' . $this->exportValue(strtoupper($fk['onDelete'])))
          . (strtoupper($fk['onUpdate']) == 'RESTRICT' ? '' : ', onUpdate: ' . $this->exportValue(strtoupper($fk['onUpdate'])))
          . ');';
        $downgradeForeignKeys[] = '$this->dropForeignKey(' . $table . ', ' . $this->exportValue($fk['column']) . ');';
      }

      $migrationCounter = 1;

      $tplVars = [
        'appNamespace' => $appNamespace,
        'model' => $className,
        'date' => date('Ymd'),
        'upgradeSchema' => join("\n    ", $upgradeSchema),
        'downgradeSchema' => '$this->dropTable(' . $table . ');',
        'upgradeForeignKeys' => join("\n    ", $upgradeForeignKeys),
        'downgradeForeignKeys' => join("\n    ", $downgradeForeignKeys),
        'migrationCounter' => '0001',
      ];

      if (!is_dir($app->srcFolder . '/Models')) {
        mkdir($app->srcFolder . '/Models');
      }
      if (!is_dir($app->srcFolder . '/Models/Migrations')) {
        mkdir($app->srcFolder . '/Models/Migrations');
      }

      file_put_contents($app->srcFolder . '/Models/Migrations/' . $className . '_' . str_pad((string) $migrationCounter, 4, '0', STR_PAD_LEFT) . '.php', $this->renderer()->renderView('@snippets/ModelMigration.php.twig', $tplVars));

      $this->terminal()->white("\n");
      $this->terminal()->cyan("Migration " . $class . '_0001.php' . " in '{$appNamespace}' created successfully.\n");
    }

    $this->terminal()->yellow("\n");
    $this->terminal()->yellow("💡  TIPS:\n");
    $this->terminal()->yellow("💡  -> Make sure to verify whether the generated migrations are correct.\n");
  }

  /**
   * Exports a string as a PHP literal for generated code.
   *
   * @param string $value The value.
   *
   * @return string PHP literal, e.g. 'varchar(255)'.
   */
  private function exportValue(string $value): string
  {
    return var_export($value, true);
  }

  /**
   * Exports a list of indexes as a PHP array literal in the format of Migration::createTable().
   *
   * @param array<string, array<string>> $indexes Index name => list of column names.
   *
   * @return string PHP array literal, e.g. ['id', 'uid' => 'token', 'name_code' => ['name', 'code']].
   */
  private function exportIndexes(array $indexes): string
  {
    $items = [];
    foreach ($indexes as $name => $columns) {
      $columnsCode = count($columns) == 1
        ? $this->exportValue($columns[0])
        : '[' . join(', ', array_map(fn($c) => $this->exportValue($c), $columns)) . ']';
      $items[] = ($name === $columns[0] ? '' : $this->exportValue((string) $name) . ' => ') . $columnsCode;
    }
    return '[' . join(', ', $items) . ']';
  }

}
