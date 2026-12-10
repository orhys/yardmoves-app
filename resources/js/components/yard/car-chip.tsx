import { Pencil, X } from 'lucide-react';
import { CAB_COLOR, CAR_KINDS } from '@/lib/yard';
import { cn } from '@/lib/utils';
import type { Car } from '@/types/yard';

export function LoadBadge({ loaded }: { loaded: boolean }) {
    return (
        <span
            title={loaded ? 'Loaded' : 'Empty'}
            className={cn(
                'inline-flex size-4 items-center justify-center rounded-sm text-[10px] leading-none font-bold',
                loaded
                    ? 'bg-foreground text-background'
                    : 'border border-muted-foreground/50 text-muted-foreground',
            )}
        >
            {loaded ? 'L' : 'E'}
        </span>
    );
}

/**
 * The end number shown at one end of a car on the yard sheet. An A-car's
 * #1 end is its cab.
 */
function EndCap({
    end,
    side,
    cab,
}: {
    end: 1 | 2;
    side: 'left' | 'right';
    cab: boolean;
}) {
    return (
        <span
            aria-hidden
            title={cab ? '#1 end (cab)' : `#${end} end`}
            className={cn(
                'absolute inset-y-0 flex w-3.5 items-center justify-center text-[9px] leading-none font-bold',
                side === 'left' ? 'left-0 border-r' : 'right-0 border-l',
                cab
                    ? CAB_COLOR
                    : cn(
                          'bg-muted',
                          // Make the #1 end the easy one to spot.
                          end === 1
                              ? 'text-foreground'
                              : 'text-muted-foreground',
                      ),
            )}
        >
            {end}
        </span>
    );
}

export function CarChip({
    car,
    onRelease,
    onEdit,
}: {
    car: Car;
    onRelease: (car: Car) => void;
    onEdit: (car: Car) => void;
}) {
    const label = `${car.reporting_mark} ${car.number}`;
    const cab = car.kind === 'A';
    // Every track's switching end is drawn on the right.
    const rightEnd = car.one_end_faces === 'switching' ? 1 : 2;
    const leftEnd = rightEnd === 1 ? 2 : 1;

    return (
        <div
            data-car
            data-car-id={car.id}
            className="group/car relative flex h-14 w-36 shrink-0 cursor-grab flex-col justify-center gap-1 overflow-hidden rounded-md border bg-card px-5 shadow-xs select-none"
        >
            <EndCap end={leftEnd} side="left" cab={cab && leftEnd === 1} />
            <EndCap end={rightEnd} side="right" cab={cab && rightEnd === 1} />
            <span className="font-mono text-xs font-semibold whitespace-nowrap">
                {label}
            </span>
            <span className="sr-only">
                {cab
                    ? `, A-car, cab toward the ${car.one_end_faces} end`
                    : `, C-car, #1 end toward the ${car.one_end_faces} end`}
            </span>
            <span className="flex items-center gap-1.5 text-[11px] leading-none text-muted-foreground">
                <LoadBadge loaded={car.loaded} />
                <span className={cn(cab && 'font-semibold text-foreground')}>
                    {CAR_KINDS[car.kind].code}
                </span>
                {car.destination && (
                    <span className="ml-auto font-mono font-medium text-foreground">
                        {car.destination}
                    </span>
                )}
            </span>
            <span className="absolute top-0.5 right-4 flex gap-0.5 opacity-0 group-hover/car:opacity-100 focus-within:opacity-100 print:hidden">
                <button
                    type="button"
                    data-no-drag
                    onClick={() => onEdit(car)}
                    aria-label={`Edit ${label}`}
                    title="Edit car"
                    className="flex size-5 cursor-pointer items-center justify-center rounded-sm bg-card text-muted-foreground hover:bg-accent hover:text-foreground"
                >
                    <Pencil className="size-3" />
                </button>
                <button
                    type="button"
                    data-no-drag
                    onClick={() => onRelease(car)}
                    aria-label={`Release ${label} from the yard`}
                    title="Release from yard"
                    className="flex size-5 cursor-pointer items-center justify-center rounded-sm bg-card text-muted-foreground hover:bg-destructive hover:text-white"
                >
                    <X className="size-3" />
                </button>
            </span>
        </div>
    );
}
