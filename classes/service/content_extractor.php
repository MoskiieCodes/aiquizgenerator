<?php

namespace local_ai_quiz_generator\service;

defined('MOODLE_INTERNAL') || die();

/**
 * Extracts text content from a Moodle course to use as AI context.
 *
 * Pulls section summaries, pages, book chapters, labels, and lesson pages
 * and returns them as a structured plain-text document.
 */
class content_extractor {

    /** @var int Maximum character length for extracted content (~3000 tokens). */
    private const MAX_CONTENT_LENGTH = 12000;

    /**
     * Extract readable text content from a course.
     *
     * @param int $courseid The course ID.
     * @return string Extracted content as plain text, truncated if necessary.
     */
    public static function extract_course_content(int $courseid): string {

        global $DB;

        $modinfo = get_fast_modinfo($courseid);
        $content = [];

        // 1. Section summaries.
        foreach ($modinfo->get_section_info_all() as $section) {

            if (!empty($section->summary)) {

                $sectionname = !empty($section->name)
                    ? $section->name
                    : 'Section ' . $section->section;

                $content[] = "## {$sectionname}\n" .
                    self::clean_html($section->summary);
            }
        }

        // 2. Module content by type.
        foreach ($modinfo->get_cms() as $cm) {

            // Skip hidden or being-deleted modules.
            if (!$cm->uservisible) {
                continue;
            }

            if (property_exists($cm, 'deletioninprogress') && $cm->deletioninprogress) {
                continue;
            }

            switch ($cm->modname) {

                case 'page':
                    $page = $DB->get_record('page', ['id' => $cm->instance]);
                    if ($page && !empty($page->content)) {
                        $content[] = "### Page: {$page->name}\n" .
                            self::clean_html($page->content);
                    }
                    break;

                case 'book':
                    $book = $DB->get_record('book', ['id' => $cm->instance]);
                    $chapters = $DB->get_records(
                        'book_chapters',
                        ['bookid' => $cm->instance, 'hidden' => 0],
                        'pagenum ASC'
                    );

                    if ($chapters) {
                        $bookname = $book ? $book->name : 'Book';
                        foreach ($chapters as $chapter) {
                            if (!empty($chapter->content)) {
                                $content[] = "### {$bookname} - {$chapter->title}\n" .
                                    self::clean_html($chapter->content);
                            }
                        }
                    }
                    break;

                case 'label':
                    $label = $DB->get_record('label', ['id' => $cm->instance]);
                    if ($label && !empty($label->intro)) {
                        $text = self::clean_html($label->intro);
                        // Only include labels with meaningful content (>20 chars).
                        if (strlen($text) > 20) {
                            $content[] = $text;
                        }
                    }
                    break;

                case 'lesson':
                    $pages = $DB->get_records(
                        'lesson_pages',
                        ['lessonid' => $cm->instance],
                        'ordering ASC'
                    );

                    if ($pages) {
                        foreach ($pages as $page) {
                            if (!empty($page->contents)) {
                                $content[] = "### Lesson: {$page->title}\n" .
                                    self::clean_html($page->contents);
                            }
                        }
                    }
                    break;

                case 'glossary':
                    $entries = $DB->get_records(
                        'glossary_entries',
                        ['glossaryid' => $cm->instance, 'approved' => 1],
                        'concept ASC'
                    );

                    if ($entries) {
                        foreach ($entries as $entry) {
                            if (!empty($entry->definition)) {
                                $content[] = "### Glossary: {$entry->concept}\n" .
                                    self::clean_html($entry->definition);
                            }
                        }
                    }
                    break;

                case 'wiki':
                    $subwikis = $DB->get_records(
                        'wiki_subwikis',
                        ['wikiid' => $cm->instance]
                    );

                    foreach ($subwikis as $subwiki) {
                        $pages = $DB->get_records(
                            'wiki_pages',
                            ['subwikiid' => $subwiki->id]
                        );
                        foreach ($pages as $page) {
                            if (!empty($page->cachedcontent)) {
                                $content[] = "### Wiki: {$page->title}\n" .
                                    self::clean_html($page->cachedcontent);
                            }
                        }
                    }
                    break;
            }

            // Stop early if we already have enough content.
            $currentlength = strlen(implode("\n\n", $content));
            if ($currentlength > self::MAX_CONTENT_LENGTH) {
                break;
            }
        }

        $text = implode("\n\n", $content);

        // Truncate if over the limit.
        if (strlen($text) > self::MAX_CONTENT_LENGTH) {
            $text = substr($text, 0, self::MAX_CONTENT_LENGTH) .
                "\n\n[Content truncated due to length...]";
        }

        return $text;
    }

    /**
     * Strip HTML tags and normalize whitespace.
     *
     * @param string $html Raw HTML content.
     * @return string Clean plain text.
     */
    private static function clean_html(string $html): string {

        // Replace common block elements with newlines.
        $text = preg_replace('/<\/(p|div|li|h[1-6]|br|tr)>/i', "\n", $html);

        // Strip remaining tags.
        $text = strip_tags($text);

        // Decode HTML entities.
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

        // Normalize whitespace.
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }
}
