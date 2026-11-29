# SIAMS test accounts (development only)

These accounts are created by `database/seed.php`. All names, emails and
organizations are fictitious. Do not use them on a live server.

Password for every account: `Siams@2026`

| Role | Email | Where to log in |
|---|---|---|
| Student | student@siams.test | Login page, choose **Student** |
| Industrial Supervisor (host organization) | industrial@siams.test | Login page, choose **Organization** |
| Administrator | admin@siams.test | `login.php?as=admin` (not shown on the login page) |
| Student (deactivated, cannot log in) | inactive@siams.test | – |

## Host organizations

There are five fictitious host organizations, and the 34 sample opportunities
are shared out between them. Each organization has an industrial supervisor
login (same password as above) that sees the organization's opportunities and
accepts or rejects its applicants. Accepting a student confirms the placement
at once.

| Organization | County | Opportunities | Supervisor login |
|---|---|---|---|
| Demo Tech Solutions Ltd | Nakuru | 8 | industrial@siams.test |
| Demo Rift Valley Bank – ICT Department | Nakuru | 6 | rvbank@siams.test |
| Sample Teaching and Referral Hospital | Nakuru | 6 | tthospital@siams.test |
| Demo Mobile Networks Ltd | Nairobi | 8 | mobilenet@siams.test |
| Sample Agro Processors Ltd | Uasin Gishu | 6 | agroproc@siams.test |

`seed.php` creates Demo Tech Solutions Ltd; `database/sample_opportunities.php`
(also run by `seed.php`) adds the other four and all the extra opportunities.

## Creating accounts from the website

The **Create account** page lets people choose **Student** or **Host organization**.
Both accounts are active at once, and the new user is logged in straight away.
Administrator accounts are only created by an administrator.

## Removed parts

- **Logbook and university supervisor:** students keep paper logbooks, which their
  university lecturers check in person. The final attachment mark is the industrial
  supervisor's assessment out of 100.
- **Attachment office (coordinator):** an organization's acceptance confirms the
  placement, so there is no approval step. The administrator sets the attachment period.

Older university supervisor and coordinator accounts (such as lecturer@siams.test
and coordinator@siams.test) can no longer log in.
