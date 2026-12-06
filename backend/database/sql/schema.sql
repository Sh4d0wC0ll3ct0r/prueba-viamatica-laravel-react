--
-- PostgreSQL database dump
--

\restrict KSTkzb1ZQ9aU37WZeXNKHhwt7QFZRKAsfb8CPQHLvqsjO4ugDkoSA5MgBmhl57f

-- Dumped from database version 17.6
-- Dumped by pg_dump version 17.6

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: pg_trgm; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA public;


--
-- Name: EXTENSION pg_trgm; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION pg_trgm IS 'text similarity measurement and index searching based on trigrams';


--
-- Name: fn_generar_mail(character varying, character varying); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_generar_mail(p_base character varying, p_dominio character varying) RETURNS character varying
    LANGUAGE plpgsql
    AS $_$
    DECLARE
        v_dominio VARCHAR := lower(p_dominio);
        v_max     INTEGER;
    BEGIN
        IF p_base IS NULL OR p_base !~ '^[a-z]{1,100}$' THEN
            RAISE EXCEPTION 'Base de correo invalida: %', p_base USING ERRCODE = '22023';
        END IF;

        PERFORM pg_advisory_xact_lock(hashtext('fn_generar_mail:' || p_base));

        IF NOT EXISTS (SELECT 1 FROM usuarios WHERE lower(mail) = p_base || '@' || v_dominio) THEN
            RETURN p_base || '@' || v_dominio;
        END IF;

        SELECT COALESCE(MAX(NULLIF(substr(split_part(lower(mail), '@', 1), length(p_base) + 1), '')::INTEGER), 0)
          INTO v_max
          FROM usuarios
         WHERE lower(mail) LIKE p_base || '%'
           AND split_part(lower(mail), '@', 2) = v_dominio
           AND split_part(lower(mail), '@', 1) ~ ('^' || p_base || '[0-9]*$');

        RETURN p_base || (v_max + 1)::TEXT || '@' || v_dominio;
    END;
    $_$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: auditoria; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.auditoria (
    id bigint NOT NULL,
    id_actor bigint,
    accion character varying(60) NOT NULL,
    entidad character varying(60) NOT NULL,
    entidad_id bigint,
    cambios jsonb,
    ip character varying(45),
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: auditoria_accesos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.auditoria_accesos (
    id bigint NOT NULL,
    id_usuario bigint,
    identificador character varying(120),
    evento character varying(40) NOT NULL,
    resultado character varying(10) NOT NULL,
    ip character varying(45),
    user_agent character varying(255),
    detalle character varying(255),
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT auditoria_accesos_resultado_ck CHECK (((resultado)::text = ANY ((ARRAY['EXITO'::character varying, 'FALLO'::character varying])::text[])))
);


--
-- Name: auditoria_accesos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.auditoria_accesos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: auditoria_accesos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.auditoria_accesos_id_seq OWNED BY public.auditoria_accesos.id;


--
-- Name: auditoria_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.auditoria_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: auditoria_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.auditoria_id_seq OWNED BY public.auditoria.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cargas_masivas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cargas_masivas (
    id bigint NOT NULL,
    id_usuario bigint,
    nombre_archivo character varying(255) NOT NULL,
    hash_archivo character(64) NOT NULL,
    total_filas integer DEFAULT 0 NOT NULL,
    creados integer DEFAULT 0 NOT NULL,
    duplicados integer DEFAULT 0 NOT NULL,
    errores integer DEFAULT 0 NOT NULL,
    detalle jsonb,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: cargas_masivas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cargas_masivas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cargas_masivas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cargas_masivas_id_seq OWNED BY public.cargas_masivas.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: personas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personas (
    id_persona bigint NOT NULL,
    nombres character varying(60) NOT NULL,
    apellidos character varying(60) NOT NULL,
    identificacion character varying(10) NOT NULL,
    fecha_nacimiento date NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    deleted_at timestamp(0) with time zone,
    CONSTRAINT personas_fecha_nacimiento_ck CHECK ((fecha_nacimiento > '1900-01-01'::date)),
    CONSTRAINT personas_identificacion_ck CHECK ((((identificacion)::text ~ '^[0-9]{10}$'::text) AND ((identificacion)::text !~ '([0-9])\1{3}'::text)))
);


--
-- Name: personas_id_persona_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personas_id_persona_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personas_id_persona_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personas_id_persona_seq OWNED BY public.personas.id_persona;


--
-- Name: rol_opciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_opciones (
    id_opcion bigint NOT NULL,
    nombre_opcion character varying(50) NOT NULL,
    ruta character varying(100) NOT NULL,
    icono character varying(50),
    orden smallint DEFAULT '0'::smallint NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: rol_opciones_id_opcion_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rol_opciones_id_opcion_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rol_opciones_id_opcion_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rol_opciones_id_opcion_seq OWNED BY public.rol_opciones.id_opcion;


--
-- Name: rol_rol_opciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_rol_opciones (
    id_rol bigint NOT NULL,
    id_opcion bigint NOT NULL
);


--
-- Name: rol_usuarios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_usuarios (
    id_rol bigint NOT NULL,
    id_usuario bigint NOT NULL
);


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id_rol bigint NOT NULL,
    rol_name character varying(50) NOT NULL,
    descripcion character varying(150),
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: roles_id_rol_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_rol_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_rol_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_rol_seq OWNED BY public.roles.id_rol;


--
-- Name: sesiones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sesiones (
    id_sesion bigint NOT NULL,
    id_usuario bigint NOT NULL,
    token_hash character(64) NOT NULL,
    fecha_ingreso timestamp(0) with time zone NOT NULL,
    ultima_actividad timestamp(0) with time zone NOT NULL,
    expira_en timestamp(0) with time zone NOT NULL,
    fecha_cierre timestamp(0) with time zone,
    motivo_cierre character varying(20),
    ip character varying(45),
    user_agent character varying(255),
    intentos_fallidos_previos smallint DEFAULT '0'::smallint NOT NULL,
    CONSTRAINT sesiones_motivo_cierre_ck CHECK (((motivo_cierre IS NULL) OR ((motivo_cierre)::text = ANY ((ARRAY['LOGOUT'::character varying, 'EXPIRADA'::character varying, 'REVOCADA'::character varying])::text[]))))
);


--
-- Name: sesiones_id_sesion_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sesiones_id_sesion_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sesiones_id_sesion_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sesiones_id_sesion_seq OWNED BY public.sesiones.id_sesion;


--
-- Name: tokens_recuperacion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tokens_recuperacion (
    id bigint NOT NULL,
    id_usuario bigint NOT NULL,
    token_hash character(64) NOT NULL,
    expira_en timestamp(0) with time zone NOT NULL,
    usado_en timestamp(0) with time zone,
    ip character varying(45),
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tokens_recuperacion_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tokens_recuperacion_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tokens_recuperacion_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tokens_recuperacion_id_seq OWNED BY public.tokens_recuperacion.id;


--
-- Name: usuarios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.usuarios (
    id_usuario bigint NOT NULL,
    user_name character varying(20) NOT NULL,
    password character varying(255) NOT NULL,
    mail character varying(120) NOT NULL,
    session_active boolean DEFAULT false NOT NULL,
    id_persona bigint NOT NULL,
    status character varying(20) DEFAULT 'ACTIVO'::character varying NOT NULL,
    failed_attempts smallint DEFAULT '0'::smallint NOT NULL,
    blocked_at timestamp(0) with time zone,
    last_login_at timestamp(0) with time zone,
    password_changed_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    deleted_at timestamp(0) with time zone,
    CONSTRAINT usuarios_status_ck CHECK (((status)::text = ANY ((ARRAY['ACTIVO'::character varying, 'BLOQUEADO'::character varying, 'INACTIVO'::character varying])::text[]))),
    CONSTRAINT usuarios_user_name_ck CHECK (((user_name)::text ~ '^[A-Za-z0-9]{8,20}$'::text))
);


--
-- Name: usuarios_id_usuario_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.usuarios_id_usuario_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: usuarios_id_usuario_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.usuarios_id_usuario_seq OWNED BY public.usuarios.id_usuario;


--
-- Name: auditoria id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria ALTER COLUMN id SET DEFAULT nextval('public.auditoria_id_seq'::regclass);


--
-- Name: auditoria_accesos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria_accesos ALTER COLUMN id SET DEFAULT nextval('public.auditoria_accesos_id_seq'::regclass);


--
-- Name: cargas_masivas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cargas_masivas ALTER COLUMN id SET DEFAULT nextval('public.cargas_masivas_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: personas id_persona; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas ALTER COLUMN id_persona SET DEFAULT nextval('public.personas_id_persona_seq'::regclass);


--
-- Name: rol_opciones id_opcion; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_opciones ALTER COLUMN id_opcion SET DEFAULT nextval('public.rol_opciones_id_opcion_seq'::regclass);


--
-- Name: roles id_rol; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id_rol SET DEFAULT nextval('public.roles_id_rol_seq'::regclass);


--
-- Name: sesiones id_sesion; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sesiones ALTER COLUMN id_sesion SET DEFAULT nextval('public.sesiones_id_sesion_seq'::regclass);


--
-- Name: tokens_recuperacion id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion ALTER COLUMN id SET DEFAULT nextval('public.tokens_recuperacion_id_seq'::regclass);


--
-- Name: usuarios id_usuario; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios ALTER COLUMN id_usuario SET DEFAULT nextval('public.usuarios_id_usuario_seq'::regclass);


--
-- Name: auditoria_accesos auditoria_accesos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria_accesos
    ADD CONSTRAINT auditoria_accesos_pkey PRIMARY KEY (id);


--
-- Name: auditoria auditoria_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria
    ADD CONSTRAINT auditoria_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: cargas_masivas cargas_masivas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cargas_masivas
    ADD CONSTRAINT cargas_masivas_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: personas personas_identificacion_uk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas
    ADD CONSTRAINT personas_identificacion_uk UNIQUE (identificacion);


--
-- Name: personas personas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas
    ADD CONSTRAINT personas_pkey PRIMARY KEY (id_persona);


--
-- Name: rol_opciones rol_opciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_opciones
    ADD CONSTRAINT rol_opciones_pkey PRIMARY KEY (id_opcion);


--
-- Name: rol_opciones rol_opciones_ruta_uk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_opciones
    ADD CONSTRAINT rol_opciones_ruta_uk UNIQUE (ruta);


--
-- Name: rol_rol_opciones rol_rol_opciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_rol_opciones
    ADD CONSTRAINT rol_rol_opciones_pkey PRIMARY KEY (id_rol, id_opcion);


--
-- Name: rol_usuarios rol_usuarios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_usuarios
    ADD CONSTRAINT rol_usuarios_pkey PRIMARY KEY (id_usuario, id_rol);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id_rol);


--
-- Name: roles roles_rol_name_uk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_rol_name_uk UNIQUE (rol_name);


--
-- Name: sesiones sesiones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sesiones
    ADD CONSTRAINT sesiones_pkey PRIMARY KEY (id_sesion);


--
-- Name: sesiones sesiones_token_hash_uk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sesiones
    ADD CONSTRAINT sesiones_token_hash_uk UNIQUE (token_hash);


--
-- Name: tokens_recuperacion tokens_recuperacion_hash_uk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion
    ADD CONSTRAINT tokens_recuperacion_hash_uk UNIQUE (token_hash);


--
-- Name: tokens_recuperacion tokens_recuperacion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion
    ADD CONSTRAINT tokens_recuperacion_pkey PRIMARY KEY (id);


--
-- Name: usuarios usuarios_id_persona_uk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_id_persona_uk UNIQUE (id_persona);


--
-- Name: usuarios usuarios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_pkey PRIMARY KEY (id_usuario);


--
-- Name: auditoria_accesos_fecha_evento_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auditoria_accesos_fecha_evento_idx ON public.auditoria_accesos USING btree (created_at, evento);


--
-- Name: auditoria_accesos_usuario_evento_fecha_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auditoria_accesos_usuario_evento_fecha_idx ON public.auditoria_accesos USING btree (id_usuario, evento, created_at);


--
-- Name: auditoria_actor_fecha_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auditoria_actor_fecha_idx ON public.auditoria USING btree (id_actor, created_at);


--
-- Name: auditoria_entidad_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auditoria_entidad_idx ON public.auditoria USING btree (entidad, entidad_id);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: cargas_masivas_hash_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cargas_masivas_hash_idx ON public.cargas_masivas USING btree (hash_archivo);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: personas_nombre_completo_trgm_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personas_nombre_completo_trgm_idx ON public.personas USING gin (((((nombres)::text || ' '::text) || (apellidos)::text)) public.gin_trgm_ops);


--
-- Name: rol_rol_opciones_id_opcion_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX rol_rol_opciones_id_opcion_index ON public.rol_rol_opciones USING btree (id_opcion);


--
-- Name: rol_usuarios_id_rol_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX rol_usuarios_id_rol_index ON public.rol_usuarios USING btree (id_rol);


--
-- Name: sesiones_una_abierta_uk; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX sesiones_una_abierta_uk ON public.sesiones USING btree (id_usuario) WHERE (fecha_cierre IS NULL);


--
-- Name: sesiones_usuario_ingreso_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sesiones_usuario_ingreso_idx ON public.sesiones USING btree (id_usuario, fecha_ingreso);


--
-- Name: tokens_recuperacion_usuario_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tokens_recuperacion_usuario_idx ON public.tokens_recuperacion USING btree (id_usuario, usado_en);


--
-- Name: usuarios_mail_trgm_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX usuarios_mail_trgm_idx ON public.usuarios USING gin (mail public.gin_trgm_ops);


--
-- Name: usuarios_mail_uk; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX usuarios_mail_uk ON public.usuarios USING btree (lower((mail)::text));


--
-- Name: usuarios_status_created_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX usuarios_status_created_idx ON public.usuarios USING btree (status, created_at);


--
-- Name: usuarios_user_name_trgm_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX usuarios_user_name_trgm_idx ON public.usuarios USING gin (user_name public.gin_trgm_ops);


--
-- Name: usuarios_user_name_uk; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX usuarios_user_name_uk ON public.usuarios USING btree (lower((user_name)::text));


--
-- Name: auditoria_accesos auditoria_accesos_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria_accesos
    ADD CONSTRAINT auditoria_accesos_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario) ON DELETE SET NULL;


--
-- Name: auditoria auditoria_id_actor_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria
    ADD CONSTRAINT auditoria_id_actor_foreign FOREIGN KEY (id_actor) REFERENCES public.usuarios(id_usuario) ON DELETE SET NULL;


--
-- Name: cargas_masivas cargas_masivas_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cargas_masivas
    ADD CONSTRAINT cargas_masivas_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario) ON DELETE SET NULL;


--
-- Name: rol_rol_opciones rol_rol_opciones_id_opcion_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_rol_opciones
    ADD CONSTRAINT rol_rol_opciones_id_opcion_foreign FOREIGN KEY (id_opcion) REFERENCES public.rol_opciones(id_opcion) ON DELETE CASCADE;


--
-- Name: rol_rol_opciones rol_rol_opciones_id_rol_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_rol_opciones
    ADD CONSTRAINT rol_rol_opciones_id_rol_foreign FOREIGN KEY (id_rol) REFERENCES public.roles(id_rol) ON DELETE CASCADE;


--
-- Name: rol_usuarios rol_usuarios_id_rol_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_usuarios
    ADD CONSTRAINT rol_usuarios_id_rol_foreign FOREIGN KEY (id_rol) REFERENCES public.roles(id_rol) ON DELETE RESTRICT;


--
-- Name: rol_usuarios rol_usuarios_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_usuarios
    ADD CONSTRAINT rol_usuarios_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario) ON DELETE CASCADE;


--
-- Name: sesiones sesiones_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sesiones
    ADD CONSTRAINT sesiones_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario) ON DELETE CASCADE;


--
-- Name: tokens_recuperacion tokens_recuperacion_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion
    ADD CONSTRAINT tokens_recuperacion_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario) ON DELETE CASCADE;


--
-- Name: usuarios usuarios_id_persona_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_id_persona_foreign FOREIGN KEY (id_persona) REFERENCES public.personas(id_persona) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict KSTkzb1ZQ9aU37WZeXNKHhwt7QFZRKAsfb8CPQHLvqsjO4ugDkoSA5MgBmhl57f

