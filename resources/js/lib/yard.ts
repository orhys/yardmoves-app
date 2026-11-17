import type { CarKind, Track } from '@/types/yard';

export const CAR_KINDS: Record<
    CarKind,
    { label: string; code: string; color: string }
> = {
    box: { label: 'Boxcar', code: 'BOX', color: 'bg-amber-600' },
    tank: { label: 'Tank car', code: 'TANK', color: 'bg-sky-600' },
    hopper: { label: 'Hopper', code: 'HOP', color: 'bg-stone-500' },
    gondola: { label: 'Gondola', code: 'GON', color: 'bg-emerald-600' },
    flat: { label: 'Flatcar', code: 'FLAT', color: 'bg-violet-600' },
    autorack: { label: 'Autorack', code: 'AUTO', color: 'bg-rose-600' },
    reefer: { label: 'Reefer', code: 'REEF', color: 'bg-cyan-500' },
};

/**
 * Return a copy of the yard with one car lifted out and set down at `index`
 * on the target track. Mirrors what the server does, so the sheet can update
 * before the request comes back.
 */
export function placeCar(
    tracks: Track[],
    carId: number,
    trackId: number,
    index: number,
): Track[] {
    const car = tracks
        .flatMap((track) => track.cars)
        .find((c) => c.id === carId);

    if (!car) {
        return tracks;
    }

    return tracks.map((track) => {
        const cars = track.cars.filter((c) => c.id !== carId);

        if (track.id === trackId) {
            cars.splice(index, 0, { ...car, track_id: trackId });
        }

        return { ...track, cars };
    });
}
