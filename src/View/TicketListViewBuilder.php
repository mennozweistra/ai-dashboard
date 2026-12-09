<?php

declare(strict_types=1);

namespace AiToolset\AiDashboard\View;

use AiToolset\AiLib\Schemas\ProjectOut;
use AiToolset\AiLib\Schemas\TicketRef;

final readonly class TicketListViewBuilder
{
    /** Statuses of a ticket that is being worked on, as opposed to pending or done. */
    private const array IN_FLIGHT_STATUSES = ['active', 'blocked', 'failed', 'review', 'skipped'];

    /**
     * @param array<TicketRef> $tickets
     * @param list<string> $templates Available `bin/tm` template names (ticket
     *     160 task 1431), passed through unchanged onto the view model.
     *     Defaults to an empty list so existing callers/tests that do not
     *     care about templates are unaffected.
     * @param string|null $createTicketTitle Just-submitted `title` value to
     *     preserve in the create-ticket popup after a failed save; falls back
     *     to an empty string when null (ticket 160 task 1433).
     * @param string|null $createTicketDescription Just-submitted `description`
     *     value; same fallback rule as `$createTicketTitle`.
     * @param string|null $createTicketTemplate Just-submitted selected
     *     template name; same fallback rule as `$createTicketTitle`.
     * @param bool $inFlight Requirement 74: when true, narrows the list to
     *     tickets actually being worked on, independently of `$showDone`.
     */
    public function build(
        ProjectOut $project,
        array $tickets,
        bool $showDone,
        array $templates = [],
        bool $createTicketOpen = false,
        ?string $createTicketError = null,
        ?string $createTicketTitle = null,
        ?string $createTicketDescription = null,
        ?string $createTicketTemplate = null,
        bool $inFlight = false,
    ): TicketListViewModel {
        if (!$showDone) {
            $tickets = array_values(array_filter($tickets, fn(TicketRef $t) => $t->status !== 'done'));
        }

        if ($inFlight) {
            // Pending is dropped: it has not been started. Skipped is kept:
            // a ticket being worked on can end up skipped through its last
            // task, so dropping it would take live work off the page. Done
            // is dropped by this rule too, on its own, regardless of
            // $showDone above.
            $tickets = array_values(array_filter(
                $tickets,
                fn(TicketRef $t) => in_array($t->status, self::IN_FLIGHT_STATUSES, true),
            ));
        }

        // Within one priority, tickets being worked on come before pending and done ones.
        $isInFlight = fn(TicketRef $t): int => (int) in_array($t->status, self::IN_FLIGHT_STATUSES, true);
        usort(
            $tickets,
            fn(TicketRef $a, TicketRef $b) =>
                [$b->priority ?? 0, $isInFlight($b), $b->createdAt, $b->id]
                <=> [$a->priority ?? 0, $isInFlight($a), $a->createdAt, $a->id],
        );

        return new TicketListViewModel(
            projectId: $project->id,
            projectName: $project->name,
            tickets: array_map(fn(TicketRef $t) => new TicketRowViewModel(
                id: $t->id,
                projectId: $t->projectId,
                name: $t->name,
                status: $t->status,
                href: '/?project=' . $t->projectId . '&ticket=' . $t->id,
                priority: $t->priority,
                statusComment: $t->statusComment,
            ), $tickets),
            showDone: $showDone,
            templates: $templates,
            createTicketOpen: $createTicketOpen,
            createTicketError: $createTicketError,
            createTicketTitle: $createTicketTitle ?? '',
            createTicketDescription: $createTicketDescription ?? '',
            createTicketTemplate: $createTicketTemplate ?? '',
            inFlight: $inFlight,
        );
    }
}
