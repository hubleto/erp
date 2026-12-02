<?php

namespace Hubleto\App\Community\Drive;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    $this->router()->crud('drive/files', Controllers\Files::class);

    $this->router()->get([
      '/^drive\/api\/get-file-info\/?$/' => Controllers\Api\GetFileInfo::class,
      '/^drive\/api\/upload-file\/?$/' => Controllers\Api\UploadFile::class,
      '/^drive\/api\/get-folder-content\/?$/' => Controllers\Api\GetFolderContent::class,
      '/^drive\/download\/?$/' => Controllers\Download::class,
      '/^drive\/?$/' => Controllers\Home::class,
    ]);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Folder::class)->upgradeSchema();
      $this->getModel(Models\File::class)->upgradeSchema();
    }
  }

  public function generateDemoData(): void
  {
  }

}
