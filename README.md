# InaCare: Prenatal Checkup Scheduler

# My system: InaCare: Prenatal Checkup Scheduler

# Developer: Jelai Fabre (BSIT-3D)

# The problem in my own words

Pregnant women have to visit the health center in person just to schedule their prenatal checkups because there is no online appointment system. This can be tiring and inconvenient, especially for mothers who live far away or have difficulty traveling. InaCare will provide an easier way to schedule prenatal appointments online and help health workers manage mother's records, monitor upcoming checkups, and identify missed appointments.

# Roles

# Role What they can do
Barangay Health Worker	Register pregnant mothers, manage mother records, and record prenatal visits in their assigned barangay only.
Midwife	View all registered mothers, update pregnancy details, manage visit schedules, and mark missed visits.

# Resources (my database tables)

Resource	Fields
Mothers	mother_id, full_name, age, address, barangay_id, contact_number, expected_delivery_date
Visits	visit_id, mother_id, visit_date, weight, blood_pressure, remarks, status
Barangays	barangay_id, barangay_name

# Key feature

The system automatically generates prenatal visit schedules based on the mother's pregnancy stage. It also identifies mothers who are due for a checkup this week and those who have missed their appointments. PHP will validate the schedules, visit dates, and user permissions on the server to make sure the information is correct and secure.

# Rules (who can do what)

- Barangay health workers can only register mothers and record visits within their assigned barangay.
- The midwife can view all registered mothers and update their pregnancy information.
- Only the midwife can mark a prenatal visit as missed.
- The system must not allow users to record a visit with a future date.
- Every mother must have a valid barangay record.
- Every visit must be connected to an existing mother.
- Users must log in before accessing the system.
- Passwords must be securely stored using password hashing.
- The system must check the user's role and permissions in PHP before allowing any action.