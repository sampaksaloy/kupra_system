COPRA BUYING SYSTEM
===================

This version is organized to meet the class REST API / MVC guideline while keeping your existing frontend and database setup.

What was improved:
- Backend API is separated into MVC folders.
- Routes only define endpoints.
- Controllers handle logic and responses.
- Models handle SQL/database queries.
- Existing frontend files were not changed.
- Existing database connection and database tables are still used.

Main MVC flow:
Routes → Controller → Model → PostgreSQL → Response

Open backend/MVC_GUIDE.txt and STRUCTURE.txt for the submission explanation.
