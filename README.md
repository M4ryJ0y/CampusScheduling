# Campus Scheduling System

Native PHP and PostgreSQL application for managing campus users, academic offerings, classrooms, schedules, conflicts, and reports.

## Requirements

- PHP 8.1+ with `PDO_PGSQL` and `mbstring`
- PostgreSQL 14+ or a Neon database
- A web server such as Apache; Docker deployment is configured for Vercel's Container Runtime

## Database setup

The schema creates the application tables, including persistent login sessions, and inserts starter courses, a section, a subject, rooms, academic year, and semesters. It is safe to run again; existing starter rows are not duplicated.

1. Create a PostgreSQL database in Neon.
2. Open the Neon SQL Editor and run [`database/campus_scheduling_db.sql`](database/campus_scheduling_db.sql).
3. Keep the Neon PostgreSQL connection string private. Add it as `DATABASE_URL` in the Vercel project settings, with SSL enabled (`sslmode=require`).

For local development with PostgreSQL, the app accepts `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, `PGPASSWORD`, and `PGSSLMODE` environment variables. Defaults are `127.0.0.1:5432`, database `campus_scheduling_db`, user `postgres`, and SSL mode `prefer`.

## Deploy on Vercel

Vercel's [Container Runtime (Beta)](https://vercel.com/docs/functions/runtimes/container) runs the PHP/Apache image from [`Dockerfile.vercel`](Dockerfile.vercel). The container listens on port 80 and includes PDO PostgreSQL support.

1. In Vercel, import the GitHub repository `M4ryJ0y/CampusScheduling` (or connect it in the existing project's **Settings → Git**).
2. Use the repository root as the Root Directory and set the Framework Preset to **Container** if Vercel has not selected it automatically. `Dockerfile.vercel` selects the Container preset when another preset is overriding it.
3. Add `DATABASE_URL` in **Settings → Environment Variables** for Production (and Preview if needed). Use the Neon connection string with SSL enabled.
4. Ensure the Production Branch is `main`, then deploy. Future pushes to `main` from VS Code/GitHub will trigger Vercel deployments when the Git integration is connected.
5. After the latest schema is imported and the deployment is ready, visit `/setup.php` once to create the first administrator. The installer locks itself after an administrator exists.

The first request should redirect to setup or sign-in. If the browser displays PHP source, the deployment is not using the Container preset or is serving an older commit; check the Vercel deployment's commit and build logs.

Only the schema and starter data are included; records from a local MySQL database are not migrated automatically.

## Included workflows

- Administrator: create and maintain faculty and student login accounts, courses, sections, subjects and descriptions, classrooms, academic terms, announcements, and schedules.
- Schedule entry rejects overlapping faculty, room, or section assignments; invalid time ranges; inactive faculty/rooms; mismatched course/year subjects; and sections larger than room capacity.
- Faculty: view personal daily, weekly, and monthly timetables and published announcements.
- Students: view their section timetable or search and download class schedules by course, year level, section, academic year, and semester.
- Reports: download CSV files for faculty loads, room utilization, and class schedules. Use the browser print dialog's “Save as PDF” destination for printable reports and timetables.
