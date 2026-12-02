<?php

namespace Hubleto\App\Community\Drive\Models\RecordManagers;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class File extends \Hubleto\Erp\RecordManager
{
  public $table = 'drive_files';

  public function FOLDER(): BelongsTo
  {
    return $this->belongsTo(Folder::class, 'id_folder', 'id');
  }

}
