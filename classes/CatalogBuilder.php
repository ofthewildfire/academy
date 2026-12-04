<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;

class CatalogBuilder
{
    protected $resolver;

    public function __construct(?AccessResolver $resolver = null)
    {
        $this->resolver = $resolver ?: new AccessResolver;
    }

//    public function forViewer($userId, bool $isAdmin, ?string $categorySlug = null)
//    {
//        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name');
//
//        if ($categorySlug) {
//            $categories->where('slug', $categorySlug);
//        }
//
//        $groups = [];
//
//        foreach ($categories->get() as $category) {
//            $courses = Course::where('category_id', $category->id)
//                ->where('is_active', true)
//                ->whereIn('visibility', [Visibility::PUBLIC, Visibility::LISTED])
//                ->orderBy('sort_order')
//                ->orderBy('title')
//                ->get();
//
//            if ($courses->isEmpty()) {
//                continue;
//            }
//
//            $items = [];
//
//            foreach ($courses as $course) {
//                $items[] = [
//                    'course' => $course,
//                    'level' => $this->resolver->courseLevel($course, $userId, $isAdmin),
//                ];
//            }
//
//            $groups[] = ['category' => $category, 'courses' => $items];
//        }
//
//        return $groups;
//    }


    public function forViewer($userId, bool $isAdmin, ?string $categorySlug = null)
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name');

        if ($categorySlug) {
            $categories->where('slug', $categorySlug);
        }

        $groups = [];

        foreach ($categories->get() as $category) {
            $courses = Course::where('category_id', $category->id)
                ->where('is_active', true)
                ->whereIn('visibility', [Visibility::PUBLIC, Visibility::LISTED, Visibility::SIGNEDIN])
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get();

            $items = [];

            foreach ($courses as $course) {
                $level = $this->resolver->courseLevel($course, $userId, $isAdmin);

                if ($level === AccessLevel::HIDDEN) {
                    continue;
                }

                $items[] = ['course' => $course, 'level' => $level];
            }

            if (!$items) {
                continue;
            }

            $groups[] = ['category' => $category, 'courses' => $items];
        }

        return $groups;
    }
}
