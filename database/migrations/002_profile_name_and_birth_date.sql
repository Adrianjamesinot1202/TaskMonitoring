BEGIN;

ALTER TABLE public.dbprofile
    ADD COLUMN IF NOT EXISTS first_name VARCHAR(100),
    ADD COLUMN IF NOT EXISTS middle_name VARCHAR(100),
    ADD COLUMN IF NOT EXISTS last_name VARCHAR(100),
    ADD COLUMN IF NOT EXISTS birth_date DATE,
    ALTER COLUMN full_name TYPE VARCHAR(302);

GRANT UPDATE (first_name, middle_name, last_name, birth_date)
ON public.dbprofile
TO authenticated;

COMMIT;
