<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Http\Controllers;

use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Services\CalendarIcsBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

final class CalendarExportController extends Controller
{
    public function __invoke(Request $request, CalendarIcsBuilder $builder, HouseholdContext $context): Response
    {
        $household = $context->current();
        $timezoneName = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($timezoneName);

        $fromStr = $request->query('from', $now->toDateString());
        $toStr = $request->query('to', $now->addMonths(3)->toDateString());

        $from = CarbonImmutable::parse((string) $fromStr, $timezoneName)->startOfDay();
        $to = CarbonImmutable::parse((string) $toStr, $timezoneName)->endOfDay();

        // Guard against inverted ranges (to < from) and enforce max 400 days limit per BR-ORG-040
        if ($to->lessThan($from)) {
            $to = $from->endOfDay();
        } elseif ($from->diffInDays($to) > 400) {
            $to = $from->addDays(400)->endOfDay();
        }

        /** @var list<string>|null $sources */
        $sources = $request->has('sources')
            ? array_values(array_filter(array_map(static fn (mixed $v): string => (string) $v, (array) $request->query('sources'))))
            : null;
        $hideAmounts = $request->boolean('hide_amounts', true);
        $memberParam = $request->query('member');
        $memberId = is_string($memberParam) && $memberParam !== '' ? $memberParam : null;

        $ics = $builder->build($household, $from, $to, $sources, $hideAmounts, $memberId);

        $slug = Str::slug($household->name);
        $filename = "familyhub-{$slug}-{$from->toDateString()}-{$to->toDateString()}.ics";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
