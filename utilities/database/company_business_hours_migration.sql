ALTER TABLE companies
    ADD COLUMN company_business_hours varchar(255) DEFAULT NULL
    AFTER company_address;

UPDATE companies company
JOIN (
    SELECT
        department.company_id,
        MIN(NULLIF(TRIM(details.business_address), '')) AS legacy_address,
        COUNT(DISTINCT NULLIF(TRIM(details.business_address), '')) AS address_variants,
        MIN(NULLIF(TRIM(details.business_hours), '')) AS legacy_business_hours,
        COUNT(DISTINCT NULLIF(TRIM(details.business_hours), '')) AS business_hours_variants
    FROM departments department
    JOIN supervisors supervisor ON supervisor.department_id = department.department_id
    JOIN users partner ON partner.user_id = supervisor.user_id
    LEFT JOIN io_user_details details ON details.user_id = partner.user_id
    WHERE partner.user_role = 'supervisor'
      AND COALESCE(partner.user_is_archived, 0) = 0
    GROUP BY department.company_id
) legacy ON legacy.company_id = company.company_id
SET company.company_address = CASE
        WHEN NULLIF(TRIM(company.company_address), '') IS NULL
          AND legacy.address_variants = 1
        THEN legacy.legacy_address
        ELSE company.company_address
    END,
    company.company_business_hours = CASE
        WHEN NULLIF(TRIM(company.company_business_hours), '') IS NULL
          AND legacy.business_hours_variants = 1
        THEN legacy.legacy_business_hours
        ELSE company.company_business_hours
    END;
