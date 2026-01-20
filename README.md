IT LAB MANAGEMENT SYSTEM - SETUP INSTRUCTIONS
==========================================

1. INSTALL DEPENDENCIES
   Run: composer install

2. DATABASE SETUP
   - Database will be created automatically on first run
   - Default admin user: username=admin, password=admin123
   - IMPORTANT: Change the default admin password after first login!

3. GOOGLE SHEETS SETUP
   a. Go to Google Cloud Console (console.cloud.google.com)
   b. Create a new project
   c. Enable Google Sheets API
   d. Create credentials (OAuth 2.0 Client ID)
   e. Download the credentials JSON file
   f. Save it as: credentials/google-credentials.json
   g. Update config.php with your spreadsheet IDs:
      - DAILY_FAULT_REPORTS_SHEET_ID
      - HOURLY_LAB_CHECKS_SHEET_ID
      - TEST_STATISTICS_SHEET_ID
   h. In admin panel, click "Connect Google Sheets"

4. FILE STRUCTURE
   project/
   ├── index.php              (Main dashboard)
   ├── login.php              (Login page)
   ├── admin.php              (Admin panel)
   ├── logout.php             (Logout handler)
   ├── veralab_login.php      (VeraLab connection handler)
   ├── google_callback.php    (Google OAuth callback)
   ├── config.php             (Configuration)
   ├── auth.php               (Authentication functions)
   ├── functions.php          (VeraLab scraping functions)
   ├── google_sheets.php      (Google Sheets integration)
   ├── composer.json          (Dependencies)
   ├── credentials/           (Google credentials - create this folder)
   │   ├── google-credentials.json
   │   └── token.json (auto-generated)
   └── logs/                  (Log files - auto-created)

5. WEB SERVER CONFIGURATION
   - Point document root to project folder
   - Ensure PHP has write permissions for:
     * logs/ directory
     * credentials/ directory
     * Database file (lab_management.db)

6. SECURITY NOTES
   - Change default admin password immediately
   - Keep credentials/ folder outside web root if possible
   - Use HTTPS in production
   - Regularly backup the database
   - Review activity logs in database

7. USAGE
   - Regular users can view all data
   - Admins can:
     * Manage users
     * Connect Google Sheets
     * View all administrative functions

8. GOOGLE FORMS INTEGRATION
   - Your Google Forms should save responses to Google Sheets
   - Share those sheets with the service account email
   - Or use OAuth and share with admin account
   - Update sheet IDs in config.php

9. TROUBLESHOOTING
   - Check logs/lab_system.log for errors
   - Verify Google credentials are correct
   - Ensure spreadsheet IDs are correct
   - Check file permissions
   - Verify PHP extensions: PDO, SQLite, cURL, JSON

10. VERALAB INTEGRATION
    - Users need to login to VeraLab first time
    - Credentials are stored in session (not database)
    - Users need to re-login to VeraLab each session
    - Lab status data is saved to local database

For support, check the logs or documentation.

This is a proprietary tool used within Groenkloof Student Computing, University of Pretoria. Originally in Python, converted to a web-based application using PHP.