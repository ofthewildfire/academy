<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Node;

class LoremSeeder
{
    const SAMPLE_SLIDES = '/plugins/niainteractive/academy/assets/demo/sample-slides.html';
    const SAMPLE_SHEET = '/plugins/niainteractive/academy/assets/demo/sample-sheet.html';
    const SAMPLE_VIDEO = 'https://www.youtube.com/embed/aqz-KE-bpKQ';

    protected static $categories = [
        ['Lorem Ipsum', '100'],
        ['Dolor Sit Amet', '200'],
        ['Consectetur Elit', '300'],
    ];

    protected static $titles = [
        'Lorem ipsum dolor sit amet',
        'Consectetur adipiscing elit',
        'Sed do eiusmod tempor',
        'Incididunt ut labore',
        'Et dolore magna aliqua',
        'Ut enim ad minim veniam',
        'Quis nostrud exercitation',
        'Ullamco laboris nisi',
        'Ut aliquip ex ea commodo',
        'Duis aute irure dolor',
        'In reprehenderit in voluptate',
        'Velit esse cillum dolore',
    ];

    protected static $sentences = [
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit.',
        'Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
        'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
        'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
        'Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.',
    ];

    public static function run(array $options = [])
    {
        static::remove();

        $count = max(1, (int) ($options['courses'] ?? 12));

        $categories = [];

        foreach (static::$categories as $index => $category) {
            $categories[] = Category::create([
                'name' => $category[0],
                'code' => $category[1],
                'sort_order' => 800 + $index,
            ]);
        }

        $slugs = [];

        for ($i = 0; $i < $count; $i++) {
            $course = static::course($categories[$i % count($categories)], static::title($i), $i, $options);
            $slugs[] = $course->slug;
        }

        return $slugs;
    }

    public static function remove()
    {
        $names = array_map(fn ($category) => $category[0], static::$categories);

        $categoryIds = Category::whereIn('name', $names)->pluck('id');
        $courseIds = Course::whereIn('category_id', $categoryIds)->pluck('id');
        $nodeIds = Node::whereIn('course_id', $courseIds)->pluck('id');

        LessonView::whereIn('node_id', $nodeIds)->delete();
        Enrollment::whereIn('course_id', $courseIds)->delete();
        Node::whereIn('id', $nodeIds)->whereNotNull('parent_id')->delete();
        Node::whereIn('id', $nodeIds)->delete();
        Course::whereIn('id', $courseIds)->delete();
        Category::whereIn('id', $categoryIds)->delete();
    }

    protected static function course($category, $title, $order, array $options)
    {
        $course = Course::create([
            'category_id' => $category->id,
            'title' => $title,
            'brief' => static::sentence($order),
            'description' => '<p>' . static::paragraph($order, 3) . '</p><p>' . static::paragraph($order + 1, 2) . '</p>',
            'visibility' => Visibility::PUBLIC,
            'sort_order' => $order,
        ]);

        $first = static::section($course, 'Lorem ipsum dolor', 1);
        static::lesson($first, 'Lorem ipsum', 1, static::textHtml($order));
        static::lesson(
            $first,
            'Dolor sit amet',
            2,
            '<p>' . static::sentence($order) . '</p>'
            . static::embed($options['video'] ?? static::SAMPLE_VIDEO, 'Video', 56.25)
        );

        $second = static::section($course, 'Consectetur adipiscing', 2);
        static::lesson(
            $second,
            'Sed do eiusmod',
            1,
            '<p>' . static::sentence($order + 1) . '</p>'
            . static::embed($options['slides'] ?? static::SAMPLE_SLIDES, 'Slides', 56.25)
        );
        static::lesson(
            $second,
            'Tempor incididunt',
            2,
            '<p>' . static::sentence($order + 2) . '</p>'
            . static::embed($options['sheets'] ?? static::SAMPLE_SHEET, 'Sheet', 75)
        );
        static::lesson($second, 'Ut labore et dolore', 3, static::textHtml($order + 2));

        return $course;
    }

    protected static function title($index)
    {
        $titles = static::$titles;
        $title = $titles[$index % count($titles)];

        return $index >= count($titles) ? $title . ' ' . (intdiv($index, count($titles)) + 1) : $title;
    }

    protected static function section($course, $title, $order)
    {
        return Node::create([
            'course_id' => $course->id,
            'type' => NodeType::SECTION,
            'title' => $title,
            'sort_order' => $order,
        ]);
    }

    protected static function lesson($section, $title, $order, $html)
    {
        return Node::create([
            'parent_id' => $section->id,
            'type' => NodeType::LESSON,
            'title' => $title,
            'content' => $html,
            'sort_order' => $order,
        ]);
    }

    protected static function embed($url, $title, $ratio)
    {
        return '<div style="position:relative;width:100%;padding-top:' . $ratio . '%">'
            . '<iframe src="' . e($url) . '" title="' . e($title) . '" loading="lazy" allowfullscreen '
            . 'style="position:absolute;top:0;left:0;width:100%;height:100%;border:0"></iframe></div>';
    }

    protected static function sentence($seed)
    {
        return static::$sentences[$seed % count(static::$sentences)];
    }

    protected static function paragraph($seed, $sentences)
    {
        $parts = [];

        for ($i = 0; $i < $sentences; $i++) {
            $parts[] = static::sentence($seed + $i);
        }

        return implode(' ', $parts);
    }

    protected static function textHtml($seed)
    {
        return '<h2>Lorem ipsum dolor sit amet</h2>'
            . '<p>' . static::paragraph($seed, 3) . '</p>'
            . '<ul><li>' . static::sentence($seed) . '</li><li>' . static::sentence($seed + 1) . '</li></ul>'
            . '<ol><li>' . static::sentence($seed + 2) . '</li><li>' . static::sentence($seed + 3) . '</li></ol>'
            . '<blockquote>' . static::sentence($seed + 4) . '</blockquote>'
            . '<h3>Consectetur adipiscing</h3>'
            . '<table border="1" cellpadding="6" cellspacing="0">'
            . '<tr><th>Lorem</th><th>Ipsum</th><th>Dolor</th></tr>'
            . '<tr><td>Sit</td><td>Amet</td><td>Elit</td></tr>'
            . '<tr><td>Sed</td><td>Eiusmod</td><td>Tempor</td></tr>'
            . '</table>'
            . '<pre><code>' . e("lorem ipsum dolor sit amet\n    consectetur adipiscing elit") . '</code></pre>'
            . '<p><img src="/plugins/niainteractive/academy/assets/demo/paa-placeholder.png" alt="Lorem ipsum" width="320"></p>';
    }
}
