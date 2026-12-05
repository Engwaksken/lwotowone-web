<?php

namespace App\Services;

/**
 * Turns a page body written in plain text into display blocks, so admins keep editing plain text in Website pages:
 * - paragraphs are separated by a blank line;
 * - a line written in CAPITALS starts a new section with that heading;
 * - a line of steps joined by arrows (LEARN → PRACTICE → CREATE) becomes a pathway; the lines under it are its caption;
 * - a paragraph of four or more short sentences becomes a list of principles.
 */
class PageBlocks
{
    private const ARROW = '/\s*(?:→|->|=>|»)\s*/u';

    /**
     * @return array{intro:?string,sections:array<int,array{heading:?string,blocks:array<int,array<string,mixed>>}>}
     */
    public static function parse(string $body): array
    {
        $chunks = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', trim($body)) ?: []), 'strlen'));
        $intro = null;
        $sections = [['heading' => null, 'blocks' => []]];

        foreach ($chunks as $index => $chunk) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $chunk) ?: []), 'strlen'));
            if ($lines === []) {
                continue;
            }
            // The first plain paragraph is the page's opening statement.
            if ($index === 0 && count($lines) === 1 && !self::isHeading($lines[0]) && !self::isPathway($lines[0])) {
                $intro = $lines[0];
                continue;
            }
            if (self::isHeading($lines[0])) {
                $sections[] = ['heading' => self::headingText($lines[0]), 'blocks' => []];
                array_shift($lines);
                if ($lines === []) {
                    continue;
                }
            }
            $current = count($sections) - 1;
            if (self::isPathway($lines[0])) {
                $steps = array_values(array_filter(array_map('trim', preg_split(self::ARROW, $lines[0]) ?: []), 'strlen'));
                $sections[$current]['blocks'][] = ['type' => 'pathway', 'steps' => array_map(fn ($step) => self::headingText($step), $steps), 'caption' => trim(implode(' ', array_slice($lines, 1)))];
                continue;
            }
            $text = implode("\n", $lines);
            $sentences = self::sentences($text);
            $sections[$current]['blocks'][] = $sentences !== null
                ? ['type' => 'principles', 'items' => $sentences]
                : ['type' => 'paragraph', 'text' => $text];
        }

        return ['intro' => $intro, 'sections' => array_values(array_filter($sections, fn ($section) => $section['heading'] !== null || $section['blocks'] !== []))];
    }

    /** An icon for a pathway step or principle, chosen from its first word. */
    public static function icon(string $text): string
    {
        $word = strtolower((string) preg_replace('/[^a-z]/i', '', strtok(strtolower($text), ' ') ?: ''));
        return match (true) {
            str_starts_with($word, 'learn') => 'fa-book-open',
            str_starts_with($word, 'practi') => 'fa-tools',
            str_starts_with($word, 'creat'), str_starts_with($word, 'build') => 'fa-lightbulb',
            str_starts_with($word, 'earn') => 'fa-coins',
            str_starts_with($word, 'develop') => 'fa-seedling',
            str_starts_with($word, 'think') => 'fa-brain',
            str_starts_with($word, 'solve') => 'fa-puzzle-piece',
            str_starts_with($word, 'start') => 'fa-flag',
            str_starts_with($word, 'grow') => 'fa-chart-line',
            str_starts_with($word, 'connect'), str_starts_with($word, 'mentor') => 'fa-hands-helping',
            default => 'fa-check',
        };
    }

    /** A line of at least three letters, written in capitals (digits, spaces and punctuation allowed). */
    private static function isHeading(string $line): bool
    {
        return mb_strlen($line) <= 80 && preg_match('/\p{Lu}.*\p{Lu}.*\p{Lu}/u', $line) === 1 && mb_strtoupper($line) === $line && !self::isPathway($line);
    }

    private static function isPathway(string $line): bool
    {
        $steps = array_filter(array_map('trim', preg_split(self::ARROW, $line) ?: []), 'strlen');
        return count($steps) >= 2 && count($steps) <= 8 && mb_strlen($line) <= 120;
    }

    /** "OUR YOUTH PHILOSOPHY" → "Our youth philosophy"; text that is not all capitals is kept as written. */
    private static function headingText(string $text): string
    {
        $text = trim($text);
        return mb_strtoupper($text) === $text ? mb_strtoupper(mb_substr($text, 0, 1)).mb_strtolower(mb_substr($text, 1)) : $text;
    }

    /** Four or more short sentences (at most 10 words each) on their own, else null. */
    private static function sentences(string $text): ?array
    {
        if (str_contains($text, "\n")) {
            return null;
        }
        $sentences = array_values(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+/u', $text) ?: []), 'strlen'));
        if (count($sentences) < 4) {
            return null;
        }
        foreach ($sentences as $sentence) {
            if (str_word_count($sentence) > 10) {
                return null;
            }
        }
        return array_map(fn ($sentence) => rtrim($sentence, '.'), $sentences);
    }
}
