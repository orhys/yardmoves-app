import { CarChip } from '@/components/yard/car-chip';
import { cn } from '@/lib/utils';
import type { Car, Track } from '@/types/yard';

export function TrackRow({
    track,
    onRelease,
    onEdit,
}: {
    track: Track;
    onRelease: (car: Car) => void;
    onEdit: (car: Car) => void;
}) {
    const full = track.cars.length >= track.capacity;

    return (
        <section className="grid grid-cols-[6.5rem_1fr] border-b last:border-b-0 sm:grid-cols-[8rem_1fr]">
            <header className="flex flex-col justify-center gap-0.5 border-r bg-muted/40 px-3 py-2">
                <h2 className="font-mono text-sm font-bold">{track.name}</h2>
                <p className="text-xs text-muted-foreground">{track.kind}</p>
                <p
                    className={cn(
                        'text-xs tabular-nums',
                        full
                            ? 'font-semibold text-destructive'
                            : 'text-muted-foreground',
                    )}
                >
                    {track.cars.length}/{track.capacity} cars
                    {full && ' · full'}
                </p>
            </header>
            <div className="relative">
                <div
                    data-track
                    data-track-id={track.id}
                    data-track-name={track.name}
                    data-capacity={track.capacity}
                    className="yard-lane flex h-full min-h-[4.5rem] flex-wrap content-start gap-2 p-2"
                >
                    {track.cars.map((car) => (
                        <CarChip
                            key={car.id}
                            car={car}
                            onRelease={onRelease}
                            onEdit={onEdit}
                        />
                    ))}
                </div>
                <p className="yard-lane-empty pointer-events-none absolute inset-0 flex items-center px-4 text-xs text-muted-foreground">
                    Track clear
                </p>
            </div>
        </section>
    );
}
