<?php

namespace Hubleto\App\Community\Drive\Controllers\Api;

use Exception;
use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;
use Hubleto\Framework\Helper;

class GetFileInfo extends \Hubleto\Erp\Controllers\ApiController
{
  public function renderJson(): array
  {
    $path = $this->router()->urlParamAsString('path');

    $mFile = $this->getModel(File::class);
    $file = $mFile->record->with('FOLDER')->where('path', $path)->first();

    $size = 0;
    $mimeType = "";

    if ($file) {
      $folderUid = $file->FOLDER?->uid ?? '';
      $fileUid = $file->uid ?? '';

      $filePath = $this->env()->uploadFolder . DIRECTORY_SEPARATOR . $file->path;
      if (is_file($filePath)) {
        $size = filesize($filePath);
        $mimeType = mime_content_type($filePath);
      }
    }

    return [
      "id" => $file->id ?? 0,
      "uid" => $file->uid ?? 0,
      "name" => $file->name ?? '',
      "size" => $size,
      "mimeType" => $mimeType,
      "downloadUrl" => $this->env()->projectUrl . '/drive/download?f=' . $folderUid . ':' . $fileUid,
    ];
  }
}
