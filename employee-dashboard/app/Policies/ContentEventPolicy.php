<?php

namespace App\Policies;

use App\Models\ContentEvent;
use App\Models\User2;
use App\Support\ContentCalendarAccess;

class ContentEventPolicy
{
    public function viewAny(User2 $user): bool
    {
        return ContentCalendarAccess::allows($user);
    }

    public function view(User2 $user, ContentEvent $event): bool
    {
        return ContentCalendarAccess::canViewEvent($user, $event);
    }

    public function create(User2 $user): bool
    {
        return ContentCalendarAccess::canManage($user);
    }

    public function update(User2 $user, ContentEvent $event): bool
    {
        return ContentCalendarAccess::canManage($user)
            && ContentCalendarAccess::canViewEvent($user, $event);
    }

    public function delete(User2 $user, ContentEvent $event): bool
    {
        return $this->update($user, $event);
    }
}
