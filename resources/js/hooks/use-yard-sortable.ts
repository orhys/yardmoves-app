import { Sortable } from '@shopify/draggable';
import type {
    DragOverContainerEvent,
    SortableEventNames,
} from '@shopify/draggable';
import { useEffect, useEffectEvent } from 'react';
import type { RefObject } from 'react';
import { toast } from 'sonner';

type Drop = { carId: number; trackId: number };

/**
 * Makes every `[data-car]` inside the board draggable between `[data-track]`
 * lanes using Shopify Draggable's Sortable.
 *
 * Draggable moves real DOM nodes, which React also owns. So when a drag ends
 * we put the node back exactly where React last rendered it and report the
 * drop instead; the caller updates state and React does the actual move.
 */
export function useYardSortable(
    boardRef: RefObject<HTMLElement | null>,
    layoutKey: string,
    onDrop: (drop: Drop) => void,
    // Returns why a car can't be picked up, or null if it can.
    whyCantPickUp: (carId: number) => string | null,
): void {
    const reportDrop = useEffectEvent(onDrop);
    const checkPickUp = useEffectEvent(whyCantPickUp);

    useEffect(() => {
        const board = boardRef.current;

        if (!board) {
            return;
        }

        // The bundled types leave out `drag:stopped`, which fires once
        // Draggable has finished its own DOM clean-up.
        const sortable = new Sortable<SortableEventNames | 'drag:stopped'>(
            board.querySelectorAll<HTMLElement>('[data-track]'),
            {
                draggable: '[data-car]',
                mirror: { constrainDimensions: true },
            },
        );

        let home: {
            node: HTMLElement;
            parent: Node;
            nextSibling: Node | null;
        } | null = null;
        let drop: Drop | null = null;
        let refusedBy: HTMLElement | null = null;

        sortable.on('drag:start', (event) => {
            const pressed = event.sensorEvent.target;

            if (
                pressed instanceof Element &&
                pressed.closest('[data-no-drag]')
            ) {
                event.cancel();

                return;
            }

            const node = event.originalSource;
            const reason = checkPickUp(Number(node.dataset.carId));

            if (reason) {
                event.cancel();
                toast.error(reason);

                return;
            }

            if (node.parentNode) {
                home = {
                    node,
                    parent: node.parentNode,
                    nextSibling: node.nextSibling,
                };
            }
        });

        // Refuse to enter a track that is already at capacity.
        sortable.on('sortable:sort', (event) => {
            const dragEvent = event.dragEvent as DragOverContainerEvent;
            const lane = dragEvent.overContainer;

            refusedBy = null;

            if (!lane || lane === dragEvent.source.parentNode) {
                return;
            }

            const standing = [...lane.querySelectorAll('[data-car]')].filter(
                (node) => node !== home?.node,
            ).length;

            if (standing >= Number(lane.dataset.capacity)) {
                refusedBy = lane;
                event.cancel();
            }
        });

        sortable.on('drag:out:container', () => {
            refusedBy = null;
        });

        sortable.on('sortable:stop', (event) => {
            // Let go over a full track: the car goes back where it started
            // rather than staying on whichever track it last passed over.
            if (refusedBy) {
                toast.error(`${refusedBy.dataset.trackName} is full.`);
                drop = null;

                return;
            }

            // Only a drop on another track counts. The car always goes on the
            // switching end there, wherever it was let go; re-ordering within
            // a track isn't a single move, so the car just goes back.
            drop =
                event.newContainer !== event.oldContainer
                    ? {
                          carId: Number(
                              event.dragEvent.originalSource.dataset.carId,
                          ),
                          trackId: Number(event.newContainer.dataset.trackId),
                      }
                    : null;
        });

        sortable.on('drag:stopped', () => {
            if (home) {
                home.parent.insertBefore(home.node, home.nextSibling);
            }

            if (drop) {
                reportDrop(drop);
            }

            home = null;
            drop = null;
            refusedBy = null;
        });

        return () => {
            sortable.destroy();
        };
    }, [boardRef, layoutKey]);
}
