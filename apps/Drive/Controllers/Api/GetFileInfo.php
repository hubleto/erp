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
    $file = $this->router()->urlParamAsString('file');

    $mFile = $this->getModel(File::class);
    $info = $mFile->record->with('FOLDER')->where('file', $file)->first();

    $size = 0;
    $mimeType = "";

    if ($info) {
      $folderUid = $info->FOLDER?->uid ?? '';
      $fileUid = $info->uid;

      $filePath = $this->env()->uploadFolder . DIRECTORY_SEPARATOR . $info->file;
      if (is_file($filePath)) {
        $size = filesize($filePath);
        $mimeType = mime_content_type($filePath);
      }
    }

    return [
      "file" => $file,
      "name" => $info->name,
      "size" => $size,
      "mimeType" => $mimeType,
      "downloadUrl" => $this->env()->projectUrl . '/drive/download?fd=' . $folderUid . '&fl=' . $fileUid,
    ];
  }
}
