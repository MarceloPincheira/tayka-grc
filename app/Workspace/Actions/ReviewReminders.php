<?php

namespace App\Workspace\Actions;

use App\Models\User;
use App\Risk\Actions\Committee;
use App\Workspace\Queries\ReviewScheduleQuery;

final class ReviewReminders
{
    public function __construct(private ReviewScheduleQuery $schedule) {}

    public function run(): void
    {
        $actor = User::role('oficial')->where('active', true)->get()->first(fn (User $user) => $user->enabled());
        if (! $actor) {
            return;
        }
        foreach ($this->schedule->pending($actor) as $item) {
            Committee::informOfficers($item['key'], $item['message'], $item['url']);
        }
    }
}
