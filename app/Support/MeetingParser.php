<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns meeting notes into tasks. Each line is one item:
 *
 *   تعديل صفحة الدفع @فيصل الخميس #لوحة_الإدارة
 *
 * - "@handle" assigns a user (the first one is responsible).
 * - A date word (اليوم، بكرة، الخميس، 15/12) sets the due date.
 * - "#section" picks the section (underscores stand for spaces).
 * - A line without any "@" is kept as a note in the minutes, not a task.
 */
class MeetingParser
{
    /**
     * @var array<string, int> Arabic weekday name => Carbon day of week
     */
    private const WEEKDAYS = [
        'الأحد' => 0, 'الاحد' => 0,
        'الإثنين' => 1, 'الاثنين' => 1,
        'الثلاثاء' => 2, 'الثلاثا' => 2,
        'الأربعاء' => 3, 'الاربعاء' => 3,
        'الخميس' => 4,
        'الجمعة' => 5, 'الجمعه' => 5,
        'السبت' => 6,
    ];

    /**
     * @param  Collection<int, array{id: int, name: string, handle: string}>  $users
     * @param  Collection<int, array{id: int, name: string}>  $sections
     */
    public function __construct(
        private Collection $users,
        private Collection $sections,
        private ?CarbonImmutable $today = null,
    ) {
        $this->today ??= CarbonImmutable::today();
    }

    /**
     * @return array{tasks: array<int, array{line: int, title: string, assignee_ids: array<int, int>, unknown_mentions: array<int, string>, due_date: ?string, section_id: ?int, unknown_section: ?string}>, notes: array<int, string>}
     */
    public function parse(string $text): array
    {
        $tasks = [];
        $notes = [];

        foreach (preg_split('/\R/u', $text) as $index => $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (! str_contains($line, '@')) {
                $notes[] = $line;

                continue;
            }

            $tasks[] = ['line' => $index + 1, ...$this->parseLine($line)];
        }

        return ['tasks' => $tasks, 'notes' => $notes];
    }

    /**
     * @return array{title: string, assignee_ids: array<int, int>, unknown_mentions: array<int, string>, due_date: ?string, section_id: ?int, unknown_section: ?string}
     */
    private function parseLine(string $line): array
    {
        $assigneeIds = [];
        $unknownMentions = [];
        $sectionId = null;
        $unknownSection = null;
        $dueDate = null;

        $line = preg_replace_callback('/@([\p{L}\p{N}_.-]+)/u', function (array $match) use (&$assigneeIds, &$unknownMentions): string {
            $user = $this->findUser($match[1]);

            if ($user !== null) {
                $assigneeIds[] = $user['id'];
            } else {
                $unknownMentions[] = $match[1];
            }

            return '';
        }, $line);

        $line = preg_replace_callback('/#([\p{L}\p{N}_-]+)/u', function (array $match) use (&$sectionId, &$unknownSection): string {
            $section = $this->findSection($match[1]);
            $sectionId = $section['id'] ?? null;
            $unknownSection = $section === null ? str_replace('_', ' ', $match[1]) : null;

            return '';
        }, $line);

        $words = preg_split('/\s+/u', trim($line), -1, PREG_SPLIT_NO_EMPTY);
        $titleWords = [];
        $skipNextWord = false;

        foreach ($words as $position => $word) {
            if ($skipNextWord) {
                $skipNextWord = false;

                continue;
            }

            $nextWord = $words[$position + 1] ?? null;
            $date = $dueDate === null ? $this->parseDate($word, $nextWord) : null;

            if ($date !== null) {
                $dueDate = $date;
                $skipNextWord = $word === 'بعد';

                continue;
            }

            $titleWords[] = $word;
        }

        return [
            'title' => $this->trimPunctuation(implode(' ', $titleWords)),
            'assignee_ids' => array_values(array_unique($assigneeIds)),
            'unknown_mentions' => $unknownMentions,
            'due_date' => $dueDate,
            'section_id' => $sectionId,
            'unknown_section' => $unknownSection,
        ];
    }

    private function parseDate(string $word, ?string $nextWord): ?string
    {
        $word = $this->trimPunctuation($word);

        if (in_array($word, ['اليوم'], true)) {
            return $this->today->toDateString();
        }

        if (in_array($word, ['بكرة', 'بكره', 'غدا', 'غداً', 'غدًا'], true)) {
            return $this->today->addDay()->toDateString();
        }

        if ($word === 'بعد' && in_array($nextWord, ['بكرة', 'بكره'], true)) {
            return $this->today->addDays(2)->toDateString();
        }

        if (isset(self::WEEKDAYS[$word])) {
            $daysAhead = (self::WEEKDAYS[$word] - $this->today->dayOfWeek + 7) % 7;

            return $this->today->addDays($daysAhead === 0 ? 7 : $daysAhead)->toDateString();
        }

        $word = $this->toWesternDigits($word);

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $word, $m)) {
            return $this->safeDate((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?$/', $word, $m)) {
            $year = isset($m[3]) ? (int) (strlen($m[3]) === 2 ? '20'.$m[3] : $m[3]) : $this->today->year;
            $date = $this->safeDate($year, (int) $m[2], (int) $m[1]);

            if ($date !== null && ! isset($m[3]) && $date < $this->today->toDateString()) {
                $date = $this->safeDate($year + 1, (int) $m[2], (int) $m[1]);
            }

            return $date;
        }

        return null;
    }

    /**
     * Trim spaces and separators. Multibyte-safe, unlike trim() with Arabic characters.
     */
    private function trimPunctuation(string $value): string
    {
        return (string) preg_replace('/^[\s\-–:،,.]+|[\s\-–:،,.]+$/u', '', $value);
    }

    private function safeDate(int $year, int $month, int $day): ?string
    {
        return checkdate($month, $day, $year)
            ? CarbonImmutable::create($year, $month, $day)->toDateString()
            : null;
    }

    private function toWesternDigits(string $value): string
    {
        return strtr($value, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }

    /**
     * @return array{id: int, name: string, handle: string}|null
     */
    private function findUser(string $handle): ?array
    {
        $needle = $this->normalize(str_replace('_', ' ', $handle));

        return $this->users->first(fn (array $user): bool => $this->normalize(str_replace('_', ' ', $user['handle'])) === $needle)
            ?? $this->users->first(fn (array $user): bool => Str::startsWith($this->normalize($user['name'] ?? ''), $needle));
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function findSection(string $name): ?array
    {
        $needle = $this->normalize(str_replace('_', ' ', $name));

        return $this->sections->first(fn (array $section): bool => $this->normalize($section['name']) === $needle);
    }

    /**
     * Loosen Arabic spelling differences (أ/إ/آ → ا, ة → ه, ى → ي) for matching.
     */
    private function normalize(string $value): string
    {
        return mb_strtolower(strtr(trim($value), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']));
    }
}
