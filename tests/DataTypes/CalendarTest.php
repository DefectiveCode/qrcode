<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DateTimeZone;
use DateTimeImmutable;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Calendar;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class CalendarTest extends TestCase
{
    public function testItWritesAUtcEventInsideAVcalendar(): void
    {
        $calendar = Calendar::event('Launch; party, v2', new DateTimeImmutable('2026-10-06 14:00', new DateTimeZone('America/New_York')))
            ->end(new DateTimeImmutable('2026-10-06 20:30:15Z'))
            ->location('Room 1')
            ->description("Bring\nsnacks")
            ->url('https://example.com/a,b');

        $this->assertSame(implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Defective Code//QR Code//EN',
            'BEGIN:VEVENT',
            'UID:'.hash('xxh128', "SUMMARY:Launch\\; party\\, v2\nDTSTART:20261006T180000Z\nDTEND:20261006T203015Z\nLOCATION:Room 1\nDESCRIPTION:Bring\\nsnacks\nURL:https://example.com/a,b"),
            'DTSTAMP:20261006T180000Z',
            'SUMMARY:Launch\; party\, v2',
            'DTSTART:20261006T180000Z',
            'DTEND:20261006T203015Z',
            'LOCATION:Room 1',
            'DESCRIPTION:Bring\nsnacks',
            'URL:https://example.com/a,b',
            'END:VEVENT',
            'END:VCALENDAR',
        ])."\r\n", (string) $calendar);
        $this->assertEquals($calendar, Calendar::parse((string) $calendar));
    }

    public function testItRequiresTheEndAfterTheStartAndMatchesBoundaryLines(): void
    {
        $start = new DateTimeImmutable('2026-10-06 18:00Z');
        $event = Calendar::event('END:VEVENT', $start);

        $this->assertEquals($event, Calendar::parse((string) $event));
        $this->assertThrows(fn () => $event->end($start), InvalidPayload::class, 'must end after it starts');
        $this->assertNull(Calendar::parse("BEGIN:VEVENT\nSUMMARY:x\nDTSTART:20261006T180000Z\nDTEND:20261006T170000Z\nEND:VEVENT"));
    }

    public function testItReadsABareVevent(): void
    {
        $this->assertEquals(
            new Calendar('Standup', new DateTimeImmutable('2026-10-06 09:00Z')),
            Calendar::parse("BEGIN:VEVENT\nSUMMARY:Standup\nDTSTART:20261006T090000Z\nEND:VEVENT"),
        );
    }

    public function testItRejectsANonUtcStartOrAMissingEvent(): void
    {
        $this->assertNull(Calendar::parse("BEGIN:VEVENT\r\nSUMMARY:x\r\nDTSTART;TZID=America/New_York:20261006T140000\r\nEND:VEVENT"));
        $this->assertNull(Calendar::parse("BEGIN:VEVENT\r\nSUMMARY:x\r\nDTSTART:20261006T140000\r\nEND:VEVENT"));
        $this->assertNull(Calendar::parse("BEGIN:VEVENT\r\nSUMMARY:x\r\nDTSTART:20261006T140000Z\r\nDTEND:tomorrow\r\nEND:VEVENT"));
        $this->assertNull(Calendar::parse("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nEND:VCALENDAR"));
        $this->assertNull(Calendar::parse("BEGIN:VEVENT\r\nSUMMARY:x\r\nDTSTART:20261399T999999Z\r\nEND:VEVENT"));
        $this->assertThrows(fn () => Calendar::event('x', new DateTimeImmutable('2026-10-06 18:00Z'))->url("https://a\r\nATTENDEE:mailto:x@y"), InvalidPayload::class, 'The url must not contain a line break.');
    }
}
