import { Form } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/CarController';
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
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CAR_KINDS } from '@/lib/yard';
import type { Car, CarKind } from '@/types/yard';

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Correct a car's details. Nothing here moves the car, so the switch list is
 * left alone.
 */
export function EditCarDialog({
    car,
    carKinds,
    onClose,
}: {
    car: Car | null;
    carKinds: CarKind[];
    onClose: () => void;
}) {
    return (
        <Dialog
            open={car !== null}
            onOpenChange={(isOpen) => !isOpen && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                {car && (
                    <>
                        <DialogHeader>
                            <DialogTitle className="font-mono">
                                {car.reporting_mark} {car.number}
                            </DialogTitle>
                            <DialogDescription>
                                Correct the car's details. This doesn't move it
                                or change the switch list.
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            key={car.id}
                            {...update.form(car.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={onClose}
                            className="grid grid-cols-2 gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="edit-kind">Type</Label>
                                        <select
                                            id="edit-kind"
                                            name="kind"
                                            defaultValue={car.kind}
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
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="edit-one_end_faces">
                                            #1 end faces
                                        </Label>
                                        <select
                                            id="edit-one_end_faces"
                                            name="one_end_faces"
                                            defaultValue={car.one_end_faces}
                                            className={selectClass}
                                        >
                                            <option value="switching">
                                                The switching end (right on the
                                                sheet)
                                            </option>
                                            <option value="far">
                                                The far end (left on the sheet)
                                            </option>
                                        </select>
                                        <InputError
                                            message={errors.one_end_faces}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="edit-loaded">
                                            Load
                                        </Label>
                                        <select
                                            id="edit-loaded"
                                            name="loaded"
                                            defaultValue={
                                                car.loaded ? '1' : '0'
                                            }
                                            className={selectClass}
                                        >
                                            <option value="1">Loaded</option>
                                            <option value="0">Empty</option>
                                        </select>
                                        <InputError message={errors.loaded} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="edit-destination">
                                            Destination
                                        </Label>
                                        <Input
                                            id="edit-destination"
                                            name="destination"
                                            defaultValue={car.destination ?? ''}
                                            maxLength={12}
                                            className="font-mono uppercase"
                                        />
                                        <InputError
                                            message={errors.destination}
                                        />
                                    </div>
                                    <DialogFooter className="col-span-2 gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                            >
                                                Cancel
                                            </Button>
                                        </DialogClose>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Save
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
