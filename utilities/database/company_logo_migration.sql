ALTER TABLE companies
    ADD COLUMN company_logo_path varchar(255) DEFAULT NULL
    AFTER company_business_hours;

UPDATE companies company
JOIN (
    SELECT
        department.company_id,
        MIN(NULLIF(TRIM(details.logo_path), '')) AS legacy_logo_path,
        COUNT(DISTINCT NULLIF(TRIM(details.logo_path), '')) AS logo_variants
    FROM departments department
    JOIN supervisors supervisor ON supervisor.department_id = department.department_id
    JOIN users partner ON partner.user_id = supervisor.user_id
    LEFT JOIN io_user_details details ON details.user_id = partner.user_id
    WHERE partner.user_role = 'supervisor'
      AND COALESCE(partner.user_is_archived, 0) = 0
    GROUP BY department.company_id
) legacy ON legacy.company_id = company.company_id
SET company.company_logo_path = CASE
    WHEN NULLIF(TRIM(company.company_logo_path), '') IS NULL
      AND legacy.logo_variants = 1
    THEN legacy.legacy_logo_path
    ELSE company.company_logo_path
END;
