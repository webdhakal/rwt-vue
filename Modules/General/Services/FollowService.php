<?php

namespace Modules\General\Services;

use Modules\General\Entities\Follow;
use Modules\Admin\Entities\User;
use Modules\Admin\Entities\Vendor;
use Illuminate\Database\Eloquent\Collection;

class FollowService
{
    /**
     * Get trending entities based on recent follows
     */
    public function getTrending($type = 'user', $days = 7, $limit = 10): Collection
    {
        $entityClass = $type === 'user' ? User::class : User::isVendor()->class;

        return $entityClass::whereHas('followers', function ($q) use ($days) {
            $q->recent($days);
        })
            ->withCount(['followers' => fn($q) => $q->recent($days)])
            ->orderBy('followers_count', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get follow activity feed for a user
     */
    public function getActivityFeed($user, $limit = 20): Collection
    {
        $followingIds = $user->following()->pluck('following_id', 'following_type')->groupBy('following_type');

        return Follow::whereIn('follower_id', function ($query) use ($followingIds) {
            foreach ($followingIds as $type => $ids) {
                $query->orWhere(function ($q) use ($type, $ids) {
                    $q->where('follower_type', $type)->whereIn('follower_id', $ids);
                });
            }
        })
            ->with(['follower', 'following'])
            ->latest('followed_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Bulk follow/unfollow operations
     */
    public function bulkFollow($follower, array $entities): array
    {
        $results = [];

        foreach ($entities as $entityData) {
            $entityClass = $entityData['type'] === 'user' ? User::class : User::isVendor()->class;
            $entity = $entityClass::find($entityData['id']);

            if ($entity) {
                $results[] = [
                    'id' => $entity->id,
                    'type' => $entityData['type'],
                    'success' => $follower->follow($entity)
                ];
            }
        }

        return $results;
    }
}
