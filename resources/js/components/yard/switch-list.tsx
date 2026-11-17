import { ArrowRight, Undo2 } from 'lucide-react';
import { LoadBadge } from '@/components/yard/car-chip';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { CAR_KINDS } from '@/lib/yard';
import { cn } from '@/lib/utils';
import type { Move } from '@/types/yard';

export function SwitchList({
    moves,
    onToggle,
    onUndo,
    onClearDone,
}: {
    moves: Move[];
    onToggle: (move: Move, completed: boolean) => void;
    onUndo: (move: Move) => void;
    onClearDone: () => void;
}) {
    const done = moves.filter((move) => move.completed_at).length;
    const latest = moves.at(-1);

    return (
        <aside className="overflow-hidden rounded-xl border bg-card lg:sticky lg:top-6">
            <header className="flex items-center justify-between gap-3 border-b px-4 py-3">
                <div>
                    <h2 className="text-sm font-semibold">Switch list</h2>
                    <p className="text-xs text-muted-foreground tabular-nums">
                        {moves.length === 0
                            ? 'No moves yet'
                            : `${done} of ${moves.length} done`}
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

            {moves.length === 0 ? (
                <p className="px-4 py-8 text-center text-sm text-muted-foreground">
                    Drag a car onto another track and the move is written here.
                </p>
            ) : (
                <ol>
                    {moves.map((move, index) => {
                        const completed = move.completed_at !== null;
                        const label = `${move.car.reporting_mark} ${move.car.number}`;

                        return (
                            <li
                                key={move.id}
                                className="flex items-start gap-3 border-b px-4 py-3 last:border-b-0"
                            >
                                <Checkbox
                                    checked={completed}
                                    onCheckedChange={(checked) =>
                                        onToggle(move, checked === true)
                                    }
                                    aria-label={`Mark move ${index + 1} done`}
                                    className="mt-0.5"
                                />
                                <div
                                    className={cn(
                                        'min-w-0 flex-1 space-y-1',
                                        completed && 'opacity-50',
                                    )}
                                >
                                    <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                        <span className="text-muted-foreground tabular-nums">
                                            {index + 1}.
                                        </span>
                                        <span
                                            className={cn(
                                                'font-mono font-semibold',
                                                completed && 'line-through',
                                            )}
                                        >
                                            {label}
                                        </span>
                                        <LoadBadge loaded={move.car.loaded} />
                                        <span className="text-xs text-muted-foreground">
                                            {CAR_KINDS[move.car.kind].label}
                                        </span>
                                    </p>
                                    <p className="flex items-center gap-1.5 text-sm">
                                        <span className="text-muted-foreground">
                                            Pull from
                                        </span>
                                        <span className="font-mono font-medium">
                                            {move.from.name}
                                        </span>
                                        <ArrowRight className="size-3.5 text-muted-foreground" />
                                        <span className="text-muted-foreground">
                                            spot on
                                        </span>
                                        <span className="font-mono font-medium">
                                            {move.to.name}
                                        </span>
                                    </p>
                                </div>
                                {move.id === latest?.id && !completed && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => onUndo(move)}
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
