<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Http\Controllers;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Services\CalendarIcsBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

final class CalendarFeedController extends Controller
{
    public function __invoke(
        Request $request,
        string $token,
        CalendarIcsBuilder $builder,
        HouseholdContext $context,
    ): Response {
        $household = Household::query()
            ->where('calendar_feed_token', $token)
            ->first();

        if ($household === null) {
            abort(404);
        }

        $timezoneName = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($timezoneName);
        $from = $now->subMonth()->startOfDay();
        $to = $now->addMonths(6)->endOfDay();

        /** @var list<string>|null $sources */
        $sources = $request->has('sources')
            ? array_values(array_filter(array_map(static fn (mixed $v): string => (string) $v, (array) $request->query('sources'))))
            : null;
        $hideAmounts = $request->boolean('hide_amounts', true);

        $ics = $context->runInContext(
            $household,
            fn (): string => $builder->build($household, $from, $to, $sources, $hideAmounts),
        );

        $slug = Str::slug($household->name) ?: 'calendar';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "inline; filename=\"familyhub-{$slug}.ics\"",
            'Cache-Control' => 'private, max-age=300',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
