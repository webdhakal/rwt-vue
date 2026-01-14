<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface MetaFieldRepositoryInterface extends BaseRepositoryInterface
{
    public function getRefundReasons();
    public function getBranches();
    public function getReviewReasons();
    public function getCategories($type = 'product');
    public function getColors($type = 'product');
    public function getSizes($type = 'product');
    public function getTags();
    public function getEnums();
    public function getRolePermissions();
    public function countries();
    public function states();
    public function cities();
}
