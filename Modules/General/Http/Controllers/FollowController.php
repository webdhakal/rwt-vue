<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use App\Enums\UserRoleEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Entities\User;
use Modules\Admin\Entities\Vendor;
use Modules\Admin\Transformers\UserResource;
use Modules\Admin\Transformers\VendorResource;
use Modules\General\Interfaces\FollowRepositoryInterface;
use Modules\General\Http\Requests\FollowRequest;
use Modules\General\Transformers\FollowCollection;
use Modules\General\Transformers\FollowResource;

class FollowController extends Controller
{
    public function __construct(protected FollowRepositoryInterface $followRepository) {}

    public function index()
    {
        $follows = $this->followRepository->all();
        $payload = new FollowCollection($follows);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $follow = $this->followRepository->findOne($id);
        $payload = new FollowResource($follow);

        return $this->editResponse($payload);
    }

    public function store(FollowRequest $request)
    {
        $follow = $this->followRepository->store($request);
        $payload = new FollowResource($follow);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $follow = $this->followRepository->findByUuid($uuid);
        $payload = new FollowResource($follow);

        return $this->showResponse($payload);
    }

    public function update(FollowRequest $request, $uuid)
    {
        $follow = $this->followRepository->update($request, $uuid);
        $payload = new FollowResource($follow);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->followRepository->destroy($uuid);

        $this->setMessage(__('Follow Delete Success...'));
        return $this->deletedResponse();
    }

    /**
     * Follow a user or vendor
     */
    public function follow(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:user,vendor',
            'id'   => 'required|integer|exists:' . ($request->type === 'user' ? 'users' : 'vendors') . ',id'
        ]);

        $follower    = $request->auth;
        $entityClass = $request->type === 'user' ? User::class : User::isVendor()->class;
        $entity      = $entityClass::findOrFail($request->id);

        // Prevent self-following
        if ($follower instanceof User && $entity instanceof User && $follower->id === $entity->id) {
            return response()->json(['message' => 'Cannot follow yourself'], 422);
        }

        $result = $follower->follow($entity);

        return response()->json([
            'message' => $result ? 'Successfully followed' : 'Already following',
            'is_following' => true,
            'followers_count' => $entity->followersCount()
        ]);
    }

    /**
     * Unfollow a user or vendor
     */
    public function unfollow(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:user,vendor',
            'id' => 'required|integer'
        ]);

        $follower    = $request->auth;
        $entityClass = $request->type === 'user' ? User::class : User::isVendor()->class;
        $entity      = $entityClass::findOrFail($request->id);

        $result = $follower->unfollow($entity);

        return response()->json([
            'message'         => $result ? 'Successfully unfollowed' : 'Not following',
            'is_following'    => false,
            'followers_count' => $entity->followersCount()
        ]);
    }

    /**
     * Toggle follow status
     */
    public function toggle(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:user,vendor',
            'id' => 'required|integer'
        ]);

        $follower    = $request->auth;
        $entityClass = $request->type === 'user' ? User::class : User::isVendor()->class;
        $entity      = $entityClass::findOrFail($request->id);

        $wasFollowing = $follower->isFollowing($entity);
        $follower->toggleFollow($entity);
        $isNowFollowing = !$wasFollowing;

        return response()->json([
            'message'         => $isNowFollowing ? 'Now following' : 'Unfollowed',
            'is_following'    => $isNowFollowing,
            'followers_count' => $entity->followersCount()
        ]);
    }

    /**
     * Get user's followers
     */
    public function followers(Request $request, $type, $id): JsonResponse
    {
        $entityClass = $type === 'user' ? User::class : User::isVendor()->class;
        $entity = $entityClass::findOrFail($id);

        $followers = $entity->followers()
            ->with(['follower' => fn($q) => $q->select('id', 'name', 'email', 'avatar')])
            ->latest('followed_at')
            ->paginate(20);

        return response()->json([
            'followers' => $followers->items(),
            'total_count' => $entity->followersCount(),
            'pagination' => [
                'current_page' => $followers->currentPage(),
                'total_pages' => $followers->lastPage(),
                'per_page' => $followers->perPage(),
                'total' => $followers->total()
            ]
        ]);
    }

    /**
     * Get user's following list
     */
    public function following(Request $request, $type, $id): JsonResponse
    {
        $entityClass = $type === 'user' ? User::class : User::isVendor()->class;
        $entity = $entityClass::findOrFail($id);

        $following = $entity->following()
            ->with(['following' => fn($q) => $q->select('id', 'name', 'email', 'avatar')])
            ->latest('followed_at')
            ->paginate(20);

        return response()->json([
            'following' => $following->items(),
            'total_count' => $entity->followingCount(),
            'pagination' => [
                'current_page' => $following->currentPage(),
                'total_pages' => $following->lastPage(),
                'per_page' => $following->perPage(),
                'total' => $following->total()
            ]
        ]);
    }

    /**
     * Get follow suggestions
     */
    public function suggestions(Request $request): JsonResponse
    {
        $guard = $request->guard;
        $userId = Auth::guard($guard)->id();

        if ($guard === 'vendor') {
            $user = User::isVendor()->findOrFail($userId);
            $followingUserIds = $user->following()
                ->where('following_type', User::class)
                ->pluck('following_id');
            $followingVendorIds = $user->following()
                ->where('following_type', User::isVendor()->class)
                ->pluck('following_id');

            // Suggest users (popular ones the vendor doesn’t follow yet)
            $userSuggestions = User::query()
                ->whereNotIn('id', $followingUserIds)
                ->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('name', UserRoleEnum::admins());
                })
                ->withCount('followers')
                ->orderBy('followers_count', 'desc')
                ->limit(10)
                ->get();

            // Suggest vendors (competitors the vendor doesn’t follow yet)
            $vendorSuggestions = User::isVendor()->whereNotIn('id', $followingVendorIds)
                ->where('id', '!=', $user->id)
                ->withCount('followers')
                ->orderBy('followers_count', 'desc')
                ->limit(5)
                ->get();
        } else {
            $user = User::findOrFail($userId);
            $followingUserIds = $user->following()
                ->where('following_type', User::class)
                ->pluck('following_id');
            $followingVendorIds = $user->following()
                ->where('following_type', User::isVendor()->class)
                ->pluck('following_id');

            // Friends of friends
            $userSuggestions = User::whereHas('followers', function ($q) use ($followingUserIds) {
                $q->whereIn('follower_id', $followingUserIds)
                    ->where('follower_type', User::class);
            })
                ->whereNotIn('id', $followingUserIds)
                ->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('name', UserRoleEnum::admins());
                })
                ->where('id', '!=', $user->id)
                ->withCount('followers')
                ->orderBy('followers_count', 'desc')
                ->limit(10)
                ->get();

            // Popular vendors
            $vendorSuggestions = User::isVendor()->whereNotIn('id', $followingVendorIds)
                ->withCount('followers')
                ->orderBy('followers_count', 'desc')
                ->limit(5)
                ->get();
        }

        return response()->json([
            'user_suggestions'   => UserResource::collection($userSuggestions),
            'vendor_suggestions' => VendorResource::collection($vendorSuggestions),
        ]);
    }

    /**
     * Get follow statistics
     */
    public function stats($type, $id): JsonResponse
    {
        $entityClass = $type === 'user' ? User::class : User::isVendor()->class;
        $entity = $entityClass::findOrFail($id);

        $currentUser = request()->auth;

        return response()->json([
            'followers_count'      => $entity->followersCount(),
            'following_count'      => $entity->followingCount(),
            'is_following'         => $currentUser ? $currentUser->isFollowing($entity) : false,
            'is_followed_by'       => $currentUser ? $entity->isFollowing($currentUser) : false,
            'mutual_follows_count' => $currentUser ? $entity->mutualFollows()->count() : 0
        ]);
    }
}
