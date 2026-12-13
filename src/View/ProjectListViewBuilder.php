<?php

declare(strict_types=1);

namespace AiToolset\AiDashboard\View;

use AiToolset\AiLib\Schemas\ProjectRef;

final readonly class ProjectListViewBuilder
{
    /** @param array<ProjectRef> $projects */
    public function build(array $projects, bool $showDone, bool $inFlight = false): ProjectListViewModel
    {
        // In flight wins over show done, as on the ticket list: the same statuses count.
        if ($inFlight) {
            $projects = array_values(array_filter(
                $projects,
                fn(ProjectRef $p) => in_array($p->status, TicketListViewBuilder::IN_FLIGHT_STATUSES, true),
            ));
        } elseif (!$showDone) {
            $projects = array_values(array_filter($projects, fn(ProjectRef $p) => $p->status !== 'done'));
        }

        usort($projects, fn(ProjectRef $a, ProjectRef $b) => strcmp($a->name, $b->name));

        return new ProjectListViewModel(
            projects: array_map(
                fn(ProjectRef $ref) => new ProjectRowViewModel($ref->id, $ref->name, $ref->status),
                $projects,
            ),
            showDone: $showDone,
            inFlight: $inFlight,
        );
    }
}
