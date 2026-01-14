<?php

namespace Modules\General\Traits;

use Modules\General\Entities\Follow;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Followable
{
    /**
     * Get all followers of this entity
     */
    public function followers(): MorphMany
    {
        return $this->morphMany(Follow::class, 'following');
    }

    /**
     * Get all entities this entity is following
     */
    public function following(): MorphMany
    {
        return $this->morphMany(Follow::class, 'follower');
    }

    /**
     * Follow another entity
     */
    public function follow($entity): bool
    {
        if ($this->isFollowing($entity)) {
            return false; // Already following
        }

        $this->following()->create([
            'following_id' => $entity->id,
            'following_type' => get_class($entity),
            'followed_at' => now()
        ]);

        return true;
    }

    /**
     * Unfollow an entity
     */
    public function unfollow($entity): bool
    {
        return $this->following()
            ->where('following_id', $entity->id)
            ->where('following_type', get_class($entity))
            ->delete() > 0;
    }

    /**
     * Toggle follow status
     */
    public function toggleFollow($entity): bool
    {
        return $this->isFollowing($entity)
            ? $this->unfollow($entity)
            : $this->follow($entity);
    }

    /**
     * Check if following an entity
     */
    public function isFollowing($entity): bool
    {
        return $this->following()
            ->where('following_id', $entity->id)
            ->where('following_type', get_class($entity))
            ->exists();
    }

    /**
     * Check if being followed by an entity
     */
    public function isFollowedBy($entity): bool
    {
        return $this->followers()
            ->where('follower_id', $entity->id)
            ->where('follower_type', get_class($entity))
            ->exists();
    }

    /**
     * Get followers count
     */
    public function followersCount(): int
    {
        return $this->followers()->count();
    }

    /**
     * Get following count  
     */
    public function followingCount(): int
    {
        return $this->following()->count();
    }

    /**
     * Get mutual follows (entities that follow each other)
     */
    public function mutualFollows()
    {
        $followingIds = $this->following()->pluck('following_id', 'following_type')->groupBy('following_type');

        return $this->followers()->whereIn('follower_id', function ($query) use ($followingIds) {
            foreach ($followingIds as $type => $ids) {
                $query->orWhere(function ($q) use ($type, $ids) {
                    $q->where('follower_type', $type)->whereIn('follower_id', $ids);
                });
            }
        });
    }

    /**
     * Get popular followers (entities with most followers)
     */
    public function popularFollowers($limit = 10)
    {
        return $this->followers()
            ->with('follower')
            ->get()
            ->map->follower
            ->sortByDesc(fn($follower) => $follower->followersCount())
            ->take($limit);
    }
}
