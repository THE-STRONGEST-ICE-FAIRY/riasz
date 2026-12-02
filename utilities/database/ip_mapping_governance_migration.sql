CREATE TABLE IF NOT EXISTS `mappingproposals` (
    `proposal_id` int NOT NULL AUTO_INCREMENT,
    `program_id` int NOT NULL,
    `internship_id` int NOT NULL,
    `supervisor_id` int NOT NULL,
    `submitted_by_user_id` int NOT NULL,
    `base_so_id` int NOT NULL,
    `base_co_id` int NOT NULL,
    `base_snapshot_hash` char(64) NOT NULL,
    `proposal_status` enum('pending', 'approved', 'rejected', 'stale') NOT NULL DEFAULT 'pending',
    `proposal_note` text DEFAULT NULL,
    `reviewed_by_user_id` int DEFAULT NULL,
    `reviewed_at` datetime DEFAULT NULL,
    `review_note` text DEFAULT NULL,
    `approved_so_id` int DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`proposal_id`),
    KEY `idx_mappingproposals_program_status` (`program_id`, `proposal_status`),
    KEY `idx_mappingproposals_supervisor` (`supervisor_id`, `created_at`),
    KEY `idx_mappingproposals_internship` (`internship_id`),
    CONSTRAINT `mappingproposals_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`program_id`),
    CONSTRAINT `mappingproposals_ibfk_2` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`),
    CONSTRAINT `mappingproposals_ibfk_3` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`),
    CONSTRAINT `mappingproposals_ibfk_4` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`user_id`),
    CONSTRAINT `mappingproposals_ibfk_5` FOREIGN KEY (`base_so_id`) REFERENCES `studentoutcomes` (`so_id`),
    CONSTRAINT `mappingproposals_ibfk_6` FOREIGN KEY (`base_co_id`) REFERENCES `courseoutcomes` (`co_id`),
    CONSTRAINT `mappingproposals_ibfk_7` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`user_id`),
    CONSTRAINT `mappingproposals_ibfk_8` FOREIGN KEY (`approved_so_id`) REFERENCES `studentoutcomes` (`so_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `mappingproposalitems` (
    `proposal_id` int NOT NULL,
    `co_content_id` int NOT NULL,
    `so_content_id` int NOT NULL,
    PRIMARY KEY (`proposal_id`, `co_content_id`, `so_content_id`),
    KEY `idx_mappingproposalitems_course` (`co_content_id`),
    KEY `idx_mappingproposalitems_student` (`so_content_id`),
    CONSTRAINT `mappingproposalitems_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `mappingproposalcourseoutcomes` (
    `proposal_id` int NOT NULL,
    `co_content_id` int NOT NULL,
    `co_content_text` text NOT NULL,
    PRIMARY KEY (`proposal_id`, `co_content_id`),
    CONSTRAINT `mappingproposalcourseoutcomes_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `mappingproposalstudentoutcomes` (
    `proposal_id` int NOT NULL,
    `so_content_id` int NOT NULL,
    `so_content_text` text NOT NULL,
    PRIMARY KEY (`proposal_id`, `so_content_id`),
    CONSTRAINT `mappingproposalstudentoutcomes_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `mappingproposalbaseitems` (
    `proposal_id` int NOT NULL,
    `co_content_id` int NOT NULL,
    `so_content_id` int NOT NULL,
    PRIMARY KEY (`proposal_id`, `co_content_id`, `so_content_id`),
    KEY `idx_mappingproposalbaseitems_course` (`co_content_id`),
    KEY `idx_mappingproposalbaseitems_student` (`so_content_id`),
    CONSTRAINT `mappingproposalbaseitems_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `internshipmappingversions` (
    `internship_mapping_version_id` int NOT NULL AUTO_INCREMENT,
    `internship_id` int NOT NULL,
    `so_id` int NOT NULL,
    `proposal_id` int DEFAULT NULL,
    `assigned_by_user_id` int DEFAULT NULL,
    `assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`internship_mapping_version_id`),
    UNIQUE KEY `uq_internshipmappingversions_intern_so` (`internship_id`, `so_id`),
    KEY `idx_internshipmappingversions_latest` (`internship_id`, `internship_mapping_version_id`),
    KEY `idx_internshipmappingversions_so` (`so_id`),
    CONSTRAINT `internshipmappingversions_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`),
    CONSTRAINT `internshipmappingversions_ibfk_2` FOREIGN KEY (`so_id`) REFERENCES `studentoutcomes` (`so_id`),
    CONSTRAINT `internshipmappingversions_ibfk_3` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`),
    CONSTRAINT `internshipmappingversions_ibfk_4` FOREIGN KEY (`assigned_by_user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `internshipmappingversions` (`internship_id`, `so_id`)
SELECT ip.`internship_id`, so.`so_id`
FROM `internships` ip
JOIN `interns` i ON i.`intern_id` = ip.`intern_id`
JOIN `studentoutcomes` so ON so.`so_id` = (
    SELECT current_so.`so_id`
    FROM `studentoutcomes` current_so
    WHERE current_so.`program_id` = i.`program_id`
      AND COALESCE(current_so.`so_is_archived`, 0) = 0
    ORDER BY current_so.`so_version_number` DESC, current_so.`so_id` DESC
    LIMIT 1
)
WHERE (ip.`internship_date_ended` IS NULL OR ip.`internship_date_ended` >= CURRENT_DATE)
  AND NOT EXISTS (
      SELECT 1
      FROM `internshipmappingversions` existing
      WHERE existing.`internship_id` = ip.`internship_id`
        AND existing.`so_id` = so.`so_id`
  );
