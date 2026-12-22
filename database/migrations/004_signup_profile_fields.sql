BEGIN;

CREATE OR REPLACE FUNCTION public.create_user_profile()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_first_name TEXT := NULLIF(LEFT(BTRIM(NEW.raw_user_meta_data ->> 'first_name'), 100), '');
    v_middle_name TEXT := NULLIF(LEFT(BTRIM(NEW.raw_user_meta_data ->> 'middle_name'), 100), '');
    v_last_name TEXT := NULLIF(LEFT(BTRIM(NEW.raw_user_meta_data ->> 'last_name'), 100), '');
    v_username TEXT := NULLIF(LEFT(BTRIM(NEW.raw_user_meta_data ->> 'username'), 30), '');
    v_full_name TEXT;
    v_birth_date DATE;
    v_birth_text TEXT := NEW.raw_user_meta_data ->> 'birth_date';
BEGIN
    v_full_name := NULLIF(CONCAT_WS(' ', v_first_name, v_middle_name, v_last_name), '');
    IF v_full_name IS NULL THEN
        v_full_name := NULLIF(LEFT(BTRIM(NEW.raw_user_meta_data ->> 'full_name'), 302), '');
    END IF;

    IF v_birth_text ~ '^\d{4}-\d{2}-\d{2}$' THEN
        BEGIN
            v_birth_date := v_birth_text::DATE;
            IF v_birth_date > (NOW() AT TIME ZONE 'Asia/Manila')::DATE THEN
                v_birth_date := NULL;
            END IF;
        EXCEPTION WHEN datetime_field_overflow OR invalid_datetime_format THEN
            v_birth_date := NULL;
        END;
    END IF;

    INSERT INTO public.dbprofile (user_id, full_name, first_name, middle_name, last_name, username, birth_date)
    VALUES (NEW.id, v_full_name, v_first_name, v_middle_name, v_last_name, v_username, v_birth_date)
    ON CONFLICT (user_id) DO NOTHING;
    RETURN NEW;
END;
$$;

COMMIT;
