# Ocean_Education — School ERP (Core PHP + MySQL)

## Live deploy
See [DEPLOY.md](DEPLOY.md)

## Setup (XAMPP)
1. Copy the `Ocean_Education` folder to `C:\xampp\htdocs\`
2. Start Apache + MySQL from the XAMPP Control Panel
3. Local XAMPP (root, no password) works as is. Other DB? Copy `config.local.example.php` to `config.local.php` and edit
4. Open http://localhost/Ocean_Education/setup.php once (creates DB `ocean_education` + default data)
5. Login: http://localhost/Ocean_Education/login.php  →  **admin / admin123** (change it from *Change Password*)

## Modules
- **Company Profile** – name, logo, address, contact, GST/Reg no., receipt prefix, letterhead footer
- **Letterhead** – printable A4 letterhead (type the letter on the page, then print)
- **Standards** – standard + section master
- **Fee Heads** – Admission, Tuition, Exam, etc.
- **Standard Fees** – set yearly fee per fee head for each standard
- **Students** – add/edit/list/search, photo, parent details; fees auto-assigned from standard, concession per head
- **Collect Fees** – per-head or auto-allocated collection, Cash/UPI/Cheque/Bank/Card, receipt on letterhead (student + office copy)
- **Reports** – Collection report (date/mode/standard), Pending dues
