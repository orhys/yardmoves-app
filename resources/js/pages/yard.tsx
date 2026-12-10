import { Head, router, usePage } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { useRef, useState } from 'react';
import { destroy as releaseCar } from '@/actions/App/Http/Controllers/CarController';
import {
    clear,
    destroy as undoMove,
    store as storeMove,
    update as updateMove,
} from '@/actions/App/Http/Controllers/MoveController';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { AddCarDialog } from '@/components/yard/add-car-dialog';
import { EditCarDialog } from '@/components/yard/edit-car-dialog';
import { ReleaseCarDialog } from '@/components/yard/release-car-dialog';
import { SwitchList } from '@/components/yard/switch-list';
import { TrackRow } from '@/components/yard/track-row';
import { useInitials } from '@/hooks/use-initials';
import { useYardSortable } from '@/hooks/use-yard-sortable';
import { CAB_COLOR, placeCar, whyCantMove } from '@/lib/yard';
import { cn } from '@/lib/utils';
import type { Car, CarKind, Move, SwitchGroup, Track } from '@/types/yard';

type Request = {
    url: string;
    method: 'post' | 'patch' | 'delete';
    data?: Record<string, number | boolean | number[]>;
};

export default function Yard({
    tracks: savedTracks,
    moves,
    switchList,
    carKinds,
}: {
    tracks: Track[];
    moves: Move[];
    switchList: SwitchGroup[];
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
        ({ carId, trackId }) => {
            setDraftTracks(placeCar(tracks, carId, trackId));
            send({
                url: storeMove.url(),
                method: 'post',
                data: { car_id: carId, track_id: trackId },
            });
        },
        (carId) => whyCantMove(tracks, carId),
    );

    const { auth } = usePage().props;
    const getInitials = useInitials();

    // A car on the switch list needs a confirmation before it's released,
    // because its lines go with it.
    const [releasing, setReleasing] = useState<Car | null>(null);

    const release = (car: Car) =>
        send({ url: releaseCar.url(car.id), method: 'delete' });

    const [editing, setEditing] = useState<Car | null>(null);

    const askToRelease = (car: Car) => {
        if (moves.some((move) => move.car.id === car.id)) {
            setReleasing(car);
        } else {
            release(car);
        }
    };

    const carCount = tracks.reduce((sum, track) => sum + track.cars.length, 0);
    const pending = switchList.filter((group) => !group.completed).length;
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
                            {auth.user && (
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="size-8 rounded-full"
                                            aria-label="Account menu"
                                        >
                                            <Avatar className="size-8 overflow-hidden rounded-full">
                                                <AvatarImage
                                                    src={auth.user.avatar}
                                                    alt={auth.user.name}
                                                />
                                                <AvatarFallback className="rounded-full bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                                    {getInitials(
                                                        auth.user.name,
                                                    )}
                                                </AvatarFallback>
                                            </Avatar>
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        className="w-56"
                                        align="end"
                                    >
                                        <UserMenuContent user={auth.user} />
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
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
                                        onRelease={askToRelease}
                                        onEdit={setEditing}
                                    />
                                ))}
                            </div>
                            <ul className="flex flex-wrap gap-x-4 gap-y-1 px-1 text-xs text-muted-foreground">
                                <li className="flex items-center gap-1.5">
                                    <span
                                        className={cn(
                                            'size-2.5 rounded-xs',
                                            CAB_COLOR,
                                        )}
                                    />
                                    Cab: the #1 end of an A-car
                                </li>
                                <li>
                                    C-cars have no cab and only move with an
                                    A-car
                                </li>
                                <li>
                                    1 · 2 at a car's ends: its #1 and #2 ends
                                </li>
                                <li>L loaded · E empty</li>
                                <li>
                                    Tracks are worked from the right-hand end
                                </li>
                            </ul>
                        </main>

                        <SwitchList
                            groups={switchList}
                            moves={moves}
                            onToggle={(group, completed) =>
                                send({
                                    url: updateMove.url(),
                                    method: 'patch',
                                    data: { ids: group.moves, completed },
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

            <EditCarDialog
                car={editing}
                carKinds={carKinds}
                onClose={() => setEditing(null)}
            />

            <ReleaseCarDialog
                car={releasing}
                moves={moves}
                onConfirm={(car) => {
                    setReleasing(null);
                    release(car);
                }}
                onCancel={() => setReleasing(null)}
            />
        </>
    );
}
