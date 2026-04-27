# HireHub API

HireHub is a Laravel 12 JSON API for an Arabic freelance marketplace with clients, freelancers, projects, bids, reviews, analytics logging, and a SOLID-friendly bid architecture. The app serves JSON responses only.

## Stack

- Laravel 12
- PHP 8.3+
- MariaDB / MySQL for local runtime
- SQLite in-memory for automated tests
- Laravel Sanctum for API token authentication

## Run Locally

1. Copy `.env.example` to `.env` if needed.
2. Make sure MariaDB is running on `127.0.0.1:3306`.
3. Create the database if it does not exist:

```sql
CREATE DATABASE hirehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

4. Install dependencies:

```bash
composer install
```

5. Generate the application key:

```bash
php artisan key:generate
```

6. Create the public storage symlink:

```bash
php artisan storage:link
```

7. Run migrations and seeders:

```bash
php artisan migrate:fresh --seed
```

8. Start the API server:

```bash
php artisan serve
```

9. Start the queue worker so background email and rating jobs are processed:

```bash
php artisan queue:work
```

## Seeded Accounts

- Founder: `founder@hirehub.test` / `password`
- Client: `client1@hirehub.test` / `password`
- Verified freelancer: `freelancer1@hirehub.test` / `password`
- Unverified freelancer: `unverified1@hirehub.test` / `password`

## API Endpoints

### Auth

- `POST /api/auth/login`
- `POST /api/auth/logout`

### Projects

- `GET /api/projects`
- `GET /api/projects/{project}`
- `POST /api/projects`

### Freelancers

- `GET /api/freelancers`
- `GET /api/freelancers/{freelancer}`

### Bids

- `POST /api/projects/{project}/bids`
- `GET /api/bids/{bid}`
- `PATCH /api/bids/{bid}/accept`
- `PATCH /api/bids/{bid}/reject`

### Profile

- `GET /api/profile`
- `PUT /api/profile`
- `PUT /api/profile/skills`

### Founder Stats

- `GET /api/stats/overview`

## Request / Query Notes

### `GET /api/projects`

Supported filters:

- `min_budget`
- `this_month=true`

Default behavior:

- Only open projects
- 15 projects per page

### `GET /api/freelancers`

Supported filters:

- `available_now=true`
- `sort=top_rated`

Default behavior:

- Only active and verified freelancers
- 15 freelancers per page

## Business Rules Covered

- Only clients can publish projects.
- Only freelancers can submit bids.
- Freelancers cannot bid on their own projects.
- A freelancer cannot bid twice on the same project.
- Only open projects accept bids.
- Unverified freelancers cannot submit bids or update freelancer profile data.
- Accepting one bid automatically rejects every other pending bid on the same project.
- Passwords are always hashed at the model level.
- Freelancer phones are normalized at the model level.
- `portfolio_links` and `skills_summary` are cast to arrays.
- Availability, roles, project status, budget type, and bid status use PHP enums.
- Every API request is logged with requester, route, status, and duration.

## Data Modeling Decisions

- Attachments use one polymorphic table because projects and bids share identical file metadata and storage behavior.
- Reviews use one polymorphic table because both projects and freelancers are reviewed by the same actor shape with the same rating/comment structure.
- Freelancer skills use a many-to-many pivot with `years_of_experience`, because `user_id` and `skill_id` alone are not enough.
- `Country -> users` is implemented through `cities` as `hasManyThrough`.
- `User -> country` is exposed through `city` with a through relationship for direct traversal in the domain model.
- No global scope was added for open projects or verified freelancers, because founder stats and bid management need access to records outside those filtered views.

## Performance Notes

The N+1 problem was reproduced and documented with automated tests.

- Naive project-list loading on the seeded dataset: `49` queries
- Optimized `GET /api/projects`: `5` queries
- `GET /api/bids/{id}` for an accepted bid: `17` queries
- `GET /api/bids/{id}` for a pending bid: `12` queries

The bid-details endpoint intentionally lazy-loads extra project context only for accepted bids, because accepted freelancers need the heavier project payload while pending/rejected bidders do not.

## Scalability Upgrade Notes

- `GET /api/projects` is cached for a short TTL and invalidated immediately after publishing a project or moving a project out of the open state.
- `GET /api/freelancers` list responses are cached and invalidated when freelancer availability/profile list data changes, and again after freelancer rating recalculation jobs finish.
- Project-published, bid-accepted, and automatic bid-rejection emails are dispatched to background jobs instead of blocking the API response.
- Freelancer rating recalculation runs as a queued job after each new freelancer review and refreshes the cached rating snapshot.
- The current local setup keeps `database` drivers for cache and queue so the project works out of the box. In a real production environment, `redis` is the preferred driver for both because it provides lower latency and better concurrency.
- Failed jobs are stored through Laravel's failed jobs pipeline, and the mail/rating jobs use retries with backoff to handle temporary outages such as a mail server interruption.

## SOLID / Architecture Notes

- `BidService` holds bid creation/accept/reject business rules outside controllers.
- `BidRepositoryInterface` and `ProjectRepositoryInterface` isolate persistence concerns.
- `BidNotifierInterface` keeps the bid workflow open for email/SMS/push notifications later without changing controller or service signatures.
- Controllers remain thin and delegate validation to Form Requests, persistence to services/repositories, and output shape to API Resources.
- `BidService` has unit tests that run without a real database by mocking repositories and notifications.

## Verification

Executed successfully:

- `php artisan migrate:fresh --seed`
- `php artisan test`
