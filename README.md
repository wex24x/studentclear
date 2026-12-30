# StudentClear

Digital Student Clearance and Office Approval Monitoring System Using RESTful API and MySQL

**Group:** InnovTech, BSIT 3C
**Leader:** Kresha Jean Dayang Lahoylahoy
**Members:** Jhesel Caballero Omambac, Rafranz Aure, Fredrick Agapito, Jeffrey Manos

## Features
- **Student:** view clearance progress, office statuses, remarks and history.
- **School Office Staff:** approve, reject or keep pending their office's requirements, with remarks.
- **Administrator:** manage students, offices, requirements and staff; issue clearances; view the dashboard, reports and activity log.

## Built with
HTML, CSS, JavaScript, plain PHP (no framework) and MySQL or MariaDB. No external APIs.

## Setup (XAMPP)
1. Copy the `studentclear` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL**.
3. In `http://localhost/phpmyadmin`, import `database.sql`. It creates `studentclear_erd`.
4. Check the MySQL login in `config.php` (default: `root`, no password).
5. Open `http://localhost/studentclear/`.

Demo accounts (sample data only):

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `ChangeMe123` |
| Office staff | `library`, `registrar`, `cashier`, `department` | `Demo12345` |
| Student | `2023-0001`, `2023-0002`, `2023-0003` | `Demo12345` |

## First use
1. Add students and staff (passwords need 8 or more characters).
2. Check offices and requirements.
3. Issue a clearance from the Dashboard.

A student's username is their student number.

## Files
| File | Purpose |
|---|---|
| `index.html` | Screens, styles and front-end script |
| `api.php` | API, login and role checks |
| `config.php` | Database connection |
| `database.sql` | Tables and starting data |

## API
REST endpoints (need Apache with `.htaccess`, as in XAMPP):

| Method | Endpoint |
|---|---|
| GET, POST | `api/students` |
| GET, PUT, DELETE | `api/students/{student_id}` |
| GET | `api/clearance/{student_id}` |
| PUT | `api/clearance/{clearance_item_id}` |
| GET | `api/reports/clearance` |

Other requests use `api.php?r=NAME`. All use JSON.

| Method | Name | Purpose |
|---|---|---|
| POST | `login`, `logout` | Start or end a session |
| GET | `data` | Records allowed for your role |
| PUT | `review` | Staff updates a clearance item |
| POST | `issue` | Administrator issues a clearance |
| POST, PUT, DELETE | `students`, `offices`, `requirements` | Manage records (`&id=` for PUT and DELETE) |
| POST, PUT | `staff` | Add or update staff accounts |

## Database
`users`, `students`, `offices`, `requirements`, `clearances`, `clearance_items`, `activity_logs`

## Limitations
- No password change screen.
- No printable clearance slip.
- No email or SMS notifications.
- A new requirement applies only to clearances issued afterwards.
- Change the default passwords and use HTTPS before putting it online.
