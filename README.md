# YardMoves

A digital **yard sheet** for a rail yard. It shows every track and the cars standing on it. You plan moves by dragging cars from one track to another, and YardMoves writes the **switch list**, the step-by-step instructions a crew works from, as you go.

## Features

### Yard sheet

- Every track is shown as a row with its name, kind (arrival, classification, departure, repair and so on) and capacity
- Each car shows its reporting mark and number, loaded or empty, destination, whether it's an A-car or a C-car, and which way its #1 end faces
- Drag a car onto another track to move it ([Shopify Draggable](https://github.com/Shopify/draggable)); it's set on the switching end of the new track
- Add a car to the end of any track, edit a car's details, or release a car from the yard
- Track capacity is enforced, and row locks stop two people taking the last free spot at once

### Movement rules

- Every track is worked from its **switching end**
- There's no separate engine: a cut of cars only moves with an **A-car** (a car with a cab at its #1 end) in it, because the engineer drives from that cab. **C-cars** have no cab
- A car at the switching end must be an A-car to move on its own
- A buried car is pulled out with the cars in front of it. Those cars are then put back, so they need an A-car among them
- Moves that break these rules are refused with a message that says why. The same rules run in the browser (`resources/js/lib/yard.ts`) and on the server (`MoveController`)

### Switch list

- Each move becomes crew instructions: pull the car and any cars in front of it, set the car on its new track, and put the others back
- Back-to-back lines on the same track are combined, which never changes where a car ends up (see the examples below)
- Moves whose lines were combined form a group that is ticked off together
- Finished moves never combine with open ones, and nothing combines across a car being added to or released from the yard
- Undo the latest move to put its car back exactly where it was
- Clear finished moves from the list

Examples of combined lines:

| Moves made             | Combined line                           |
| ---------------------- | --------------------------------------- |
| `P1 off 7`, `P2 off 7` | `P3 off 7`                              |
| `1 on 5`, `1 on 5`     | `2 on 5`                                |
| `2 on 7`, `P2 off 7`   | nothing: the same cars go straight back |
| `2 on 7`, `P3 off 7`   | `P1 off 7`                              |

The compiler lives in `app/Support/SwitchList.php`, with a full explanation in its doc comment.

### Accounts

- The yard sheet requires a signed-in, verified user
- Registration, login, password reset and email verification ([Laravel Fortify](https://laravel.com/docs/fortify))
- Two-factor authentication and passkeys (WebAuthn)
- Profile, security and appearance (light/dark/system) settings

## Tech stack

| Layer           | Tools                                                                                                                 |
| --------------- | --------------------------------------------------------------------------------------------------------------------- |
| Backend         | PHP 8.3+, [Laravel 13](https://laravel.com), Laravel Fortify                                                          |
| Frontend        | [React 19](https://react.dev), TypeScript, [Inertia.js 3](https://inertiajs.com)                                      |
| Styling         | [Tailwind CSS 4](https://tailwindcss.com), Radix UI primitives (shadcn/ui-style components), Lucide icons             |
| Drag and drop   | [@shopify/draggable](https://github.com/Shopify/draggable) (Sortable)                                                 |
| Routing helpers | [Laravel Wayfinder](https://github.com/laravel/wayfinder)                                                             |
| Database        | SQLite by default                                                                                                     |
| Build and lint  | [Vite+](https://viteplus.dev) (`vp`): build, format and lint                                                          |
| Quality         | [Pest](https://pestphp.com), [Larastan](https://github.com/larastan/larastan) (PHPStan), Laravel Pint, GitHub Actions |

The project started from the official [Laravel React starter kit](https://github.com/laravel/react-starter-kit).

## Getting started

### Requirements

- PHP 8.3 or newer
- Composer 2
- Node.js and npm

### Install

```bash
git clone https://github.com/orhys/yardmoves-app.git
cd yardmoves-app
composer setup
php artisan db:seed
```

`composer setup` installs PHP and Node dependencies, creates `.env` from `.env.example`, generates an app key, runs the migrations and builds the frontend.

`php artisan db:seed` creates a test user and a sample yard: an inbound train on the arrival track waiting to be classified, a few cars already standing on the class tracks, and a lone C-car on the repair track.

Sign in with **test@example.com** / **password**.

To reset the yard to the sample at any time:

```bash
php artisan migrate:fresh --seed
```

### Run locally

```bash
composer dev
```

This runs the app's dev processes, including the Vite dev server, in one terminal. If you use [Laravel Herd](https://herd.laravel.com), the site is already served at `http://yardmoves-app.test`. Run `npm run dev` for live frontend changes, or `npm run build` after changing the frontend.

## Project layout

```
app/
  Http/Controllers/
    YardController.php     the yard sheet page: tracks, cars and the compiled switch list
    MoveController.php     move a car, tick moves off, undo, clear finished moves
    CarController.php      add, edit and release cars
  Models/                  Track, Car, Move, User
  Support/SwitchList.php   turns moves into combined crew instructions
database/
  migrations/              tracks, cars and moves, plus later changes (blockers, A-/C-cars, #1 end)
  seeders/YardSeeder.php   the sample yard
resources/js/
  pages/yard.tsx           the yard sheet
  components/yard/         track row, car chip, switch list, add/edit/release dialogs
  hooks/use-yard-sortable.ts   connects Draggable to React state
  lib/yard.ts              client-side movement rules (mirrors the server)
tests/Feature/
  YardTest.php, SwitchListTest.php, CabTest.php, plus auth and settings tests
```

## Testing and code quality

```bash
composer test          # Pint style check, PHPStan, then the Pest test suite
composer ci:check      # format, lint, TypeScript, PHPStan and tests: what CI runs
npm run check          # Vite+ format and lint only
npm run check:fix      # fix formatting and lint issues
npm run types:check    # TypeScript type check
```

GitHub Actions runs `composer ci:check` on pushes and pull requests to `main`.

## License

Released under the [MIT License](LICENSE).
