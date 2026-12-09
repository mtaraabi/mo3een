<?php

namespace Tests\Unit;

use App\Support\MeetingParser;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MeetingParserTest extends TestCase
{
    private function parser(): MeetingParser
    {
        return new MeetingParser(
            users: collect([
                ['id' => 1, 'name' => 'فيصل شعبان', 'handle' => 'فيصل'],
                ['id' => 2, 'name' => 'محمد عبدالجليل', 'handle' => 'محمد_ع'],
            ]),
            sections: collect([
                ['id' => 10, 'name' => 'لوحة الإدارة'],
            ]),
            today: CarbonImmutable::parse('2026-12-09'),
        );
    }

    public function test_it_reads_assignees_date_and_section_and_keeps_the_rest_as_title(): void
    {
        $result = $this->parser()->parse('#لوحة_الاداره مراجعة الصلاحيات @فيصل @محمد_ع بكرة');

        $this->assertSame([[
            'line' => 1,
            'title' => 'مراجعة الصلاحيات',
            'assignee_ids' => [1, 2],
            'unknown_mentions' => [],
            'due_date' => '2026-12-10',
            'section_id' => 10,
            'unknown_section' => null,
        ]], $result['tasks']);
    }

    public function test_lines_without_a_mention_become_notes(): void
    {
        $result = $this->parser()->parse("ملاحظة عامة\n\nمهمة @فيصل");

        $this->assertSame(['ملاحظة عامة'], $result['notes']);
        $this->assertCount(1, $result['tasks']);
        $this->assertSame(3, $result['tasks'][0]['line']);
    }

    public function test_unknown_mentions_and_sections_are_reported(): void
    {
        $task = $this->parser()->parse('مهمة @سامي #قسم_غير_موجود')['tasks'][0];

        $this->assertSame([], $task['assignee_ids']);
        $this->assertSame(['سامي'], $task['unknown_mentions']);
        $this->assertSame('قسم غير موجود', $task['unknown_section']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dates(): array
    {
        return [
            'today' => ['اليوم', '2026-12-09'],
            'day after tomorrow' => ['بعد بكرة', '2026-12-11'],
            'next thursday' => ['الخميس', '2026-12-10'],
            'same weekday means next week' => ['الأربعاء', '2026-12-16'],
            'day and month' => ['15/12', '2026-12-15'],
            'past day and month rolls to next year' => ['3/1', '2027-01-03'],
            'arabic digits' => ['٢٠/١٢', '2026-12-20'],
            'iso date' => ['2027-02-01', '2027-02-01'],
        ];
    }

    #[DataProvider('dates')]
    public function test_it_understands_dates(string $words, string $expected): void
    {
        $task = $this->parser()->parse("تسليم التقرير @فيصل {$words}")['tasks'][0];

        $this->assertSame($expected, $task['due_date']);
        $this->assertSame('تسليم التقرير', $task['title']);
    }

    public function test_punctuation_after_a_mention_still_matches(): void
    {
        $task = $this->parser()->parse('راجع التصميم يا @فيصل.')['tasks'][0];

        $this->assertSame([1], $task['assignee_ids']);
        $this->assertSame([], $task['unknown_mentions']);
    }

    public function test_a_first_name_shared_by_two_people_is_not_guessed(): void
    {
        $parser = new MeetingParser(
            users: collect([
                ['id' => 1, 'name' => 'محمد العرابي', 'handle' => 'محمد_ع'],
                ['id' => 2, 'name' => 'محمد عبدالجليل', 'handle' => 'محمد_ج'],
                ['id' => 3, 'name' => 'سارة خالد', 'handle' => 'sara'],
            ]),
            sections: collect(),
            today: CarbonImmutable::parse('2026-12-09'),
        );

        $this->assertSame(['محمد'], $parser->parse('مهمة @محمد')['tasks'][0]['unknown_mentions']);
        $this->assertSame([3], $parser->parse('مهمة @سارة')['tasks'][0]['assignee_ids']);
    }

    public function test_an_invalid_date_stays_in_the_title(): void
    {
        $task = $this->parser()->parse('تحديث 31/02 @فيصل')['tasks'][0];

        $this->assertNull($task['due_date']);
        $this->assertSame('تحديث 31/02', $task['title']);
    }
}
