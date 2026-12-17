# Local acceptance checklist

Use a backed-up test database and disposable test accounts. Do not delete existing records to test deletion.

- Register a student; confirm the database role is student even if a role field is added to the request. Try duplicate email and invalid input.
- Log in with the student account; expect dashboard.php. Open lecturer_dashboard.php and admin_lecturers.php directly; expect 403.
- Create an administrator using the CLI command in README. Confirm the script is inaccessible via HTTP. Sign in and create a lecturer; assign a test course. Check duplicate email handling.
- Sign in as lecturer; expect lecturer_dashboard.php. Open student and admin pages directly; expect 403. Try another lecturer's course ID; no other course's records should appear.
- Check dashboard figures against quiz results and enrolments. A lecturer with no courses should have an empty state.
- Upload a permitted test learning material, open it, edit its metadata and delete only that test upload. Check existing PDF remains available to its owner.
- Take a quiz, submit answers, review the result and check analytics. Verify another student's result ID cannot be opened.
- Create a revision task, edit it, mark completed and delete the test task. Check invalid date/time and another student's plan ID. Verify old plans remain.
- Submit contact feedback as guest and signed-in user; verify database row and own feedback history. Test invalid inputs and CSRF.
- Test all navigation links and mobile menu at 375, 768 and 1440px. Check keyboard focus, form labels, browser console and Apache/PHP logs.
- Compare existing database row counts and uploaded files before and after deployment, allowing only intentional test records.

## Remaining security considerations
The original direct upload links are retained; anyone who knows a file URL may access it. A protected download endpoint is recommended before deployment beyond localhost. Existing historical SQL exports contain account hashes and personal records; keep them private. The supplied snapshot contains demo accounts; no credentials were reset. Full database and browser tests were not possible in the editing environment.
