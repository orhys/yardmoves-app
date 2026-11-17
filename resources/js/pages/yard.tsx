import { Head, router } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { useRef, useState } from 'react';
import { destroy as releaseCar } from '@/actions/App/Http/Controllers/CarController';
import {
    clear,
    destroy as undoMove,
    store as storeMove,
    update as updateMove,
} from '@/actions/App/Http/Controllers/MoveController';
import { Button } from '@/components/ui/button';
import { AddCarDialog } from '@/components/yard/add-car-dialog';
import { SwitchList } from '@/components/yard/switch-list';
import { TrackRow } from '@/components/yard/track-row';
import { useYardSortable } from '@/hooks/use-yard-sortable';
import { CAR_KINDS, placeCar } from '@/lib/yard';
import { cn } from '@/lib/utils';
import type { Car, CarKind, Move, Track } from '@/types/yard';

type Request = {
    url: string;
    method: 'post' | 'patch' | 'delete';
    data?: Record<string, number | boolean>;
};

export default function Yard({
    tracks: savedTracks,
    moves,
    carKinds,
}: {
    tracks: Track[];
    moves: Move[];
    carKinds: CarKind[];
}) {
    // While requests are in flight the sheet shows the layout the user just
    // made; once they have all landed it goes back to what the server saved.
    const [draftTracks, setDraftTracks] = useState<Track[] | null>(null);
    const tracks = draftTracks ?? savedTracks;

    const boardRef = useRef<HTMLDivElement>(null);
    const queue = useRef<Promise<void>>(Promise.resolve());
    const waiting = useRef(0);

    // Requests run one at a time so the server sees moves in the order they
    // were made (Inertia would otherwise cancel an in-flight visit).
    const send = ({ url, method, data }: Request) => {
        waiting.current += 1;

        queue.current = queue.current
            .then(
                () =>
                    new Promise<void>((resolve) => {
                        router.visit(url, {
                            method,
                            data,
                            preserveScroll: true,
                            preserveState: true,
                            onFinish: () => resolve(),
                        });
                    }),
            )
            .then(() => {
                waiting.current -= 1;

                if (waiting.current === 0) {
                    setDraftTracks(null);
                }
            });
    };

    useYardSortable(
        boardRef,
        savedTracks.map((track) => track.id).join(','),
        ({ carId, trackId, index }) => {
            setDraftTracks(placeCar(tracks, carId, trackId, index));
            send({
                url: storeMove.url(),
                method: 'post',
                data: { car_id: carId, track_id: trackId, position: index },
            });
        },
    );

    const release = (car: Car) =>
        send({ url: releaseCar.url(car.id), method: 'delete' });

    const carCount = tracks.reduce((sum, track) => sum + track.cars.length, 0);
    const pending = moves.filter((move) => !move.completed_at).length;
    const today = new Date().toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });

    return (
        <>
            <Head title="Yard sheet" />
            <div className="min-h-screen bg-background text-foreground">
                <div className="mx-auto max-w-[90rem] space-y-6 p-4 sm:p-6">
                    <header className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Yard sheet
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {today} · {carCount} cars in the yard ·{' '}
                                {pending} {pending === 1 ? 'move' : 'moves'} to
                                make
                            </p>
                        </div>
                        <div className="flex gap-2 print:hidden">
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => window.print()}
                            >
                                <Printer />
                                Print
                            </Button>
                            <AddCarDialog tracks={tracks} carKinds={carKinds} />
                        </div>
                    </header>

                    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] print:block print:space-y-6">
                        <main className="space-y-3">
                            <div
                                ref={boardRef}
                                className="overflow-hidden rounded-xl border bg-card"
                            >
                                {tracks.map((track) => (
                                    <TrackRow
                                        key={track.id}
                                        track={track}
                                        onRelease={release}
                                    />
                                ))}
                            </div>
                            <ul className="flex flex-wrap gap-x-4 gap-y-1 px-1 text-xs text-muted-foreground">
                                {carKinds.map((kind) => (
                                    <li
                                        key={kind}
                                        className="flex items-center gap-1.5"
                                    >
                                        <span
                                            className={cn(
                                                'size-2.5 rounded-xs',
                                                CAR_KINDS[kind].color,
                                            )}
                                        />
                                        {CAR_KINDS[kind].label}
                                    </li>
                                ))}
                                <li>L loaded · E empty</li>
                            </ul>
                        </main>

                        <SwitchList
                            moves={moves}
                            onToggle={(move, completed) =>
                                send({
                                    url: updateMove.url(move.id),
                                    method: 'patch',
                                    data: { completed },
                                })
                            }
                            onUndo={(move) =>
                                send({
                                    url: undoMove.url(move.id),
                                    method: 'delete',
                                })
                            }
                            onClearDone={() =>
                                send({ url: clear.url(), method: 'delete' })
                            }
                        />
                    </div>
                </div>
            </div>
        </>
    );
}
