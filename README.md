## My System: InaCare: Prenatal Checkup Scheduler

**Developer:**  Jelai Fabre (BSIT-3D)

---  

### The problem in my own words

Pregnant mothers no longer need to visit the health center just to schedule an appointment and wait for an available midwife. To make the process easier and more convenient, they can use the InaCare system to book their prenatal checkups online through their respective barangays.

Through the InaCare system, pregnant mothers can choose their preferred appointment date, time, and midwife based on the available schedule of their barangay health center. The BHW and midwife can view appointments within their assigned barangay. Midwives can confirm and manage appointments, while mothers can cancel their own appointments. Mothers will receive appointment confirmations so they know when to visit the health center and which assigned midwife will assist them.

### Roles

| Role | What they can do |
|---|---|
| Pregnant Mother| 	Register an account, manage personal information, choose an available appointment date and time, select a midwife, book appointments, view appointment confirmations, and cancel their own appointments.|
| Barangay Health Worker (BHW) |	Register pregnant mothers, manage mother records, view appointments, and record completed prenatal visits within their assigned barangay. |
| Midwife |	View registered mothers, manage appointment schedules, confirm appointments, update expected delivery dates, record completed prenatal visits, and mark missed appointments within their assigned barangay. |
| Administrator	| Manage user accounts, barangay information, BHW accounts, midwife accounts, and midwife schedules.

### Resources (My Database Tables)

| Resource | Fields |
|---|---|
| Users |	'user_id' , 'full_name' , 'username' , 'password' , 'role' , 'barangay_id' , 'created_at' |
| Barangays | 'barangay_id' , 'barangay_name' |
| Mothers |	'mother_id' , 'user_id' , 'full_name' , 'age' , 'address' , 'barangay_id' , 'contact_number' , 'expected_delivery_date' , 'created_at' |
| Midwives |	'midwife_id' , 'user_id' , 'full_name' , 'barangay_id' |
| Midwife Schedules | 'schedule_id' , 'midwife_id' , 'barangay_id' , 'schedule_date' , 'start_time' , 'end_time' , 'status' | 
| Appointments |	'appointment_id' , 'mother_id' , 'midwife_id' , 'barangay_id' , 'appointment_date' , 'appointment_time' , 'status' , 'created_at' |
| Visits |	'visit_id' , 'mother_id' , 'appointment_id' , 'visit_date' , 'weight' , 'blood_pressure' , 'remarks' , 'status' , 'created_at' |

### Key feature

InaCare allows pregnant mothers to book prenatal appointments online based on the available schedules and midwives in their respective barangays. The system monitors upcoming and missed checkups and uses PHP to validate appointment availability, dates, barangay assignments, and user permissions to prevent duplicate bookings and unauthorized access.

### Rules (Who Can Do What)

* Pregnant mothers can only book appointments within their registered barangay.
* Mothers can only select midwives assigned to their barangay.
* Mothers can only choose available appointment dates and times.
* Mothers can only view and cancel their own appointments.
* BHWs can only manage mothers and records within their assigned barangay.
* BHWs can record completed prenatal visits but cannot mark visits as missed.
* Midwives can create and update their own appointment schedules.
* Administrators can add, update, and delete midwife schedules.
* Only authorized midwives can mark prenatal visits as missed.
* The system must prevent duplicate bookings for the same midwife, date, and time.
* The system must not allow prenatal visits to be recorded with future dates.
* Every mother must have a valid barangay record.
* Every appointment must be connected to an existing mother and midwife.
* Users must log in before accessing protected system resources.
* Passwords must be securely stored using password hashing.
* PHP must verify user roles and permissions before allowing any action.
* Midwives can only confirm or complete appointments assigned to them; they cannot cancel appointments.
* Visits cannot be recorded using appointments that are already completed or cancelled.
