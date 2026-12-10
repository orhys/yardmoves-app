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
import type { Car, Move } from '@/types/yard';

/**
 * Asks before releasing a car that still appears on the switch list, since
 * releasing it removes those lines as well.
 */
export function ReleaseCarDialog({
    car,
    moves,
    onConfirm,
    onCancel,
}: {
    car: Car | null;
    moves: Move[];
    onConfirm: (car: Car) => void;
    onCancel: () => void;
}) {
    const lines = car ? moves.filter((move) => move.car.id === car.id) : [];
    const open = lines.filter((move) => move.completed_at === null).length;
    const label = car ? `${car.reporting_mark} ${car.number}` : '';

    return (
        <Dialog
            open={car !== null}
            onOpenChange={(isOpen) => !isOpen && onCancel()}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Release {label} from the yard?</DialogTitle>
                    <DialogDescription>
                        {label} is on the switch list
                        {lines.length === 1
                            ? ' once'
                            : ` ${lines.length} times`}
                        {open > 0 &&
                            `, with ${open} ${open === 1 ? 'move' : 'moves'} still to make`}
                        . Releasing it removes{' '}
                        {lines.length === 1 ? 'that line' : 'those lines'} too.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline">Keep car</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        onClick={() => car && onConfirm(car)}
                    >
                        Release car
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
