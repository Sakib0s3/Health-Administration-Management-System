Health Administration System  (Hospital Management System)
CSE2301 Database Management Systems - Team Assignment
==========================================================

FILES
  database.sql   the ONLY SQL file: database + 6 tables + sample data +
                 all required SQL tasks A-I + keys/normalization notes
  config.php     database connection used by every PHP page
  index.html, login.php, register.php, logout.php,
  admin.php, doctor.php, patient.php, images/

SETUP (XAMPP on Windows)
1. Extract this folder into  C:\xampp\htdocs\  (or E:\Xamp\htdocs\) so you have:
       ...\htdocs\health_admin\
2. Open the XAMPP Control Panel and Start  Apache  and  MySQL.
3. Open http://localhost/phpmyadmin  ->  Import  ->  choose database.sql  ->  Go.
   This creates the database  health_admin  with all tables and data.
4. Open  http://localhost/health_admin/

config.php already uses the XAMPP defaults (host localhost, user root,
empty password, database health_admin, port 3306).
If your MySQL has a password or runs on another port (for example 3307),
edit the DB_PASS / DB_PORT lines at the top of config.php.

LOGINS
  Admin   : admin / admin123   (role: Admin)
  Doctors : dr_rahman, dr_sultana, dr_karim, dr_ahmed, dr_nasrin
  Patients: tanvir, nusrat, sabbir, mim, arif, farhana, rakib
  Every doctor and patient password: pass123
Importing database.sql again RESETS the database to the original sample data.

RUNNING THE ASSIGNMENT QUERIES
Open database.sql and scroll to PART 3. Queries A-F and H are read-only:
copy one into the phpMyAdmin SQL tab and run it. Tasks G (UPDATE/DELETE) and
I (transactions) are inside /* ... */ blocks so that importing never changes
your data - copy ONE block (without the /* and */ lines) and run it as a batch.
After G or I, re-import database.sql to get back the original data.
Under each query, "VERIFY WITH" lists the tables to screenshot as evidence.

TABLES (6)
  users, doctors, patients, appointments, prescriptions, bills
  (+ view patient_bill_summary)
