-- Run once after ip_mapping_governance_migration.sql.
ALTER TABLE `mappingproposals`
    MODIFY COLUMN `internship_id` int DEFAULT NULL,
    MODIFY COLUMN `supervisor_id` int DEFAULT NULL,
    ADD COLUMN `submission_role` enum('ip', 'io') NOT NULL DEFAULT 'ip' AFTER `submitted_by_user_id`;
