<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Services;

use App\Core\Calendar\CalendarAggregator;
use App\Core\Calendar\CalendarItem;
use App\Core\Models\Household;
use Carbon\CarbonImmutable;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event as ICalEvent;
use Spatie\IcalendarGenerator\Properties\TextProperty;

final readonly class CalendarIcsBuilder
{
    public function __construct(
        private CalendarAggregator $aggregator,
    ) {
    }

    /**
     * @param list<string>|null $sources
     */
    public function build(
        Household $household,
        CarbonImmutable $from,
        CarbonImmutable $to,
        ?array $sources = null,
        bool $hideAmounts = true,
        ?string $memberId = null,
    ): string {
        $timezoneName = $household->timezone ?: 'Asia/Jakarta';

        $items = collect($this->aggregator->between($household, $from, $to, $sources));

        if ($memberId !== null && $memberId !== '') {
            $items = $items->filter(fn (CalendarItem $i) => $i->memberId === null || $i->memberId === $memberId);
        }

        // Limit to 5000 items (BR-ORG-040)
        $items = $items->take(5000);

        $calendar = Calendar::create("Family Hub - {$household->name}")
            ->productIdentifier('-//Family Hub//Calendar//ID')
            ->refreshInterval(60);

        $calendar->appendProperty(TextProperty::create('CALSCALE', 'GREGORIAN'));
        $calendar->appendProperty(TextProperty::create('METHOD', 'PUBLISH'));
        $calendar->appendProperty(TextProperty::create('X-WR-TIMEZONE', $timezoneName));

        foreach ($items as $item) {
            $title = $item->title;
            if ($hideAmounts) {
                $title = (string) preg_replace('/\s*\(?Rp\s*[\d\.,]+\)?/i', '', $title);
            }

            $event = ICalEvent::create($title)
                ->uniqueIdentifier($item->uid);

            if ($item->allDay) {
                $startDate = $item->start->setTimezone($timezoneName)->startOfDay();
                $endDateExclusive = ($item->end !== null && $item->end->setTimezone($timezoneName)->toDateString() > $startDate->toDateString())
                    ? $item->end->setTimezone($timezoneName)->startOfDay()->addDay()
                    : $startDate->addDay();

                $event->fullDay()
                    ->withoutTimezone()
                    ->startsAt($startDate->toDateTime(), false)
                    ->endsAt($endDateExclusive->toDateTime(), false);
            } else {
                $startLocal = $item->start->setTimezone($timezoneName);
                $endLocal = $item->end !== null ? $item->end->setTimezone($timezoneName) : $startLocal->addHour();
                if ($endLocal->lessThanOrEqualTo($startLocal)) {
                    $endLocal = $startLocal->addHour();
                }

                $event->startsAt($startLocal->toDateTime(), true)
                    ->endsAt($endLocal->toDateTime(), true);
            }

            if ($item->description) {
                $description = $item->description;
                if ($hideAmounts) {
                    $description = (string) preg_replace('/\s*\(?Rp\s*[\d\.,]+\)?/i', '', $description);
                }
                if ($description !== '') {
                    $event->description($description);
                }
            }

            $calendar->event($event);
        }

        return $calendar->get();
    }
}
