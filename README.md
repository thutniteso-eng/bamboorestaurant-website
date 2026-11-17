# Bamboo Restaurant Website (bamboorestaurant.vn)

Official source repository for the Bamboo Restaurant & Bar website (Phú Quốc, Vietnam).
Powered by TastyIgniter (Laravel framework) with custom theme `bamboo-phuquoc`, custom POS integration, and reservation management.

## Workflow

```
main     = exactly what runs on bamboorestaurant.vn (production)
staging  = test environment (to be set up later)
feature/<TASK-ID>-short-name = one branch per approved task

1. Claude writes ticket with Task ID → owner approves.
2. Antigravity works on feature/<TASK-ID>, opens a Pull Request.
3. Claude reviews the PR (requirements, code, no secrets).
4. Deploy to staging → Claude verifies.
5. Owner approves deploy ("ĐỒNG Ý <TASK-ID> deploy") → merge to main → deploy to cPanel → Claude verifies production.
6. Problem → revert to previous commit.
Never commit secrets, .env, database dumps or customer data.
```

## Directory Structure Overview
- `app/`: Application controllers, models, and custom services (including `Bamboo/` POS & CMS).
- `themes/bamboo-phuquoc/`: Active custom restaurant theme.
- `extensions/`: TastyIgniter extension modules.
- `resources/views/bamboo/`: Custom CMS and POS views.
- `database/`: Migrations and seeders.
- `docs/`: Technical documentation and task reports.
