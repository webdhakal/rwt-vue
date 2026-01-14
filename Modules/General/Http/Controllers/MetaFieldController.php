<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Modules\General\Interfaces\MetaFieldRepositoryInterface;

class MetaFieldController extends Controller
{
    public function __construct(protected MetaFieldRepositoryInterface $metafieldRepository) {}

    public function index(Request $request)
    {
        $prepareData = [
            'refund_reasons'   => $this->metafieldRepository->getRefundReasons(),
            'tags'             => $this->metafieldRepository->getTags(),
            'enums'            => $this->metafieldRepository->getEnums(),
            // 'role_permissions' => $this->metafieldRepository->getRolePermissions(),
        ];

        // 1. Top-level field filtering: ?fields=...
        $requestedFields = array_filter(explode(',', $request->input('fields', '')));
        if ($requestedFields) {
            $prepareData = array_intersect_key($prepareData, array_flip($requestedFields));
        }

        // 2. Sub-filter enums: ?enum=business_type,user_status
        if (isset($prepareData['enums'])) {
            $enumParam = $request->input('enums', []);

            if ($enumParam) {
                $enumKeys = is_array($enumParam)
                    ? $enumParam
                    : array_filter(explode(',', $enumParam));

                $validEnumKeys = array_keys($prepareData['enums']);
                $enumKeys = array_intersect($enumKeys, $validEnumKeys);

                if (!empty($enumKeys)) {
                    $prepareData['enums'] = array_intersect_key(
                        $prepareData['enums'],
                        array_flip($enumKeys)
                    );
                } else {
                    $prepareData['enums'] = [];
                }
            }
        }

        return $this->successResponse($prepareData);
    }
}
