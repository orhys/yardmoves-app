/** An A-car has a cab at its #1 end; a C-car has no cab and only moves with an A-car. */
export type CarKind = 'A' | 'C';

export type Car = {
    id: number;
    track_id: number;
    position: number;
    reporting_mark: string;
    number: string;
    kind: CarKind;
    loaded: boolean;
    destination: string | null;
    /** Which end of the track the car's #1 end points to. The switching end is on the right. */
    one_end_faces: CarEnd;
};

export type CarEnd = 'switching' | 'far';

export type Track = {
    id: number;
    name: string;
    kind: string;
    capacity: number;
    cars: Car[];
};

/**
 * One entry on the switch list: the moves whose lines were combined, and the
 * lines the crew works through for them. Built by App\Support\SwitchList.
 */
export type SwitchGroup = {
    moves: number[];
    cars: { label: string; loaded: boolean }[];
    completed: boolean;
    lines: {
        instruction: string;
        /** Cars being set, nearest the switching end first. Empty for pulls. */
        cars: string[];
    }[];
};

export type Move = {
    id: number;
    completed_at: string | null;
    /** Cars in front of the moved car when it was pulled, nearest the switching end first. */
    blockers: string[] | null;
    car: Car;
    from: Pick<Track, 'id' | 'name'>;
    to: Pick<Track, 'id' | 'name'>;
};
