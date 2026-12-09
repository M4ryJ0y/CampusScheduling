# Campus Scheduling System

Native PHP and PostgreSQL application for managing campus users, academic offerings, classrooms, schedules, conflicts, and reports.

## Requirements

- PHP 8.1+ with `PDO_PGSQL` and `mbstring`
- PostgreSQL 14+ or a Neon database
- A web server such as Apache; the included Dockerfile is configured for Render

## Database setup

The schema file creates the tables and inserts the starter courses, section, subject, rooms, academic year, and semesters. It is safe to run again; existing starter rows are not duplicated.

1. Create a PostgreSQL database in Neon.
2. Open the Neon SQL Editor and run [`database/campus_scheduling_db.sql`](database/campus_scheduling_db.sql).
3. Configure `DATABASE_URL` with the PostgreSQL connection string from Neon. Keep this value private and do not commit it.

For a local PostgreSQL server, the app also accepts `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, `PGPASSWORD`, and `PGSSLMODE` environment variables. Defaults are `127.0.0.1:5432`, database `campus_scheduling_db`, user `postgres`, and SSL mode `prefer`.

## Deploy on Render

Vercel does not natively run this PHP application. This repository includes a Dockerfile and Render Blueprint for deploying the PHP app on Render while using Neon for PostgreSQL.

1. Create the Neon database and run the SQL schema as described above.
2. In Render, create a Blueprint from this GitHub repository and deploy the `campus-scheduling` web service.
3. Set the Render service's `DATABASE_URL` environment variable to the Neon connection string. Use the SSL-enabled URL (`sslmode=require`).
4. Open your deployed site and visit `/setup.php` to create the first administrator. The installer locks itself after an administrator exists; remove `setup.php` from the deployment and redeploy after setup.

Only the schema and starter data are included here; records from a local MySQL database are not migrated automatically.

## Included workflows

- Administrator: create and maintain faculty and student login accounts, courses, sections, subjects and descriptions, classrooms, academic terms, announcements, and schedules.
- Schedule entry rejects overlapping faculty, room, or section assignments; invalid time ranges; inactive faculty/rooms; mismatched course/year subjects; and sections larger than room capacity.
- Faculty: view personal daily, weekly, and monthly timetables and published announcements.
- Students: view their section timetable or search and download class schedules by course, year level, section, academic year, and semester.
- Reports: download CSV files for faculty loads, room utilization, and class schedules. Use the browser print dialog's “Save as PDF” destination for printable reports and timetables.
