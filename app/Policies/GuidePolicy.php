<?php

namespace App\Policies;

use App\Models\Guide;
use App\Models\User;

class GuidePolicy
{
    // Check if user can view guide list in administrative dashboard
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isEditor();
    }

    // Check if user can view guide (drafts are only visible to author or admin)
    public function view(?User $user, Guide $guide): bool
    {
        if ($guide->status === 'published') {
            return true;
        }

        // Drafts can only be viewed by the author or an administrator
        if (! $user) {
            return false;
        }

        return $user->isAdmin() || $user->id === $guide->author_id;
    }

    // Check if user has permission to create guides
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isEditor();
    }

    // Check if user can edit guide (admin can edit any, editor only their own)
    public function update(User $user, Guide $guide): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isEditor() && $user->id === $guide->author_id;
    }

    // Check if user can delete guide (admin can delete any, editor only their own)
    public function delete(User $user, Guide $guide): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isEditor() && $user->id === $guide->author_id;
    }
}
