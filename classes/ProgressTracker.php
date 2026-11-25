<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Node;

class ProgressTracker
{
    public function markViewed($userId, Node $lesson)
    {
        if ($userId === null) {
            return;
        }

        $seen = LessonView::where('user_id', $userId)->where('node_id', $lesson->id)->exists();

        if (!$seen) {
            LessonView::create(['user_id' => $userId, 'node_id' => $lesson->id]);
        }
    }

    public function summary($userId, array $tree)
    {
        return ['total' => 0, 'viewed' => 0, 'viewedIds' => []];
    }
}
