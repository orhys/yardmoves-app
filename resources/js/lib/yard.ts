import type { CarKind, Track } from '@/types/yard';

export const CAR_KINDS: Record<CarKind, { label: string; code: string }> = {
    A: { label: 'A-car (cab at #1 end)', code: 'A-CAR' },
    C: { label: 'C-car (no cab)', code: 'C-CAR' },
};

/** The colour of an A-car's cab, on the sheet and in the legend. */
export const CAB_COLOR = 'bg-sky-600 text-white';

/**
 * Why a car can't be moved off its track, or null if it can. A cut only
 * moves with an A-car in it: a car at the switching end must be an A-car
 * itself, and a buried car's blockers go back on their own, so they need an
 * A-car among them. Mirrors whyCantMove() in MoveController.
 */
export function whyCantMove(tracks: Track[], carId: number): string | null {
    const track = tracks.find((t) => t.cars.some((c) => c.id === carId));

    if (!track) {
        return null;
    }

    const index = track.cars.findIndex((c) => c.id === carId);
    const car = track.cars[index];
    const inFront = track.cars.slice(index + 1);
    const label = `${car.reporting_mark} ${car.number}`;

    if (inFront.length === 0) {
        return car.kind === 'A'
            ? null
            : `${label} is a C-car with no A-car coupled to it. Put an A-car on the end of ${track.name} first.`;
    }

    return inFront.some((c) => c.kind === 'A')
        ? null
        : `There's no A-car among the cars in front of ${label} to put them back on ${track.name}. Put an A-car on the end of ${track.name} first.`;
}

/**
 * Return a copy of the yard with one car lifted out and set on the switching
 * end (the end of the list) of the target track. Mirrors what the server
 * does, so the sheet can update before the request comes back.
 */
export function placeCar(
    tracks: Track[],
    carId: number,
    trackId: number,
): Track[] {
    const car = tracks
        .flatMap((track) => track.cars)
        .find((c) => c.id === carId);

    if (!car || car.track_id === trackId) {
        return tracks;
    }

    return tracks.map((track) => {
        const cars = track.cars.filter((c) => c.id !== carId);

        if (track.id === trackId) {
            cars.push({ ...car, track_id: trackId });
        }

        return { ...track, cars };
    });
}
