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

    /**
     * In Publikasi Buku only the division head and Markom may manage events;
     * other employees can view and comment. Other divisions keep full access.
     */
    public function update(User2 $user, ContentEvent $event): bool
    {
        return ContentCalendarAccess::canManage($user)
            && ContentCalendarAccess::canViewEvent($user, $event);
    }

    /**
     * Only the creator of the event (who still has manage access) may delete it.
     */
    public function delete(User2 $user, ContentEvent $event): bool
    {
        if (! $this->update($user, $event)) {
            return false;
        }

        return $event->created_by !== null
            && (string) $event->created_by === (string) $user->id_user;
    }
}
