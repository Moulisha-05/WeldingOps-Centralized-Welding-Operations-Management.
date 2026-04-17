# Centralized Welding Operations Management System

A comprehensive web-based application for managing welding operations, built with PHP, MySQL, Bootstrap 5, and Chart.js.

## Features

### Authentication System
- Multi-role login (Admin, Supervisor, Worker)
- Secure password hashing
- Session-based authentication
- Role-based access control

### Admin Dashboard
- Overview statistics (workers, machines, jobs)
- Performance analytics with Chart.js
- Worker management (CRUD operations)
- Machine management (CRUD operations)
- Job monitoring and tracking
- Performance scoring and reporting

### Supervisor Dashboard
- Job assignment system
- Worker availability tracking
- Machine utilization view
- Real-time job status updates
- Priority-based job scheduling

### Worker Dashboard
- Personal job overview
- Job status updates
- Performance tracking
- Work history

### Notifications System
- Real-time notifications for job assignments
- Status update alerts
- Unread notification badges

### Performance Scoring
- Automated efficiency calculation
- Quality rating system
- Overall performance metrics
- Historical performance tracking

## Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js
- **Backend**: Core PHP (No frameworks)
- **Database**: MySQL (XAMPP compatible)
- **Icons**: Bootstrap Icons

## Installation Instructions

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Web browser

### Step 1: Install XAMPP
1. Download XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Install XAMPP to `C:\xampp`
3. Start Apache and MySQL from XAMPP Control Panel

### Step 2: Setup Project
1. Copy the `welding-operations` folder to `C:\xampp\htdocs\`
2. The folder structure should be: `C:\xampp\htdocs\welding-operations\`

### Step 3: Create Database
1. Open your browser and go to `http://localhost/phpmyadmin`
2. Click on "Import" tab
3. Choose the file `C:\xampp\htdocs\welding-operations\database\schema.sql`
4. Click "Go" to import the database

Alternatively, you can run the SQL file from MySQL command line:
```bash
mysql -u root -p < C:\xampp\htdocs\welding-operations\database\schema.sql
```

### Step 4: Configure Database (Optional)
If your MySQL settings are different, edit the file:
`C:\xampp\htdocs\welding-operations\includes\config.php`

Default settings:
```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'welding_db');
```

### Step 5: Access the Application
1. Open your browser
2. Navigate to: `http://localhost/welding-operations/`
3. You will be redirected to the login page

## Default Login Credentials

### Admin Account
- **Username**: admin
- **Password**: admin123

### Supervisor Accounts
- **Username**: supervisor1
- **Password**: supervisor123

- **Username**: supervisor2
- **Password**: supervisor123

### Worker Accounts
- **Username**: worker1
- **Password**: worker123

- **Username**: worker2
- **Password**: worker123

- **Username**: worker3
- **Password**: worker123

- **Username**: worker4
- **Password**: worker123

## Project Structure

```
welding-operations/
├── admin/                  # Admin module
│   ├── dashboard.php       # Admin dashboard with charts
│   ├── workers.php         # Worker management
│   ├── machines.php        # Machine management
│   ├── jobs.php            # Job monitoring
│   └── performance.php     # Performance analytics
├── supervisor/             # Supervisor module
│   ├── dashboard.php       # Supervisor dashboard
│   ├── assign_job.php      # Job assignment
│   ├── jobs.php            # Job management
│   └── workers.php         # Worker view
├── worker/                 # Worker module
│   ├── dashboard.php       # Worker dashboard
│   ├── my_jobs.php         # My jobs list
│   └── update_status.php   # Update job status
├── api/                    # API endpoints
│   ├── get_chart_data.php  # Chart data API
│   ├── notifications.php   # Notifications API
│   └── get_worker_details.php # Worker details API
├── includes/               # Core includes
│   ├── config.php          # Database configuration
│   ├── functions.php       # Utility functions
│   ├── auth_check.php      # Authentication checks
│   ├── header.php          # Header template
│   └── footer.php          # Footer template
├── assets/                 # Static assets
│   ├── css/
│   │   └── style.css       # Custom styles
│   ├── js/
│   │   └── main.js         # JavaScript utilities
│   └── images/             # Image assets
├── database/
│   └── schema.sql          # Database schema
├── index.php               # Main entry point
├── login.php               # Login page
├── register.php            # User registration (Admin only)
├── logout.php              # Logout handler
└── README.md               # This file
```

## Database Schema

### Tables
1. **users** - User accounts (admin, supervisor, worker)
2. **workers** - Worker profiles and skills
3. **machines** - Welding machine inventory
4. **jobs** - Job assignments and tracking
5. **job_status_history** - Job status change log
6. **performance_scores** - Worker performance metrics
7. **notifications** - System notifications
8. **maintenance_logs** - Machine maintenance records

### Views
- `view_worker_performance` - Worker performance summary
- `view_machine_utilization` - Machine utilization stats
- `view_job_summary` - Job summary with details

### Stored Procedures
- `sp_calculate_worker_performance` - Calculate worker performance
- `sp_update_job_status` - Update job with history logging
- `sp_create_notification` - Create system notification

## Usage Guide

### Admin
1. Login with admin credentials
2. Access dashboard to view system overview
3. Manage workers: Add, edit, delete worker profiles
4. Manage machines: Add, edit, delete machines
5. Monitor all jobs and their statuses
6. View performance analytics and reports
7. Create new user accounts (supervisors and workers)

### Supervisor
1. Login with supervisor credentials
2. View dashboard for quick overview
3. Assign jobs to workers and machines
4. Monitor job progress
5. Update job statuses
6. View worker availability

### Worker
1. Login with worker credentials
2. View dashboard with assigned jobs
3. Start assigned jobs
4. Update job status to completed
5. View performance history
6. Track completed jobs

## Security Features

- Password hashing using PHP's `password_hash()`
- Prepared statements for all SQL queries (PDO)
- XSS protection with `htmlspecialchars()`
- CSRF token validation
- Session security settings
- Role-based access control
- Input validation and sanitization

## Performance Scoring Algorithm

The system calculates worker performance based on:
- **Efficiency Score**: (Estimated Hours / Actual Hours) × 100
- **Quality Score**: Based on quality ratings (1-5 scale)
- **Timeliness Score**: Based on deadline adherence
- **Overall Score**: Weighted average of above metrics

## Troubleshooting

### Database Connection Error
- Check if MySQL is running in XAMPP Control Panel
- Verify database credentials in `includes/config.php`
- Ensure database `welding_db` exists

### 404 Not Found Error
- Ensure project is in `C:\xampp\htdocs\welding-operations\`
- Check Apache is running in XAMPP Control Panel
- Verify URL: `http://localhost/welding-operations/`

### Login Issues
- Check credentials (see Default Login Credentials above)
- Clear browser cookies and cache
- Verify user status is 'active' in database

### Charts Not Displaying
- Ensure internet connection (Chart.js loaded from CDN)
- Check browser console for JavaScript errors
- Verify API endpoints are accessible

## Browser Compatibility

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## License

This project is for educational and demonstration purposes.

## Support

For issues or questions:
1. Check the troubleshooting section
2. Review error logs in XAMPP
3. Verify database connectivity

## Future Enhancements

- Mobile app integration
- Real-time notifications with WebSockets
- Advanced reporting with PDF export
- Email notifications
- Multi-language support
- API for third-party integrations
