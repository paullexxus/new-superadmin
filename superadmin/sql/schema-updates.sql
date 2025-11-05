-- Drop existing foreign key constraint
ALTER TABLE activity_logs DROP FOREIGN KEY activity_logs_ibfk_1;

-- Re-add the foreign key with ON DELETE CASCADE
ALTER TABLE activity_logs 
ADD CONSTRAINT activity_logs_branch_fk 
FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE;

-- Also fix branch_assignments and branch_events
ALTER TABLE branch_assignments DROP FOREIGN KEY branch_assignments_ibfk_1;
ALTER TABLE branch_assignments 
ADD CONSTRAINT branch_assignments_branch_fk 
FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE;

ALTER TABLE branch_events DROP FOREIGN KEY branch_events_ibfk_1;
ALTER TABLE branch_events 
ADD CONSTRAINT branch_events_branch_fk 
FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE;
