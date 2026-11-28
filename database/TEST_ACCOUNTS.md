# SIAMS test accounts (development only)

These accounts are created by `database/seed.php`. All names, emails and
organizations are fictitious. Do not use them on a live server.

Password for every account: `Siams@2026`

| Role | Email |
|---|---|
| Administrator | admin@siams.test |
| Attachment Coordinator | coordinator@siams.test |
| University Supervisor | lecturer@siams.test |
| Industrial Supervisor | industrial@siams.test |
| Student | student@siams.test |
| Student (deactivated, cannot log in) | inactive@siams.test |

## Host organizations

There are five fictitious host organizations, and the 34 sample opportunities
are shared out between them. Each organization has an industrial supervisor
login (same password as above) that sees the organization's opportunities and
accepts or rejects its applicants.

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

The **Create account** page lets people choose who they are:

- **Student** and **Host organization** accounts are active at once, and the new
  user is logged in straight away.
- **University supervisor** accounts wait for the administrator to approve them
  (**Users → Approve**) before they can log in.

Coordinator and administrator accounts are only created by the administrator.
