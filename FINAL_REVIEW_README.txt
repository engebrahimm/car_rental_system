FINAL REVIEW FIX
================
1. Copy all package contents to C:\xampp\htdocs\car_rental_system and approve replacement.
2. Do not copy or change config\database.php.
3. Run: powershell -ExecutionPolicy Bypass -File .\final_cleanup.ps1
4. Run PHP syntax check on the project.
5. Test admin, customer, booking, payment, contact, reports and static pages.

The cleanup script does not permanently delete old duplicate files. It moves them to a timestamped backup folder inside the project.
