import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/CarController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CAR_KINDS } from '@/lib/yard';
import type { CarKind, Track } from '@/types/yard';

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

export function AddCarDialog({
    tracks,
    carKinds,
}: {
    tracks: Track[];
    carKinds: CarKind[];
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm">
                    <Plus />
                    Add car
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Add a car</DialogTitle>
                    <DialogDescription>
                        The car is set on the end of the track you choose.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid grid-cols-2 gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="reporting_mark">
                                    Reporting mark
                                </Label>
                                <Input
                                    id="reporting_mark"
                                    name="reporting_mark"
                                    placeholder="BNSF"
                                    maxLength={4}
                                    required
                                    autoFocus
                                    className="font-mono uppercase"
                                />
                                <InputError message={errors.reporting_mark} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="number">Car number</Label>
                                <Input
                                    id="number"
                                    name="number"
                                    placeholder="524871"
                                    inputMode="numeric"
                                    maxLength={6}
                                    required
                                    className="font-mono"
                                />
                                <InputError message={errors.number} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="kind">Type</Label>
                                <select
                                    id="kind"
                                    name="kind"
                                    className={selectClass}
                                >
                                    {carKinds.map((kind) => (
                                        <option key={kind} value={kind}>
                                            {CAR_KINDS[kind].label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.kind} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="loaded">Load</Label>
                                <select
                                    id="loaded"
                                    name="loaded"
                                    className={selectClass}
                                >
                                    <option value="1">Loaded</option>
                                    <option value="0">Empty</option>
                                </select>
                                <InputError message={errors.loaded} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="destination">Destination</Label>
                                <Input
                                    id="destination"
                                    name="destination"
                                    placeholder="CHI"
                                    maxLength={12}
                                    className="font-mono uppercase"
                                />
                                <InputError message={errors.destination} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="track_id">Track</Label>
                                <select
                                    id="track_id"
                                    name="track_id"
                                    className={selectClass}
                                >
                                    {tracks.map((track) => (
                                        <option
                                            key={track.id}
                                            value={track.id}
                                            disabled={
                                                track.cars.length >=
                                                track.capacity
                                            }
                                        >
                                            {track.name} ({track.cars.length}/
                                            {track.capacity})
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.track_id} />
                            </div>
                            <div className="col-span-2 grid gap-2">
                                <Label htmlFor="one_end_faces">
                                    #1 end faces
                                </Label>
                                <select
                                    id="one_end_faces"
                                    name="one_end_faces"
                                    className={selectClass}
                                >
                                    <option value="switching">
                                        The switching end (right on the sheet)
                                    </option>
                                    <option value="far">
                                        The far end (left on the sheet)
                                    </option>
                                </select>
                                <InputError message={errors.one_end_faces} />
                            </div>
                            <DialogFooter className="col-span-2 gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Add car
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
