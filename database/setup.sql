-- ============================================================================
-- University Attendance Management System (UAMS) - PostgreSQL setup script
-- ============================================================================
-- Full schema + demo seed data (24 students, 5 lecturers, 5 subjects, etc.).
-- Generated from the Laravel migrations and DatabaseSeeder.
--
-- HOW TO USE IN pgAdmin:
--   1. Create/select the target database (recommended: create database "uams",
--      or use the existing "testdb" database).
--   2. Open Query Tool on that database.
--   3. Open this file and click Execute (F5).
--
-- WARNING: running this script resets the UAMS tables listed below in schema
-- public. Other non-UAMS tables in the database are not touched.
-- Compatible with PostgreSQL 12+.
-- ============================================================================

BEGIN;

DROP TABLE IF EXISTS
    public.academic_years,
    public.attendance_audit_logs,
    public.attendances,
    public.backup_runs,
    public.cache,
    public.cache_locks,
    public.checkin_requests,
    public.checkin_sessions,
    public.classes,
    public.failed_jobs,
    public.job_batches,
    public.jobs,
    public.lecturers,
    public.majors,
    public.migrations,
    public.password_reset_tokens,
    public.semesters,
    public.sessions,
    public.students,
    public.subject_assignments,
    public.subjects,
    public.users
CASCADE;

-- Schema and seed data -------------------------------------------------------


SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: academic_years; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.academic_years (
    id bigint NOT NULL,
    major_id bigint NOT NULL,
    label character varying(64) NOT NULL,
    start_date date,
    end_date date,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: academic_years_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.academic_years_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: academic_years_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.academic_years_id_seq OWNED BY public.academic_years.id;


--
-- Name: attendance_audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.attendance_audit_logs (
    id bigint NOT NULL,
    attendance_id bigint NOT NULL,
    action character varying(16) NOT NULL,
    old_status character varying(16),
    new_status character varying(16),
    old_notes text,
    new_notes text,
    changed_by bigint,
    reason text,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: attendance_audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.attendance_audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: attendance_audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.attendance_audit_logs_id_seq OWNED BY public.attendance_audit_logs.id;


--
-- Name: attendances; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.attendances (
    id bigint NOT NULL,
    major_id bigint NOT NULL,
    academic_year_id bigint NOT NULL,
    semester_id bigint NOT NULL,
    class_id bigint NOT NULL,
    subject_id bigint NOT NULL,
    lecturer_id bigint NOT NULL,
    assignment_id bigint NOT NULL,
    student_id bigint NOT NULL,
    attendance_date date NOT NULL,
    session character varying(64) DEFAULT 'Regular'::character varying NOT NULL,
    status character varying(16) NOT NULL,
    notes text,
    recorded_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: attendances_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.attendances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: attendances_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.attendances_id_seq OWNED BY public.attendances.id;


--
-- Name: backup_runs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.backup_runs (
    id bigint NOT NULL,
    filename character varying(255) NOT NULL,
    size_bytes bigint DEFAULT '0'::bigint NOT NULL,
    tables_count integer DEFAULT 0 NOT NULL,
    rows_count integer DEFAULT 0 NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: backup_runs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.backup_runs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: backup_runs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.backup_runs_id_seq OWNED BY public.backup_runs.id;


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
-- Name: checkin_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.checkin_requests (
    id bigint NOT NULL,
    checkin_session_id bigint NOT NULL,
    assignment_id bigint NOT NULL,
    student_id bigint NOT NULL,
    status character varying(16) DEFAULT 'Pending'::character varying NOT NULL,
    requested_at timestamp(0) without time zone NOT NULL,
    decided_by bigint,
    decided_at timestamp(0) without time zone,
    attendance_id bigint,
    note text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: checkin_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.checkin_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: checkin_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.checkin_requests_id_seq OWNED BY public.checkin_requests.id;


--
-- Name: checkin_sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.checkin_sessions (
    id bigint NOT NULL,
    assignment_id bigint NOT NULL,
    major_id bigint NOT NULL,
    academic_year_id bigint NOT NULL,
    semester_id bigint NOT NULL,
    class_id bigint NOT NULL,
    subject_id bigint NOT NULL,
    lecturer_id bigint NOT NULL,
    attendance_date date NOT NULL,
    session character varying(64) DEFAULT 'Regular'::character varying NOT NULL,
    token character varying(128) NOT NULL,
    code character varying(16) NOT NULL,
    status character varying(16) DEFAULT 'Open'::character varying NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL,
    created_by bigint,
    closed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: checkin_sessions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.checkin_sessions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: checkin_sessions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.checkin_sessions_id_seq OWNED BY public.checkin_sessions.id;


--
-- Name: classes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.classes (
    id bigint NOT NULL,
    major_id bigint NOT NULL,
    academic_year_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: classes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.classes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: classes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.classes_id_seq OWNED BY public.classes.id;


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
-- Name: lecturers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lecturers (
    id bigint NOT NULL,
    full_name character varying(255) NOT NULL,
    gender character varying(16),
    email character varying(255),
    phone character varying(64),
    title character varying(128),
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: lecturers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lecturers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lecturers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lecturers_id_seq OWNED BY public.lecturers.id;


--
-- Name: majors; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.majors (
    id bigint NOT NULL,
    code character varying(64) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: majors_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.majors_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: majors_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.majors_id_seq OWNED BY public.majors.id;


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
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: semesters; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.semesters (
    id bigint NOT NULL,
    academic_year_id bigint NOT NULL,
    major_id bigint NOT NULL,
    name character varying(64) NOT NULL,
    start_date date,
    end_date date,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: semesters_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.semesters_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: semesters_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.semesters_id_seq OWNED BY public.semesters.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: students; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.students (
    id bigint NOT NULL,
    code character varying(64) NOT NULL,
    full_name character varying(255) NOT NULL,
    gender character varying(16),
    email character varying(255),
    phone character varying(64),
    class_id bigint NOT NULL,
    major_id bigint NOT NULL,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: students_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.students_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: students_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.students_id_seq OWNED BY public.students.id;


--
-- Name: subject_assignments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.subject_assignments (
    id bigint NOT NULL,
    major_id bigint NOT NULL,
    academic_year_id bigint NOT NULL,
    semester_id bigint NOT NULL,
    class_id bigint NOT NULL,
    subject_id bigint NOT NULL,
    lecturer_id bigint NOT NULL,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: subject_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.subject_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: subject_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.subject_assignments_id_seq OWNED BY public.subject_assignments.id;


--
-- Name: subjects; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.subjects (
    id bigint NOT NULL,
    code character varying(64) NOT NULL,
    name character varying(255) NOT NULL,
    credits smallint,
    major_id bigint NOT NULL,
    active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: subjects_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.subjects_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: subjects_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.subjects_id_seq OWNED BY public.subjects.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    username character varying(64) NOT NULL,
    password character varying(255) NOT NULL,
    role character varying(16) DEFAULT 'Student'::character varying NOT NULL,
    lecturer_id bigint,
    student_id bigint,
    full_name character varying(255),
    email character varying(255),
    active boolean DEFAULT true NOT NULL,
    last_login_at timestamp(0) without time zone,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: academic_years id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.academic_years ALTER COLUMN id SET DEFAULT nextval('public.academic_years_id_seq'::regclass);


--
-- Name: attendance_audit_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendance_audit_logs ALTER COLUMN id SET DEFAULT nextval('public.attendance_audit_logs_id_seq'::regclass);


--
-- Name: attendances id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances ALTER COLUMN id SET DEFAULT nextval('public.attendances_id_seq'::regclass);


--
-- Name: backup_runs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.backup_runs ALTER COLUMN id SET DEFAULT nextval('public.backup_runs_id_seq'::regclass);


--
-- Name: checkin_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests ALTER COLUMN id SET DEFAULT nextval('public.checkin_requests_id_seq'::regclass);


--
-- Name: checkin_sessions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions ALTER COLUMN id SET DEFAULT nextval('public.checkin_sessions_id_seq'::regclass);


--
-- Name: classes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classes ALTER COLUMN id SET DEFAULT nextval('public.classes_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: lecturers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturers ALTER COLUMN id SET DEFAULT nextval('public.lecturers_id_seq'::regclass);


--
-- Name: majors id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.majors ALTER COLUMN id SET DEFAULT nextval('public.majors_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: semesters id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.semesters ALTER COLUMN id SET DEFAULT nextval('public.semesters_id_seq'::regclass);


--
-- Name: students id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.students ALTER COLUMN id SET DEFAULT nextval('public.students_id_seq'::regclass);


--
-- Name: subject_assignments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments ALTER COLUMN id SET DEFAULT nextval('public.subject_assignments_id_seq'::regclass);


--
-- Name: subjects id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects ALTER COLUMN id SET DEFAULT nextval('public.subjects_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: academic_years; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.academic_years (id, major_id, label, start_date, end_date, active, created_at, updated_at) VALUES (1, 1, '2025-2026', '2025-09-01', '2026-08-31', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: attendance_audit_logs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: attendances; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: backup_runs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: checkin_requests; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: checkin_sessions; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: classes; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.classes (id, major_id, academic_year_id, name, description, active, created_at, updated_at) VALUES (1, 1, 1, 'NE Year 2 - Group A', 'Network Engineering, Year 2, Group A', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.classes (id, major_id, academic_year_id, name, description, active, created_at, updated_at) VALUES (2, 1, 1, 'NE Year 3 - Group A', 'Network Engineering, Generation 20, Bachelor, Year 3, Group A', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: lecturers; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.lecturers (id, full_name, gender, email, phone, title, active, created_at, updated_at) VALUES (1, 'KANN SAMBATH', 'Male', 'kann.sambath@university.edu', NULL, 'Lecturer', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.lecturers (id, full_name, gender, email, phone, title, active, created_at, updated_at) VALUES (2, 'THAI MENGHAK', 'Male', 'thai.menghak@university.edu', NULL, 'Lecturer', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.lecturers (id, full_name, gender, email, phone, title, active, created_at, updated_at) VALUES (3, 'CHEA LIDA', 'Female', 'chea.lida@university.edu', NULL, 'Lecturer', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.lecturers (id, full_name, gender, email, phone, title, active, created_at, updated_at) VALUES (4, 'CHAN SOKHEANG', 'Male', 'chan.sokheang@university.edu', NULL, 'Lecturer', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.lecturers (id, full_name, gender, email, phone, title, active, created_at, updated_at) VALUES (5, 'MAO DA', 'Male', 'mao.da@university.edu', NULL, 'Lecturer', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: majors; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.majors (id, code, name, description, active, created_at, updated_at) VALUES (1, 'NE', 'Network Engineering', 'Network Engineering major', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.migrations (id, migration, batch) VALUES (1, '0001_01_01_000001_create_cache_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (2, '0001_01_01_000002_create_jobs_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (3, '2026_01_01_000001_create_academic_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (4, '2026_01_01_000002_create_users_and_sessions_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (5, '2026_01_01_000003_create_attendance_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (6, '2026_01_01_000004_create_checkin_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (7, '2026_01_01_000005_create_backup_runs_table', 1);


--
-- Data for Name: password_reset_tokens; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: semesters; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.semesters (id, academic_year_id, major_id, name, start_date, end_date, active, created_at, updated_at) VALUES (1, 1, 1, 'Semester 1', '2025-09-01', '2026-01-31', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.semesters (id, academic_year_id, major_id, name, start_date, end_date, active, created_at, updated_at) VALUES (2, 1, 1, 'Semester 2', '2026-02-01', '2026-08-31', true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: students; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (1, 'NPIC25573', 'YANN SOKHENG', 'Male', NULL, '965675227', 2, 1, true, '2026-12-18 19:15:13', '2026-12-18 19:15:13');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (2, 'G20-02', 'KONG NATHEANG', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:14', '2026-12-18 19:15:14');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (3, 'G20-03', 'NON SAVAN', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:14', '2026-12-18 19:15:14');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (4, 'G20-04', 'PHEAROM KIMHEANG', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:15', '2026-12-18 19:15:15');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (5, 'NPIC25533', 'DA MALIN', 'Female', NULL, NULL, 2, 1, true, '2026-12-18 19:15:16', '2026-12-18 19:15:16');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (6, 'NPIC25092', 'PIN SOCHEATA', 'Female', NULL, '86863279', 2, 1, true, '2026-12-18 19:15:17', '2026-12-18 19:15:17');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (7, 'G20-07', 'KHIM VANSAK', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:17', '2026-12-18 19:15:17');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (8, 'G20-08', 'KEO PICHCHANUDOM', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:18', '2026-12-18 19:15:18');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (9, 'NPIC25248', 'NGORN SEREYMONGKOL', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:19', '2026-12-18 19:15:19');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (10, 'G20-10', 'CHHOM KAKRONA', 'Male', NULL, '86646595', 2, 1, true, '2026-12-18 19:15:20', '2026-12-18 19:15:20');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (11, 'G20-11', 'HIN BUNNAK', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:20', '2026-12-18 19:15:20');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (12, 'G20-12', 'SMOEUNG TONGSER', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:21', '2026-12-18 19:15:21');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (13, 'G20-13', 'SAK DAROU', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:22', '2026-12-18 19:15:22');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (14, 'G20-14', 'SOEM SOKMENG', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:22', '2026-12-18 19:15:22');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (15, 'G20-15', 'SOEUN RAKSMEY', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:23', '2026-12-18 19:15:23');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (16, 'G20-16', 'SAMBATH DEVID', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:24', '2026-12-18 19:15:24');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (17, 'G20-17', 'PHUONG VEASNA', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:24', '2026-12-18 19:15:24');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (18, 'G20-18', 'CHHAN TOLA', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:25', '2026-12-18 19:15:25');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (19, 'G20-19', 'VONG SOVANNAPOL', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:26', '2026-12-18 19:15:26');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (20, 'G20-20', 'HOUR SEAKLEANG', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:27', '2026-12-18 19:15:27');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (21, 'NPIC202008', 'LOCH SOVUTHAPANHA', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:28', '2026-12-18 19:15:28');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (22, 'NPIC25572', 'MAB SREYNETH', 'Female', NULL, NULL, 2, 1, true, '2026-12-18 19:15:28', '2026-12-18 19:15:28');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (23, 'G20-23', 'YIM KOSAL', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:29', '2026-12-18 19:15:29');
INSERT INTO public.students (id, code, full_name, gender, email, phone, class_id, major_id, active, created_at, updated_at) VALUES (24, 'G20-24', 'LY LINCOLN', 'Male', NULL, NULL, 2, 1, true, '2026-12-18 19:15:30', '2026-12-18 19:15:30');


--
-- Data for Name: subject_assignments; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.subject_assignments (id, major_id, academic_year_id, semester_id, class_id, subject_id, lecturer_id, active, created_at, updated_at) VALUES (1, 1, 1, 1, 2, 1, 1, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subject_assignments (id, major_id, academic_year_id, semester_id, class_id, subject_id, lecturer_id, active, created_at, updated_at) VALUES (2, 1, 1, 1, 2, 2, 2, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subject_assignments (id, major_id, academic_year_id, semester_id, class_id, subject_id, lecturer_id, active, created_at, updated_at) VALUES (3, 1, 1, 1, 2, 3, 3, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subject_assignments (id, major_id, academic_year_id, semester_id, class_id, subject_id, lecturer_id, active, created_at, updated_at) VALUES (4, 1, 1, 1, 2, 4, 4, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subject_assignments (id, major_id, academic_year_id, semester_id, class_id, subject_id, lecturer_id, active, created_at, updated_at) VALUES (5, 1, 1, 1, 2, 5, 5, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: subjects; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.subjects (id, code, name, credits, major_id, active, created_at, updated_at) VALUES (1, 'NE301', 'Routing Protocols and Switching 1', 3, 1, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subjects (id, code, name, credits, major_id, active, created_at, updated_at) VALUES (2, 'NE302', 'Fiber Optic Technology', 3, 1, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subjects (id, code, name, credits, major_id, active, created_at, updated_at) VALUES (3, 'NE303', 'Data Analytics', 3, 1, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subjects (id, code, name, credits, major_id, active, created_at, updated_at) VALUES (4, 'NE304', 'Cloud Computing', 3, 1, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');
INSERT INTO public.subjects (id, code, name, credits, major_id, active, created_at, updated_at) VALUES (5, 'NE305', 'OS Essentials', 3, 1, true, '2026-12-18 19:15:06', '2026-12-18 19:15:06');


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (1, 'admin', '$2y$12$SWjQXbTcxkJPiww1xYL/xu8ObZ7P0uyZgFuVvm7CetS/.9V8YLbT6', 'Admin', NULL, NULL, 'System Administrator', 'admin@university.edu', true, NULL, NULL, '2026-12-18 19:15:07', '2026-12-18 19:15:07');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (2, 'kann.sambath', '$2y$12$sxFdK8Zi30xFLccNwYozkeJjkv7FQg/8hq6WQwiD4kzzVqxdzDy9u', 'Lecturer', 1, NULL, 'KANN SAMBATH', 'kann.sambath@university.edu', true, NULL, NULL, '2026-12-18 19:15:08', '2026-12-18 19:15:08');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (3, 'thai.menghak', '$2y$12$NENnylyfXCZaj3Rb2KocKeg/H4RUoknk.sYVpMYhPqzMRdrKcsw/K', 'Lecturer', 2, NULL, 'THAI MENGHAK', 'thai.menghak@university.edu', true, NULL, NULL, '2026-12-18 19:15:09', '2026-12-18 19:15:09');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (4, 'chea.lida', '$2y$12$3u7ITJNO4kH9u7hIeHngQume/50ZxaWsi1cmcp6qu/MY6v9My6WyO', 'Lecturer', 3, NULL, 'CHEA LIDA', 'chea.lida@university.edu', true, NULL, NULL, '2026-12-18 19:15:10', '2026-12-18 19:15:10');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (5, 'chan.sokheang', '$2y$12$GvHQAGZYewn1T7rASspDy.Wn3NEgfOsIKDlLGZkeWZbKj6gmfLxtm', 'Lecturer', 4, NULL, 'CHAN SOKHEANG', 'chan.sokheang@university.edu', true, NULL, NULL, '2026-12-18 19:15:12', '2026-12-18 19:15:12');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (6, 'mao.da', '$2y$12$Hwndi.ughHM7dgct6hXxUu2tpPZqM0xLsAnsvvozOLSKXa.yRgZ4S', 'Lecturer', 5, NULL, 'MAO DA', 'mao.da@university.edu', true, NULL, NULL, '2026-12-18 19:15:13', '2026-12-18 19:15:13');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (7, 'npic25573', '$2y$12$a6gXq9rmUwxKQSTivCt9GOeLzdsTnzzUGndvzZnJnxhIXXaHFV/nK', 'Student', NULL, 1, 'YANN SOKHENG', NULL, true, NULL, NULL, '2026-12-18 19:15:13', '2026-12-18 19:15:13');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (8, 'g20-02', '$2y$12$vIiOaUY6sJyKAjlOLzHpweJIF2hAuha/LEMJZ51hHzkdd429cNnZK', 'Student', NULL, 2, 'KONG NATHEANG', NULL, true, NULL, NULL, '2026-12-18 19:15:14', '2026-12-18 19:15:14');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (9, 'g20-03', '$2y$12$ysLslz.gMlQeI.1qd/sl1OjqKn5F6Ng0l/mlzOFZYl/kK2sQYNOYu', 'Student', NULL, 3, 'NON SAVAN', NULL, true, NULL, NULL, '2026-12-18 19:15:15', '2026-12-18 19:15:15');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (10, 'g20-04', '$2y$12$U1Hie804wpragT1BlkjxBOA03uSiFKIgqQTDV/qPiMxWzOFFdtEAu', 'Student', NULL, 4, 'PHEAROM KIMHEANG', NULL, true, NULL, NULL, '2026-12-18 19:15:16', '2026-12-18 19:15:16');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (11, 'npic25533', '$2y$12$n/LJKFSDqxjSRkvuwa1XSu8Qc8O3Pifj7QEFQEWkAKNfm7AtP/Reu', 'Student', NULL, 5, 'DA MALIN', NULL, true, NULL, NULL, '2026-12-18 19:15:17', '2026-12-18 19:15:17');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (12, 'npic25092', '$2y$12$PjrY1UIo/ZCOqLZytSI4J.14Sj.j7NR3rZv7Zr2EBaWFQFPifXsai', 'Student', NULL, 6, 'PIN SOCHEATA', NULL, true, NULL, NULL, '2026-12-18 19:15:17', '2026-12-18 19:15:17');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (13, 'g20-07', '$2y$12$r5I8wFT3ZkenpkycqXtOVen19uNutoMagFurdPLW5ff0TgZh1mL.O', 'Student', NULL, 7, 'KHIM VANSAK', NULL, true, NULL, NULL, '2026-12-18 19:15:18', '2026-12-18 19:15:18');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (14, 'g20-08', '$2y$12$xqUt480NrOm0huKbRjgRBuT09g7u.6CDOrLeumfIjWGlAv12TnPKu', 'Student', NULL, 8, 'KEO PICHCHANUDOM', NULL, true, NULL, NULL, '2026-12-18 19:15:19', '2026-12-18 19:15:19');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (15, 'npic25248', '$2y$12$9TtcFdAtBOvSBmVF2FfWQ.KFpIw.8eDxRNrsuiIm7hrQZ3JW9pez2', 'Student', NULL, 9, 'NGORN SEREYMONGKOL', NULL, true, NULL, NULL, '2026-12-18 19:15:20', '2026-12-18 19:15:20');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (16, 'g20-10', '$2y$12$wJi3dRieMJuX00XPYeQ4me69IRYw01TDl.28aQkK2KHm87GlOmniG', 'Student', NULL, 10, 'CHHOM KAKRONA', NULL, true, NULL, NULL, '2026-12-18 19:15:20', '2026-12-18 19:15:20');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (17, 'g20-11', '$2y$12$1.oUhXN72mY7LLNQiiTR3uEE5c3uhXuzUPd45.Mr8C65g/5fWH6/O', 'Student', NULL, 11, 'HIN BUNNAK', NULL, true, NULL, NULL, '2026-12-18 19:15:21', '2026-12-18 19:15:21');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (18, 'g20-12', '$2y$12$8hEtZQYVU0JVNATS9LSk5uRclsJXPAdJvb6eVYIDI/HWfPghPeh2e', 'Student', NULL, 12, 'SMOEUNG TONGSER', NULL, true, NULL, NULL, '2026-12-18 19:15:22', '2026-12-18 19:15:22');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (19, 'g20-13', '$2y$12$7KIdDJKCF6nN3kMOAPfjPu8l3DZA6NrILqbLFklLldbzcb1OyWOK2', 'Student', NULL, 13, 'SAK DAROU', NULL, true, NULL, NULL, '2026-12-18 19:15:22', '2026-12-18 19:15:22');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (20, 'g20-14', '$2y$12$LWLY4rTwd7/uDjb2UkNGjewgMzSRBA/tQ/X6O6LZ7CpPN1ukvz6We', 'Student', NULL, 14, 'SOEM SOKMENG', NULL, true, NULL, NULL, '2026-12-18 19:15:23', '2026-12-18 19:15:23');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (21, 'g20-15', '$2y$12$K1fy47KVFeSkgo8er/4I3OcszOqCpLV.OoGu3ei095AXf9YVgM6EC', 'Student', NULL, 15, 'SOEUN RAKSMEY', NULL, true, NULL, NULL, '2026-12-18 19:15:24', '2026-12-18 19:15:24');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (22, 'g20-16', '$2y$12$lGS7yjqw4n/39kHwIuLoS.kUgLhlMWuk7jo4BuaKCKC44sWhYOeZO', 'Student', NULL, 16, 'SAMBATH DEVID', NULL, true, NULL, NULL, '2026-12-18 19:15:24', '2026-12-18 19:15:24');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (23, 'g20-17', '$2y$12$X2TSjG3hpM8LVyr6x/7wlOvRbYhamEC2p6EwlDvZ5UtV2y55R/W3K', 'Student', NULL, 17, 'PHUONG VEASNA', NULL, true, NULL, NULL, '2026-12-18 19:15:25', '2026-12-18 19:15:25');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (24, 'g20-18', '$2y$12$zKfz728bi/L1V2sD97Spp.wSAneVO.iszhBib6C9VXwUEDjBNBR9G', 'Student', NULL, 18, 'CHHAN TOLA', NULL, true, NULL, NULL, '2026-12-18 19:15:26', '2026-12-18 19:15:26');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (25, 'g20-19', '$2y$12$lP1M1N.srcUN8FLskadcvumHhq6L5d0s86rIHu13kKpsNgL/FOnuC', 'Student', NULL, 19, 'VONG SOVANNAPOL', NULL, true, NULL, NULL, '2026-12-18 19:15:27', '2026-12-18 19:15:27');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (26, 'g20-20', '$2y$12$bvLnxzt1i53uZm41MZhMGepqLGr5XA1Sj.P/R1dgVmWbhDOTsoPIa', 'Student', NULL, 20, 'HOUR SEAKLEANG', NULL, true, NULL, NULL, '2026-12-18 19:15:28', '2026-12-18 19:15:28');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (27, 'npic202008', '$2y$12$lWudUWr3YmOBQyi3jCRZCuO0YEDmueSFzF7Y3XcYCo5ozQoX8ujuC', 'Student', NULL, 21, 'LOCH SOVUTHAPANHA', NULL, true, NULL, NULL, '2026-12-18 19:15:28', '2026-12-18 19:15:28');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (28, 'npic25572', '$2y$12$B670EhbmO8dbWYF39rzJ0eQwSOwSo3j8izd/2RubYdPMqREeH5pwa', 'Student', NULL, 22, 'MAB SREYNETH', NULL, true, NULL, NULL, '2026-12-18 19:15:29', '2026-12-18 19:15:29');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (29, 'g20-23', '$2y$12$.8K2O8g0nRFqVMxxniAuQ.3/KQsug5hoVOQ3p6PnkoKca5yZptN8e', 'Student', NULL, 23, 'YIM KOSAL', NULL, true, NULL, NULL, '2026-12-18 19:15:30', '2026-12-18 19:15:30');
INSERT INTO public.users (id, username, password, role, lecturer_id, student_id, full_name, email, active, last_login_at, remember_token, created_at, updated_at) VALUES (30, 'g20-24', '$2y$12$9JTTY68mAEu1.y7uLX1Hb.LOZipXZ71Ac.GeLs6.t0I3zsZ4aVski', 'Student', NULL, 24, 'LY LINCOLN', NULL, true, NULL, NULL, '2026-12-18 19:15:31', '2026-12-18 19:15:31');


--
-- Name: academic_years_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.academic_years_id_seq', 1, true);


--
-- Name: attendance_audit_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.attendance_audit_logs_id_seq', 1, false);


--
-- Name: attendances_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.attendances_id_seq', 1, false);


--
-- Name: backup_runs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.backup_runs_id_seq', 1, false);


--
-- Name: checkin_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.checkin_requests_id_seq', 1, false);


--
-- Name: checkin_sessions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.checkin_sessions_id_seq', 1, false);


--
-- Name: classes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.classes_id_seq', 2, true);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: lecturers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.lecturers_id_seq', 5, true);


--
-- Name: majors_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.majors_id_seq', 1, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 7, true);


--
-- Name: semesters_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.semesters_id_seq', 2, true);


--
-- Name: students_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.students_id_seq', 24, true);


--
-- Name: subject_assignments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.subject_assignments_id_seq', 5, true);


--
-- Name: subjects_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.subjects_id_seq', 5, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 30, true);


--
-- Name: academic_years academic_years_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.academic_years
    ADD CONSTRAINT academic_years_pkey PRIMARY KEY (id);


--
-- Name: attendance_audit_logs attendance_audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendance_audit_logs
    ADD CONSTRAINT attendance_audit_logs_pkey PRIMARY KEY (id);


--
-- Name: attendances attendance_unique_session; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendance_unique_session UNIQUE (student_id, subject_id, class_id, attendance_date, session);


--
-- Name: attendances attendances_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_pkey PRIMARY KEY (id);


--
-- Name: backup_runs backup_runs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.backup_runs
    ADD CONSTRAINT backup_runs_pkey PRIMARY KEY (id);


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
-- Name: checkin_requests checkin_request_unique_student; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_request_unique_student UNIQUE (checkin_session_id, student_id);


--
-- Name: checkin_requests checkin_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_requests_pkey PRIMARY KEY (id);


--
-- Name: checkin_sessions checkin_sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_pkey PRIMARY KEY (id);


--
-- Name: checkin_sessions checkin_sessions_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_token_unique UNIQUE (token);


--
-- Name: classes classes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classes
    ADD CONSTRAINT classes_pkey PRIMARY KEY (id);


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
-- Name: lecturers lecturers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturers
    ADD CONSTRAINT lecturers_pkey PRIMARY KEY (id);


--
-- Name: majors majors_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.majors
    ADD CONSTRAINT majors_code_unique UNIQUE (code);


--
-- Name: majors majors_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.majors
    ADD CONSTRAINT majors_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: semesters semesters_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.semesters
    ADD CONSTRAINT semesters_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: students students_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.students
    ADD CONSTRAINT students_code_unique UNIQUE (code);


--
-- Name: students students_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.students
    ADD CONSTRAINT students_pkey PRIMARY KEY (id);


--
-- Name: subject_assignments subject_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_pkey PRIMARY KEY (id);


--
-- Name: subjects subjects_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects
    ADD CONSTRAINT subjects_code_unique UNIQUE (code);


--
-- Name: subjects subjects_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects
    ADD CONSTRAINT subjects_pkey PRIMARY KEY (id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_username_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_unique UNIQUE (username);


--
-- Name: academic_years_major_id_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX academic_years_major_id_active_index ON public.academic_years USING btree (major_id, active);


--
-- Name: assignments_class_subject_active_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX assignments_class_subject_active_idx ON public.subject_assignments USING btree (class_id, subject_id, active);


--
-- Name: attendance_audit_logs_attendance_id_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX attendance_audit_logs_attendance_id_created_at_index ON public.attendance_audit_logs USING btree (attendance_id, created_at);


--
-- Name: attendances_assignment_id_attendance_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX attendances_assignment_id_attendance_date_index ON public.attendances USING btree (assignment_id, attendance_date);


--
-- Name: attendances_attendance_date_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX attendances_attendance_date_status_index ON public.attendances USING btree (attendance_date, status);


--
-- Name: attendances_student_id_attendance_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX attendances_student_id_attendance_date_index ON public.attendances USING btree (student_id, attendance_date);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: checkin_requests_status_requested_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX checkin_requests_status_requested_at_index ON public.checkin_requests USING btree (status, requested_at);


--
-- Name: checkin_session_lookup_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX checkin_session_lookup_idx ON public.checkin_sessions USING btree (assignment_id, attendance_date, session, status);


--
-- Name: checkin_sessions_code_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX checkin_sessions_code_status_index ON public.checkin_sessions USING btree (code, status);


--
-- Name: classes_major_id_academic_year_id_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX classes_major_id_academic_year_id_active_index ON public.classes USING btree (major_id, academic_year_id, active);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: semesters_academic_year_id_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX semesters_academic_year_id_active_index ON public.semesters USING btree (academic_year_id, active);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: students_class_id_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX students_class_id_active_index ON public.students USING btree (class_id, active);


--
-- Name: subject_assignments_lecturer_id_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX subject_assignments_lecturer_id_active_index ON public.subject_assignments USING btree (lecturer_id, active);


--
-- Name: subjects_major_id_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX subjects_major_id_active_index ON public.subjects USING btree (major_id, active);


--
-- Name: users_role_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_role_active_index ON public.users USING btree (role, active);


--
-- Name: academic_years academic_years_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.academic_years
    ADD CONSTRAINT academic_years_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: attendance_audit_logs attendance_audit_logs_attendance_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendance_audit_logs
    ADD CONSTRAINT attendance_audit_logs_attendance_id_foreign FOREIGN KEY (attendance_id) REFERENCES public.attendances(id) ON DELETE CASCADE;


--
-- Name: attendance_audit_logs attendance_audit_logs_changed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendance_audit_logs
    ADD CONSTRAINT attendance_audit_logs_changed_by_foreign FOREIGN KEY (changed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: attendances attendances_academic_year_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_academic_year_id_foreign FOREIGN KEY (academic_year_id) REFERENCES public.academic_years(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_assignment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_assignment_id_foreign FOREIGN KEY (assignment_id) REFERENCES public.subject_assignments(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_class_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_class_id_foreign FOREIGN KEY (class_id) REFERENCES public.classes(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_lecturer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_lecturer_id_foreign FOREIGN KEY (lecturer_id) REFERENCES public.lecturers(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_recorded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_recorded_by_foreign FOREIGN KEY (recorded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: attendances attendances_semester_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_semester_id_foreign FOREIGN KEY (semester_id) REFERENCES public.semesters(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_student_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_student_id_foreign FOREIGN KEY (student_id) REFERENCES public.students(id) ON DELETE CASCADE;


--
-- Name: attendances attendances_subject_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_subject_id_foreign FOREIGN KEY (subject_id) REFERENCES public.subjects(id) ON DELETE CASCADE;


--
-- Name: backup_runs backup_runs_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.backup_runs
    ADD CONSTRAINT backup_runs_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: checkin_requests checkin_requests_assignment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_requests_assignment_id_foreign FOREIGN KEY (assignment_id) REFERENCES public.subject_assignments(id) ON DELETE CASCADE;


--
-- Name: checkin_requests checkin_requests_attendance_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_requests_attendance_id_foreign FOREIGN KEY (attendance_id) REFERENCES public.attendances(id) ON DELETE SET NULL;


--
-- Name: checkin_requests checkin_requests_checkin_session_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_requests_checkin_session_id_foreign FOREIGN KEY (checkin_session_id) REFERENCES public.checkin_sessions(id) ON DELETE CASCADE;


--
-- Name: checkin_requests checkin_requests_decided_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_requests_decided_by_foreign FOREIGN KEY (decided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: checkin_requests checkin_requests_student_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_requests
    ADD CONSTRAINT checkin_requests_student_id_foreign FOREIGN KEY (student_id) REFERENCES public.students(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_academic_year_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_academic_year_id_foreign FOREIGN KEY (academic_year_id) REFERENCES public.academic_years(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_assignment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_assignment_id_foreign FOREIGN KEY (assignment_id) REFERENCES public.subject_assignments(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_class_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_class_id_foreign FOREIGN KEY (class_id) REFERENCES public.classes(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: checkin_sessions checkin_sessions_lecturer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_lecturer_id_foreign FOREIGN KEY (lecturer_id) REFERENCES public.lecturers(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_semester_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_semester_id_foreign FOREIGN KEY (semester_id) REFERENCES public.semesters(id) ON DELETE CASCADE;


--
-- Name: checkin_sessions checkin_sessions_subject_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checkin_sessions
    ADD CONSTRAINT checkin_sessions_subject_id_foreign FOREIGN KEY (subject_id) REFERENCES public.subjects(id) ON DELETE CASCADE;


--
-- Name: classes classes_academic_year_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classes
    ADD CONSTRAINT classes_academic_year_id_foreign FOREIGN KEY (academic_year_id) REFERENCES public.academic_years(id) ON DELETE CASCADE;


--
-- Name: classes classes_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classes
    ADD CONSTRAINT classes_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: semesters semesters_academic_year_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.semesters
    ADD CONSTRAINT semesters_academic_year_id_foreign FOREIGN KEY (academic_year_id) REFERENCES public.academic_years(id) ON DELETE CASCADE;


--
-- Name: semesters semesters_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.semesters
    ADD CONSTRAINT semesters_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: students students_class_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.students
    ADD CONSTRAINT students_class_id_foreign FOREIGN KEY (class_id) REFERENCES public.classes(id) ON DELETE CASCADE;


--
-- Name: students students_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.students
    ADD CONSTRAINT students_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: subject_assignments subject_assignments_academic_year_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_academic_year_id_foreign FOREIGN KEY (academic_year_id) REFERENCES public.academic_years(id) ON DELETE CASCADE;


--
-- Name: subject_assignments subject_assignments_class_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_class_id_foreign FOREIGN KEY (class_id) REFERENCES public.classes(id) ON DELETE CASCADE;


--
-- Name: subject_assignments subject_assignments_lecturer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_lecturer_id_foreign FOREIGN KEY (lecturer_id) REFERENCES public.lecturers(id) ON DELETE CASCADE;


--
-- Name: subject_assignments subject_assignments_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: subject_assignments subject_assignments_semester_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_semester_id_foreign FOREIGN KEY (semester_id) REFERENCES public.semesters(id) ON DELETE CASCADE;


--
-- Name: subject_assignments subject_assignments_subject_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subject_assignments
    ADD CONSTRAINT subject_assignments_subject_id_foreign FOREIGN KEY (subject_id) REFERENCES public.subjects(id) ON DELETE CASCADE;


--
-- Name: subjects subjects_major_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects
    ADD CONSTRAINT subjects_major_id_foreign FOREIGN KEY (major_id) REFERENCES public.majors(id) ON DELETE CASCADE;


--
-- Name: users users_lecturer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_lecturer_id_foreign FOREIGN KEY (lecturer_id) REFERENCES public.lecturers(id) ON DELETE SET NULL;


--
-- Name: users users_student_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_student_id_foreign FOREIGN KEY (student_id) REFERENCES public.students(id) ON DELETE SET NULL;


--
-- PostgreSQL database dump complete
--



COMMIT;

