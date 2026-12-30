CREATE TABLE public.system_events (
    id bigserial PRIMARY KEY,
    occurred_at timestamptz NOT NULL,
    request_id uuid,
    actor_id bigint,
    db_role text NOT NULL,
    source text NOT NULL,
    event text NOT NULL,
    object_type text NOT NULL,
    object_id text,
    result text NOT NULL CHECK (result IN ('ok','denied','failed')),
    reason text,
    details jsonb NOT NULL CHECK (jsonb_typeof(details)='object'),
    prev_hash text NOT NULL,
    event_hash text NOT NULL CHECK (length(event_hash)=64)
);
CREATE INDEX system_events_object ON public.system_events (object_type, object_id, id);
CREATE INDEX system_events_request ON public.system_events (request_id,id) WHERE request_id IS NOT NULL;
CREATE INDEX system_events_actor ON public.system_events (actor_id,id) WHERE actor_id IS NOT NULL;
CREATE INDEX system_events_review ON public.system_events (reason,id) WHERE reason IS NOT NULL;
CREATE INDEX system_events_event ON public.system_events (event,id);

CREATE OR REPLACE FUNCTION public.tayka_immutable() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'El historial de eventos es inmutable';
END;
$$;

CREATE TRIGGER tayka_immutable BEFORE UPDATE OR DELETE OR TRUNCATE ON public.system_events
    FOR EACH STATEMENT EXECUTE FUNCTION public.tayka_immutable();

-- El bloqueo se toma antes de elegir el siguiente número. Las secuencias admiten
-- huecos por rollback, por lo que la referencia fiable es la huella anterior.
CREATE OR REPLACE FUNCTION public.tayka_append_event(
    operation text, entity text, reference text, outcome text, flag text, payload jsonb
) RETURNS bigint
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp SET timezone = 'UTC' AS $$
DECLARE
    entry public.system_events%ROWTYPE;
BEGIN
    PERFORM pg_advisory_xact_lock(79463412, 1);
    entry.id := nextval('public.system_events_id_seq');
    entry.occurred_at := clock_timestamp();
    entry.request_id := nullif(current_setting('tayka.request_id',true),'')::uuid;
    entry.source := CASE WHEN entry.request_id IS NOT NULL
        THEN coalesce(nullif(current_setting('tayka.source',true),''),'database') ELSE 'database' END;
    IF entry.source <> 'database' THEN
        entry.actor_id := nullif(current_setting('tayka.actor_id',true),'')::bigint;
    END IF;
    entry.db_role := session_user;
    entry.event := operation;
    entry.object_type := entity;
    entry.object_id := reference;
    entry.result := outcome;
    entry.reason := coalesce(flag, CASE WHEN entry.source='database' THEN 'unattributed_change' END);
    entry.details := CASE WHEN payload IS NULL OR payload='[]'::jsonb THEN '{}'::jsonb ELSE payload END;
    entry.prev_hash := coalesce((SELECT event_hash FROM public.system_events ORDER BY id DESC LIMIT 1), repeat('0',64));
    entry.event_hash := encode(sha256(convert_to((to_jsonb(entry)-'event_hash')::text,'UTF8')),'hex');
    INSERT INTO public.system_events SELECT entry.*;
    RETURN entry.id;
END;
$$;

-- Solo estados y magnitudes acotados. Cualquier campo nuevo se oculta por defecto.
CREATE OR REPLACE FUNCTION public.tayka_safe_value(table_name text, column_name text, val jsonb) RETURNS boolean
LANGUAGE sql IMMUTABLE SET search_path = pg_catalog AS $$
    SELECT CASE
        WHEN column_name IN ('id','company_id','progress','score','probability','impact','likelihood',
           'inherent_score','residual_score','current_level','target_level','projected_level','number',
           'version_id','profile_id','profile_version_id','control_id','model_id','permission_id',
           'role_id','user_id','owner_id','owner_position_id','resource_id','position_id','decision_id',
           'audit_id','requested_by','decided_by','closed_by','action_id','risk_id','document_id','session_version')
            THEN val IS NULL OR val='null'::jsonb OR jsonb_typeof(val)='number'
        WHEN column_name IN ('active','enabled','applicable','verified','implemented','released','approved')
            THEN val IS NULL OR val='null'::jsonb OR jsonb_typeof(val)='boolean'
        -- Una columna homónima de otro módulo puede contener texto privado.
        WHEN (table_name='privilege_requests' AND column_name IN ('scope_kind','scope_type','permission_code','resource','action'))
          OR (table_name='permission_profile_items' AND column_name='code')
          OR (column_name='status' AND table_name IN ('change_requests','committee_topics','document_issues',
              'document_versions','evidence_requests','findings','incidents','intake_sources','legal_obligations',
              'permission_profile_versions','privilege_requests','risk_decisions'))
            THEN val IS NULL OR val='null'::jsonb OR (val #>> '{}') ~ '^[a-zA-Z][a-zA-Z0-9._-]{0,60}$'
        WHEN table_name='audit_events' AND column_name='result'
            THEN val IS NULL OR val='null'::jsonb OR (val #>> '{}') IN ('ok','denied','failed')
        WHEN column_name IN ('starts_at','ends_at','due_on','revoked_at','replaced_at','granted_at','closed_at',
            'valid_from','valid_until','starts_on','ends_on','expires_at','deleted_at')
            THEN val IS NULL OR val='null'::jsonb OR (val #>> '{}') ~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}([T ][0-9:+.-]+)?$'
        ELSE false END;
$$;

CREATE OR REPLACE FUNCTION public.tayka_capture_change() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp SET timezone = 'UTC' AS $$
DECLARE
    prior jsonb := '{}'::jsonb;
    current_row jsonb := '{}'::jsonb;
    item jsonb;
    ref text;
    diff jsonb;
    flag text;
    payload jsonb;
BEGIN
    IF TG_OP IN ('UPDATE','DELETE') THEN prior := to_jsonb(OLD); END IF;
    IF TG_OP IN ('INSERT','UPDATE') THEN current_row := to_jsonb(NEW); END IF;
    IF TG_OP='UPDATE' AND prior=current_row THEN RETURN NULL; END IF;
    item := CASE WHEN TG_OP='DELETE' THEN prior ELSE current_row END;
    IF jsonb_typeof(item->'id')='number' THEN
        ref := item->>'id';
    ELSE
        -- Las claves de algunos tokens son cadenas. Nunca se copian en el identificador.
        SELECT string_agg(key || '=' || value::text, ',' ORDER BY key) INTO ref
        FROM jsonb_each(item) WHERE key LIKE '%\_id' AND jsonb_typeof(value)='number';
    END IF;
    SELECT jsonb_object_agg(field,
        CASE WHEN public.tayka_safe_value(TG_TABLE_NAME,field,prior->field) AND public.tayka_safe_value(TG_TABLE_NAME,field,current_row->field)
          THEN jsonb_build_object('before',prior->field,'after',current_row->field)
          ELSE '{"redacted":true}'::jsonb END)
    INTO diff FROM jsonb_object_keys(prior || current_row) AS keys(field)
    WHERE prior->field IS DISTINCT FROM current_row->field;

    payload := jsonb_build_object('changes',coalesce(diff,'{}'::jsonb));
    IF TG_TABLE_NAME='audit_events' THEN
        IF TG_OP <> 'INSERT' THEN flag := 'audit_mutation'; END IF;
        IF item->>'event' ~ '^[a-zA-Z][a-zA-Z0-9._-]{0,100}$' THEN
            payload := payload || jsonb_build_object('operation',item->>'event');
        END IF;
    ELSIF TG_TABLE_NAME IN ('model_has_roles','model_has_permissions','role_has_permissions','permissions','roles',
          'permission_profiles','permission_profile_items','permission_profile_versions','privilege_requests',
          'audit_readers','substitutions') THEN
        flag := 'privilege_change';
    ELSIF TG_OP='TRUNCATE' THEN
        flag := 'table_truncated';
    END IF;
    PERFORM public.tayka_append_event('data.' || lower(TG_OP), TG_TABLE_NAME, ref, 'ok', flag, payload);
    RETURN NULL;
END;
$$;
REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON public.system_events FROM PUBLIC;

REVOKE EXECUTE ON FUNCTION public.tayka_append_event(text,text,text,text,text,jsonb) FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION public.tayka_capture_change() FROM PUBLIC;
