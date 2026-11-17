import { X } from 'lucide-react';
import { CAR_KINDS } from '@/lib/yard';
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

export function CarChip({
    car,
    onRelease,
}: {
    car: Car;
    onRelease: (car: Car) => void;
}) {
    const kind = CAR_KINDS[car.kind];

    return (
        <div
            data-car
            data-car-id={car.id}
            className="group/car relative flex h-14 w-32 shrink-0 cursor-grab flex-col justify-center gap-1 overflow-hidden rounded-md border bg-card pr-2 pl-3.5 shadow-xs select-none"
        >
            <span
                className={cn('absolute inset-y-0 left-0 w-1.5', kind.color)}
            />
            <span className="font-mono text-xs font-semibold whitespace-nowrap">
                {car.reporting_mark} {car.number}
            </span>
            <span className="flex items-center gap-1.5 text-[11px] leading-none text-muted-foreground">
                <LoadBadge loaded={car.loaded} />
                <span>{kind.code}</span>
                {car.destination && (
                    <span className="ml-auto font-mono font-medium text-foreground">
                        {car.destination}
                    </span>
                )}
            </span>
            <button
                type="button"
                data-no-drag
                onClick={() => onRelease(car)}
                aria-label={`Release ${car.reporting_mark} ${car.number} from the yard`}
                title="Release from yard"
                className="absolute top-0.5 right-0.5 flex size-5 cursor-pointer items-center justify-center rounded-sm bg-card text-muted-foreground opacity-0 group-hover/car:opacity-100 hover:bg-destructive hover:text-white focus-visible:opacity-100 print:hidden"
            >
                <X className="size-3" />
            </button>
        </div>
    );
}
