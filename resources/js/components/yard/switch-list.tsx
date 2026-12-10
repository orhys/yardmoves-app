import { Undo2 } from 'lucide-react';
import { Fragment } from 'react';
import { LoadBadge } from '@/components/yard/car-chip';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import type { Move, SwitchGroup } from '@/types/yard';

/**
 * The switch list. Each group is one or more moves whose lines the server
 * combined (see App\Support\SwitchList), ticked off together.
 */
export function SwitchList({
    groups,
    moves,
    onToggle,
    onUndo,
    onClearDone,
}: {
    groups: SwitchGroup[];
    moves: Move[];
    onToggle: (group: SwitchGroup, completed: boolean) => void;
    onUndo: (move: Move) => void;
    onClearDone: () => void;
}) {
    const done = groups.filter((group) => group.completed).length;

    // Only the newest move can be undone, and only while it is still open and
    // its car is still where it put it (a later move may have been cleared).
    const latest = moves.at(-1);
    const undoable =
        latest &&
        latest.completed_at === null &&
        latest.car.track_id === latest.to.id
            ? latest
            : null;

    // Lines are numbered straight through the list, the way a crew reads it.
    let line = 0;
    const entries = groups.map((group) => ({
        group,
        lines: group.lines.map((l) => ({ ...l, number: ++line })),
    }));

    return (
        <aside className="overflow-hidden rounded-xl border bg-card lg:sticky lg:top-6">
            <header className="flex items-center justify-between gap-3 border-b px-4 py-3">
                <div>
                    <h2 className="text-sm font-semibold">Switch list</h2>
                    <p className="text-xs text-muted-foreground tabular-nums">
                        {groups.length === 0
                            ? 'No moves yet'
                            : `${done} of ${groups.length} done`}
                    </p>
                </div>
                {done > 0 && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={onClearDone}
                        className="print:hidden"
                    >
                        Clear done
                    </Button>
                )}
            </header>

            {groups.length === 0 ? (
                <p className="px-4 py-8 text-center text-sm text-muted-foreground">
                    Drag a car onto another track and the move is written here.
                </p>
            ) : (
                <ol>
                    {entries.map(({ group, lines }) => {
                        const labels = group.cars
                            .map((car) => car.label)
                            .join(', ');

                        return (
                            <li
                                key={group.moves.join('-')}
                                className="flex items-start gap-3 border-b px-4 py-3 last:border-b-0"
                            >
                                <Checkbox
                                    checked={group.completed}
                                    onCheckedChange={(checked) =>
                                        onToggle(group, checked === true)
                                    }
                                    aria-label={`Mark the move of ${labels} done`}
                                    className="mt-0.5"
                                />
                                <div
                                    className={cn(
                                        'min-w-0 flex-1 space-y-1.5',
                                        group.completed && 'opacity-50',
                                    )}
                                >
                                    <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                        {group.cars.map((car) => (
                                            <span
                                                key={car.label}
                                                className="flex items-center gap-1.5"
                                            >
                                                <span className="font-mono font-semibold whitespace-nowrap">
                                                    {car.label}
                                                </span>
                                                <LoadBadge
                                                    loaded={car.loaded}
                                                />
                                            </span>
                                        ))}
                                    </p>
                                    {lines.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">
                                            No moves needed: these moves cancel
                                            out.
                                        </p>
                                    ) : (
                                        <ol
                                            className={cn(
                                                'space-y-0.5 font-mono text-sm',
                                                group.completed &&
                                                    'line-through',
                                            )}
                                        >
                                            {lines.map((l) => (
                                                <li
                                                    key={l.number}
                                                    className="grid grid-cols-[1.75rem_minmax(6.5rem,auto)_1fr] items-baseline gap-x-2"
                                                >
                                                    <span className="text-right text-xs text-muted-foreground tabular-nums">
                                                        {l.number}.
                                                    </span>
                                                    <span className="font-semibold whitespace-nowrap">
                                                        {l.instruction}
                                                    </span>
                                                    <span className="min-w-0 text-xs text-muted-foreground">
                                                        {/* Break between cars, never inside a label. */}
                                                        {l.cars.map(
                                                            (car, i) => (
                                                                <Fragment
                                                                    key={car}
                                                                >
                                                                    {i > 0 &&
                                                                        ', '}
                                                                    <span className="whitespace-nowrap">
                                                                        {car}
                                                                    </span>
                                                                </Fragment>
                                                            ),
                                                        )}
                                                    </span>
                                                </li>
                                            ))}
                                        </ol>
                                    )}
                                </div>
                                {undoable &&
                                    group.moves.includes(undoable.id) && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => onUndo(undoable)}
                                            title={`Undo the last move (${undoable.car.reporting_mark} ${undoable.car.number})`}
                                            className="-my-1 print:hidden"
                                        >
                                            <Undo2 />
                                            Undo
                                        </Button>
                                    )}
                            </li>
                        );
                    })}
                </ol>
            )}
        </aside>
    );
}
