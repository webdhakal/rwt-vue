<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CsvFileRepositoryInterface;
use Modules\General\Entities\CsvFile;
use App\Base\BaseRepository;

class CsvFileRepository extends BaseRepository implements CsvFileRepositoryInterface
{
    public function __construct(CsvFile $model)
    {
        parent::__construct($model);
    }
}
