export type CarKind =
    | 'box'
    | 'tank'
    | 'hopper'
    | 'gondola'
    | 'flat'
    | 'autorack'
    | 'reefer';

export type Car = {
    id: number;
    track_id: number;
    position: number;
    reporting_mark: string;
    number: string;
    kind: CarKind;
    loaded: boolean;
    destination: string | null;
};

export type Track = {
    id: number;
    name: string;
    kind: string;
    capacity: number;
    cars: Car[];
};

export type Move = {
    id: number;
    completed_at: string | null;
    car: Car;
    from: Pick<Track, 'id' | 'name'>;
    to: Pick<Track, 'id' | 'name'>;
};
