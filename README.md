# Wittix Candidate Internal Transfer Repo

This repository is a hiring exercise project focused on:
- Laravel backend proficiency
- Vue frontend proficiency
- Queue/job oriented transfer workflows

It reproduces an internal transfer module with API routes and operational flow similar to `admin-api`, while replacing workflow orchestration with Laravel-native jobs.

## Project Structure
- `app/Http/Controllers/Transfers/InternalTransfersController.php`: internal transfer API surface
- `app/Http/Requests/*InternalTransfer*.php`: validation/business checks
- `app/Jobs/*Internal*Job.php`: execution/rejection flow orchestration
- `app/Services/InternalTransferService.php`: transfer lifecycle + ledger logic
- `app/Services/Exchange/*`: BankingCircle-like mock exchange provider/client
- `routes/transfers.php`: internal transfer routes
- `routes/mock-exchange.php`: mock exchange routes
- `frontend/`: separate Vue SPA consuming backend routes

## API Endpoints
Base path: `/api/transfers/internal`
- `GET /list`
- `GET /{internalTransfer}`
- `POST /create`
- `POST /calculate/fee`

`POST /create` is the only mutation endpoint. All subsequent state transitions are executed by chained background jobs.

Mock exchange (BankingCircle-like) under `/api/mock-exchange/v1`:
- `POST /quotes`
- `POST /exchanges`

## Local Setup (Docker)
```bash
cp .env.example .env
mkdir -p database && touch database/database.sqlite
docker compose up --build
```

Backend:
- API at `http://localhost:8000`

Frontend:
- SPA at `http://localhost:5173`

## Local Setup (without Docker)
You need PHP, Composer, and Node installed locally.
```bash
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```
Then in another shell:
```bash
cd frontend
npm install
npm run dev
```

For queue processing in local mode:
```bash
php artisan queue:work --queue=transfers,default --tries=2
```

## Candidate Task
See `CANDIDATE_TASK.md` for the assignment.
Candidates are expected to reason through the implementation and verify behavior through the running app and data state.
