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
        $lessonIds = $this->readableLessonIds($tree);

        $viewedIds = ($userId !== null && $lessonIds)
            ? LessonView::where('user_id', $userId)->whereIn('node_id', $lessonIds)->pluck('node_id')->all()
            : [];

        return [
            'total' => count($lessonIds),
            'viewed' => count($viewedIds),
            'viewedIds' => $viewedIds,
        ];
    }

    protected function readableLessonIds(array $tree)
    {
        $ids = [];

        foreach ($tree as $entry) {
            $lessons = $entry['type'] === 'section' ? $entry['lessons'] : [$entry];

            foreach ($lessons as $lesson) {
                if ($lesson['level'] === AccessLevel::READ || $lesson['level'] === AccessLevel::EDIT) {
                    $ids[] = $lesson['node']->id;
                }
            }
        }

        return $ids;
    }
}
