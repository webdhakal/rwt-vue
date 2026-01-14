<?php

namespace App\Http\Middleware;

use App\Enums\UserRoleEnum;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Entities\User;
use Symfony\Component\HttpFoundation\Response;

class AppendMorphsToRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->auth;

        if ($user && $request->method() == 'POST') {
            $this->addedableRelation($request, $user);
            $this->orderableRelation($request, $user);
            $this->reviewableRelation($request, $user);
        }

        // assign role to except delivery man
        if ($user && $user->hasAnyRole(array_diff(UserRoleEnum::adminRoleUser(), [UserRoleEnum::DELIVERY_MAN->value]))) {
            $this->deliverableRelation($request);
        }

        if ($user && !in_array($request->method(), ['GET', 'POST'])) {
            $this->updateableRelation($request, $user);
        }

        return $next($request);
    }

    private function addedableRelation($request, $user)
    {
        return $request->merge([
            'addedable_type' => get_class($user),
            'addedable_id'   => $user->id,
        ]);
    }

    private function orderableRelation($request, $user)
    {
        return $request->merge([
            'orderable_type' => get_class($user),
            'orderable_id'   => $user->id,
        ]);
    }

    private function updateableRelation($request, $user)
    {
        return $request->merge([
            'updateable_type' => get_class($user),
            'updateable_id'   => $user->id,
        ]);
    }

    private function reviewableRelation($request, $user)
    {
        return $request->merge([
            'reviewable_type' => get_class($user),
            'reviewable_id'   => $user->id,
        ]);
    }

    private function deliverableRelation($request)
    {
        if (!filled($request->assign_to)) {
            return [];
        }

        $assignedDeliveryMan = User::whereUuid($request->assign_to)->first();

        if (!$assignedDeliveryMan) {
            return [];
        }

        return $request->merge([
            'deliverable_type' => $assignedDeliveryMan::class,
            'deliverable_id'   => $assignedDeliveryMan->id,
        ]);
    }
}
