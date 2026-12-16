--
-- PostgreSQL database dump
--

\restrict FrhZbGKnJ8hNT6WRd1RgWZQhURg8J4eyuIVVdXOZcn4a4trCDWC2VGjQg1EaQMD

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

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
-- Name: date_format(date, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.date_format(d date, format text) RETURNS text
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN date_format(d::timestamp, format);
END;
$$;


ALTER FUNCTION public.date_format(d date, format text) OWNER TO postgres;

--
-- Name: date_format(timestamp without time zone, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.date_format(ts timestamp without time zone, format text) RETURNS text
    LANGUAGE plpgsql IMMUTABLE
    AS $$
DECLARE
    f text := format;
BEGIN
    IF ts IS NULL THEN
        RETURN NULL;
    END IF;
    f := replace(f, '%Y', 'YYYY');
    f := replace(f, '%y', 'YY');
    f := replace(f, '%m', 'MM');
    f := replace(f, '%c', 'FMMM');
    f := replace(f, '%d', 'DD');
    f := replace(f, '%e', 'FMDD');
    f := replace(f, '%H', 'HH24');
    f := replace(f, '%h', 'HH12');
    f := replace(f, '%I', 'HH12');
    f := replace(f, '%i', 'MI');
    f := replace(f, '%s', 'SS');
    f := replace(f, '%S', 'SS');
    f := replace(f, '%M', 'Month');
    f := replace(f, '%b', 'Mon');
    f := replace(f, '%W', 'Day');
    f := replace(f, '%a', 'Dy');
    f := replace(f, '%p', 'AM');
    RETURN to_char(ts, f);
END;
$$;


ALTER FUNCTION public.date_format(ts timestamp without time zone, format text) OWNER TO postgres;

--
-- Name: date_ilike_text(date, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.date_ilike_text(d date, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF d IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(d, 'YYYY-MM-DD') ILIKE pattern;
END;
$$;


ALTER FUNCTION public.date_ilike_text(d date, pattern text) OWNER TO postgres;

--
-- Name: date_like_text(date, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.date_like_text(d date, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF d IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(d, 'YYYY-MM-DD') LIKE pattern;
END;
$$;


ALTER FUNCTION public.date_like_text(d date, pattern text) OWNER TO postgres;

--
-- Name: date_not_ilike_text(date, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.date_not_ilike_text(d date, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF d IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(d, 'YYYY-MM-DD') NOT ILIKE pattern;
END;
$$;


ALTER FUNCTION public.date_not_ilike_text(d date, pattern text) OWNER TO postgres;

--
-- Name: date_not_like_text(date, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.date_not_like_text(d date, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF d IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(d, 'YYYY-MM-DD') NOT LIKE pattern;
END;
$$;


ALTER FUNCTION public.date_not_like_text(d date, pattern text) OWNER TO postgres;

--
-- Name: day(date); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.day(d date) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN EXTRACT(DAY FROM d)::integer;
END;
$$;


ALTER FUNCTION public.day(d date) OWNER TO postgres;

--
-- Name: day(timestamp without time zone); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.day(ts timestamp without time zone) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN EXTRACT(DAY FROM ts)::integer;
END;
$$;


ALTER FUNCTION public.day(ts timestamp without time zone) OWNER TO postgres;

--
-- Name: if(boolean, anyelement, anyelement); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.if(condition boolean, val1 anyelement, val2 anyelement) RETURNS anyelement
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF condition THEN
        RETURN val1;
    ELSE
        RETURN val2;
    END IF;
END;
$$;


ALTER FUNCTION public.if(condition boolean, val1 anyelement, val2 anyelement) OWNER TO postgres;

--
-- Name: if(boolean, integer, integer); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.if(condition boolean, val1 integer, val2 integer) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF condition THEN
        RETURN val1;
    ELSE
        RETURN val2;
    END IF;
END;
$$;


ALTER FUNCTION public.if(condition boolean, val1 integer, val2 integer) OWNER TO postgres;

--
-- Name: if(boolean, bigint, bigint); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.if(condition boolean, val1 bigint, val2 bigint) RETURNS bigint
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF condition THEN
        RETURN val1;
    ELSE
        RETURN val2;
    END IF;
END;
$$;


ALTER FUNCTION public.if(condition boolean, val1 bigint, val2 bigint) OWNER TO postgres;

--
-- Name: if(boolean, numeric, numeric); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.if(condition boolean, val1 numeric, val2 numeric) RETURNS numeric
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF condition THEN
        RETURN val1;
    ELSE
        RETURN val2;
    END IF;
END;
$$;


ALTER FUNCTION public.if(condition boolean, val1 numeric, val2 numeric) OWNER TO postgres;

--
-- Name: if(boolean, text, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.if(condition boolean, val1 text, val2 text) RETURNS text
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF condition THEN
        RETURN val1;
    ELSE
        RETURN val2;
    END IF;
END;
$$;


ALTER FUNCTION public.if(condition boolean, val1 text, val2 text) OWNER TO postgres;

--
-- Name: ifnull(anyelement, anyelement); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.ifnull(anyelement, anyelement) RETURNS anyelement
    LANGUAGE plpgsql IMMUTABLE
    AS $_$
BEGIN
    RETURN COALESCE($1, $2);
END;
$_$;


ALTER FUNCTION public.ifnull(anyelement, anyelement) OWNER TO postgres;

--
-- Name: month(date); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.month(d date) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN EXTRACT(MONTH FROM d)::integer;
END;
$$;


ALTER FUNCTION public.month(d date) OWNER TO postgres;

--
-- Name: month(timestamp without time zone); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.month(ts timestamp without time zone) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN EXTRACT(MONTH FROM ts)::integer;
END;
$$;


ALTER FUNCTION public.month(ts timestamp without time zone) OWNER TO postgres;

--
-- Name: timestamp_ilike_text(timestamp without time zone, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.timestamp_ilike_text(ts timestamp without time zone, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF ts IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(ts, 'YYYY-MM-DD HH24:MI:SS') ILIKE pattern;
END;
$$;


ALTER FUNCTION public.timestamp_ilike_text(ts timestamp without time zone, pattern text) OWNER TO postgres;

--
-- Name: timestamp_like_text(timestamp without time zone, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.timestamp_like_text(ts timestamp without time zone, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF ts IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(ts, 'YYYY-MM-DD HH24:MI:SS') LIKE pattern;
END;
$$;


ALTER FUNCTION public.timestamp_like_text(ts timestamp without time zone, pattern text) OWNER TO postgres;

--
-- Name: timestamp_not_ilike_text(timestamp without time zone, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.timestamp_not_ilike_text(ts timestamp without time zone, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF ts IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(ts, 'YYYY-MM-DD HH24:MI:SS') NOT ILIKE pattern;
END;
$$;


ALTER FUNCTION public.timestamp_not_ilike_text(ts timestamp without time zone, pattern text) OWNER TO postgres;

--
-- Name: timestamp_not_like_text(timestamp without time zone, text); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.timestamp_not_like_text(ts timestamp without time zone, pattern text) RETURNS boolean
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    IF ts IS NULL OR pattern IS NULL THEN
        RETURN FALSE;
    END IF;
    RETURN to_char(ts, 'YYYY-MM-DD HH24:MI:SS') NOT LIKE pattern;
END;
$$;


ALTER FUNCTION public.timestamp_not_like_text(ts timestamp without time zone, pattern text) OWNER TO postgres;

--
-- Name: year(date); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.year(d date) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN EXTRACT(YEAR FROM d)::integer;
END;
$$;


ALTER FUNCTION public.year(d date) OWNER TO postgres;

--
-- Name: year(timestamp without time zone); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.year(ts timestamp without time zone) RETURNS integer
    LANGUAGE plpgsql IMMUTABLE
    AS $$
BEGIN
    RETURN EXTRACT(YEAR FROM ts)::integer;
END;
$$;


ALTER FUNCTION public.year(ts timestamp without time zone) OWNER TO postgres;

--
-- Name: !~~; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.!~~ (
    FUNCTION = public.date_not_like_text,
    LEFTARG = date,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.~~)
);


ALTER OPERATOR public.!~~ (date, text) OWNER TO postgres;

--
-- Name: !~~; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.!~~ (
    FUNCTION = public.timestamp_not_like_text,
    LEFTARG = timestamp without time zone,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.~~)
);


ALTER OPERATOR public.!~~ (timestamp without time zone, text) OWNER TO postgres;

--
-- Name: !~~*; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.!~~* (
    FUNCTION = public.date_not_ilike_text,
    LEFTARG = date,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.~~*)
);


ALTER OPERATOR public.!~~* (date, text) OWNER TO postgres;

--
-- Name: !~~*; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.!~~* (
    FUNCTION = public.timestamp_not_ilike_text,
    LEFTARG = timestamp without time zone,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.~~*)
);


ALTER OPERATOR public.!~~* (timestamp without time zone, text) OWNER TO postgres;

--
-- Name: ~~; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.~~ (
    FUNCTION = public.date_like_text,
    LEFTARG = date,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.!~~)
);


ALTER OPERATOR public.~~ (date, text) OWNER TO postgres;

--
-- Name: ~~; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.~~ (
    FUNCTION = public.timestamp_like_text,
    LEFTARG = timestamp without time zone,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.!~~)
);


ALTER OPERATOR public.~~ (timestamp without time zone, text) OWNER TO postgres;

--
-- Name: ~~*; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.~~* (
    FUNCTION = public.date_ilike_text,
    LEFTARG = date,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.!~~*)
);


ALTER OPERATOR public.~~* (date, text) OWNER TO postgres;

--
-- Name: ~~*; Type: OPERATOR; Schema: public; Owner: postgres
--

CREATE OPERATOR public.~~* (
    FUNCTION = public.timestamp_ilike_text,
    LEFTARG = timestamp without time zone,
    RIGHTARG = text,
    NEGATOR = OPERATOR(public.!~~*)
);


ALTER OPERATOR public.~~* (timestamp without time zone, text) OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: absen_harian; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.absen_harian (
    id integer NOT NULL,
    guru_id integer NOT NULL,
    tanggal date NOT NULL,
    jam_masuk time without time zone,
    jam_pulang time without time zone,
    lat_masuk character varying(50) DEFAULT NULL::character varying,
    long_masuk character varying(50) DEFAULT NULL::character varying,
    lokasi_masuk_id integer,
    lat_pulang character varying(50) DEFAULT NULL::character varying,
    long_pulang character varying(50) DEFAULT NULL::character varying,
    status character varying(50) DEFAULT 'Alpa'::character varying,
    keterangan_izin text
);


ALTER TABLE public.absen_harian OWNER TO postgres;

--
-- Name: COLUMN absen_harian.lokasi_masuk_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.absen_harian.lokasi_masuk_id IS 'Absen di komplek mana';


--
-- Name: absen_harian_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.absen_harian_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.absen_harian_id_seq OWNER TO postgres;

--
-- Name: absen_harian_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.absen_harian_id_seq OWNED BY public.absen_harian.id;


--
-- Name: absen_mengajar; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.absen_mengajar (
    id integer NOT NULL,
    jadwal_id integer NOT NULL,
    guru_id integer NOT NULL,
    tanggal date NOT NULL,
    jam_absen time without time zone NOT NULL,
    materi_diajarkan text,
    status character varying(50) DEFAULT 'Hadir'::character varying
);


ALTER TABLE public.absen_mengajar OWNER TO postgres;

--
-- Name: COLUMN absen_mengajar.guru_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.absen_mengajar.guru_id IS 'Bisa guru asli atau guru pengganti';


--
-- Name: absen_mengajar_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.absen_mengajar_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.absen_mengajar_id_seq OWNER TO postgres;

--
-- Name: absen_mengajar_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.absen_mengajar_id_seq OWNED BY public.absen_mengajar.id;


--
-- Name: absen_siswa; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.absen_siswa (
    id bigint NOT NULL,
    absen_mengajar_id integer NOT NULL,
    siswa_id integer NOT NULL,
    status_kehadiran character varying(50) NOT NULL
);


ALTER TABLE public.absen_siswa OWNER TO postgres;

--
-- Name: COLUMN absen_siswa.absen_mengajar_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.absen_siswa.absen_mengajar_id IS 'Relasi ke sesi mengajar di atas';


--
-- Name: COLUMN absen_siswa.siswa_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.absen_siswa.siswa_id IS 'ID Siswa dari tabel siswa';


--
-- Name: COLUMN absen_siswa.status_kehadiran; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.absen_siswa.status_kehadiran IS 'Hadir/Izin/Sakit/Alpa';


--
-- Name: absen_siswa_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.absen_siswa_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.absen_siswa_id_seq OWNER TO postgres;

--
-- Name: absen_siswa_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.absen_siswa_id_seq OWNED BY public.absen_siswa.id;


--
-- Name: absensi_libur_santri; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.absensi_libur_santri (
    id integer NOT NULL,
    periode_libur_id integer NOT NULL,
    santri_id integer NOT NULL,
    status_pulang character varying(30) DEFAULT 'belum_pulang'::character varying NOT NULL,
    waktu_pulang timestamp without time zone,
    penjemput_nama character varying(100),
    penjemput_kontak character varying(30),
    penjemput_hubungan character varying(50),
    status_kembali character varying(30) DEFAULT 'belum_kembali'::character varying NOT NULL,
    waktu_kembali timestamp without time zone,
    status_kedatangan character varying(30),
    keterangan text,
    petugas_pulang_id integer,
    petugas_kembali_id integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


ALTER TABLE public.absensi_libur_santri OWNER TO postgres;

--
-- Name: absensi_libur_santri_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.absensi_libur_santri_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.absensi_libur_santri_id_seq OWNER TO postgres;

--
-- Name: absensi_libur_santri_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.absensi_libur_santri_id_seq OWNED BY public.absensi_libur_santri.id;


--
-- Name: agenda; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.agenda (
    id integer NOT NULL,
    nama_kegiatan character varying(255) NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_selesai date NOT NULL,
    kategori character varying(50) DEFAULT 'Kegiatan'::character varying,
    warna character varying(20) DEFAULT '#007bff'::character varying,
    keterangan text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    unit_id integer
);


ALTER TABLE public.agenda OWNER TO postgres;

--
-- Name: agenda_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.agenda_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.agenda_id_seq OWNER TO postgres;

--
-- Name: agenda_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.agenda_id_seq OWNED BY public.agenda.id;


--
-- Name: distribusi_dana; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.distribusi_dana (
    id integer NOT NULL,
    kategori_unit character varying(50) NOT NULL,
    nominal numeric(15,2) NOT NULL,
    tanggal date NOT NULL,
    keterangan text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.distribusi_dana OWNER TO postgres;

--
-- Name: distribusi_dana_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.distribusi_dana_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.distribusi_dana_id_seq OWNER TO postgres;

--
-- Name: distribusi_dana_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.distribusi_dana_id_seq OWNED BY public.distribusi_dana.id;


--
-- Name: evaluasi_diri; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.evaluasi_diri (
    id integer NOT NULL,
    guru_id integer NOT NULL,
    tahun_akademik_id integer NOT NULL,
    nilai_pedagogik integer DEFAULT 0,
    nilai_profesional integer DEFAULT 0,
    nilai_kepribadian integer DEFAULT 0,
    nilai_sosial integer DEFAULT 0,
    rata_rata numeric(5,2) DEFAULT 0.00,
    catatan text,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.evaluasi_diri OWNER TO postgres;

--
-- Name: evaluasi_diri_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.evaluasi_diri_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.evaluasi_diri_id_seq OWNER TO postgres;

--
-- Name: evaluasi_diri_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.evaluasi_diri_id_seq OWNED BY public.evaluasi_diri.id;


--
-- Name: guru; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.guru (
    id integer NOT NULL,
    user_id integer,
    unit_id integer NOT NULL,
    nip character varying(30) DEFAULT NULL::character varying,
    nama_guru character varying(150) NOT NULL,
    nama_lengkap character varying(100) NOT NULL,
    jenis_kelamin character varying(1) NOT NULL,
    pendidikan_terakhir character varying(50) DEFAULT NULL::character varying,
    no_telepon character varying(15) DEFAULT NULL::character varying,
    alamat text,
    foto character varying(255) DEFAULT NULL::character varying,
    status_aktif smallint DEFAULT 1,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.guru OWNER TO postgres;

--
-- Name: guru_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.guru_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.guru_id_seq OWNER TO postgres;

--
-- Name: guru_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.guru_id_seq OWNED BY public.guru.id;


--
-- Name: guru_unit; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.guru_unit (
    id integer CONSTRAINT guru_unit_id_not_null1 NOT NULL,
    guru_id integer NOT NULL,
    unit_id integer NOT NULL
);


ALTER TABLE public.guru_unit OWNER TO postgres;

--
-- Name: guru_unit_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.guru_unit_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.guru_unit_id_seq OWNER TO postgres;

--
-- Name: guru_unit_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.guru_unit_id_seq OWNED BY public.guru_unit.id;


--
-- Name: internal_chat; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.internal_chat (
    id integer NOT NULL,
    sender_id integer NOT NULL,
    receiver_id integer,
    pesan text NOT NULL,
    lampiran character varying(255) DEFAULT NULL::character varying,
    is_read smallint DEFAULT 0,
    read_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.internal_chat OWNER TO postgres;

--
-- Name: internal_chat_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.internal_chat_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.internal_chat_id_seq OWNER TO postgres;

--
-- Name: internal_chat_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.internal_chat_id_seq OWNED BY public.internal_chat.id;


--
-- Name: jadwal_mengajar; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.jadwal_mengajar (
    id integer NOT NULL,
    guru_id integer NOT NULL,
    hari character varying(50) NOT NULL,
    jam_mulai time without time zone NOT NULL,
    jam_selesai time without time zone NOT NULL,
    mata_pelajaran character varying(100) NOT NULL,
    nama_kelas character varying(50) NOT NULL,
    status_jadwal character varying(50) DEFAULT 'Aktif'::character varying,
    guru_pengganti_id integer
);


ALTER TABLE public.jadwal_mengajar OWNER TO postgres;

--
-- Name: COLUMN jadwal_mengajar.guru_pengganti_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.jadwal_mengajar.guru_pengganti_id IS 'Diisi jika status Inval';


--
-- Name: jadwal_mengajar_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.jadwal_mengajar_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jadwal_mengajar_id_seq OWNER TO postgres;

--
-- Name: jadwal_mengajar_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.jadwal_mengajar_id_seq OWNED BY public.jadwal_mengajar.id;


--
-- Name: jadwal_rutin; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.jadwal_rutin (
    id integer NOT NULL,
    nama_kegiatan character varying(100) NOT NULL,
    kategori character varying(50) NOT NULL,
    komplek_target character varying(10) DEFAULT NULL::character varying,
    jam_mulai time without time zone NOT NULL,
    jam_selesai time without time zone NOT NULL,
    status_aktif integer DEFAULT 1
);


ALTER TABLE public.jadwal_rutin OWNER TO postgres;

--
-- Name: jadwal_rutin_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.jadwal_rutin_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jadwal_rutin_id_seq OWNER TO postgres;

--
-- Name: jadwal_rutin_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.jadwal_rutin_id_seq OWNED BY public.jadwal_rutin.id;


--
-- Name: kamar; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kamar (
    id integer NOT NULL,
    nama_kamar character varying(100) NOT NULL,
    gedung_komplek character varying(100) NOT NULL,
    kapasitas integer DEFAULT 10,
    jenis_kelamin character varying(1) DEFAULT 'L'::character varying,
    wali_kamar character varying(100),
    lantai character varying(50),
    keterangan text,
    status_aktif integer DEFAULT 1,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    created_by integer
);


ALTER TABLE public.kamar OWNER TO postgres;

--
-- Name: kamar_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kamar_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kamar_id_seq OWNER TO postgres;

--
-- Name: kamar_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kamar_id_seq OWNED BY public.kamar.id;


--
-- Name: kantin; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kantin (
    id integer NOT NULL,
    nama_kantin character varying(100) NOT NULL,
    penanggung_jawab character varying(100) DEFAULT NULL::character varying,
    nomor_hp character varying(30) DEFAULT NULL::character varying,
    lokasi character varying(255) DEFAULT NULL::character varying,
    user_id integer,
    status_aktif integer DEFAULT 1,
    keterangan text,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.kantin OWNER TO postgres;

--
-- Name: kantin_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kantin_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kantin_id_seq OWNER TO postgres;

--
-- Name: kantin_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kantin_id_seq OWNED BY public.kantin.id;


--
-- Name: kelas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kelas (
    id integer NOT NULL,
    unit_id integer NOT NULL,
    tahun_akademik_id integer NOT NULL,
    guru_id integer NOT NULL,
    nama_kelas character varying(50) NOT NULL,
    kapasitas integer DEFAULT 30,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.kelas OWNER TO postgres;

--
-- Name: kelas_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kelas_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kelas_id_seq OWNER TO postgres;

--
-- Name: kelas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kelas_id_seq OWNED BY public.kelas.id;


--
-- Name: kelas_santri; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kelas_santri (
    id integer NOT NULL,
    kelas_id integer NOT NULL,
    santri_id integer NOT NULL,
    tanggal_masuk date DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.kelas_santri OWNER TO postgres;

--
-- Name: kelas_santri_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kelas_santri_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kelas_santri_id_seq OWNER TO postgres;

--
-- Name: kelas_santri_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kelas_santri_id_seq OWNED BY public.kelas_santri.id;


--
-- Name: lokasi_absen; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.lokasi_absen (
    id integer NOT NULL,
    nama_lokasi character varying(100) NOT NULL,
    latitude character varying(50) NOT NULL,
    longitude character varying(50) NOT NULL,
    radius_meter integer DEFAULT 50 NOT NULL
);


ALTER TABLE public.lokasi_absen OWNER TO postgres;

--
-- Name: lokasi_absen_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.lokasi_absen_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.lokasi_absen_id_seq OWNER TO postgres;

--
-- Name: lokasi_absen_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.lokasi_absen_id_seq OWNED BY public.lokasi_absen.id;


--
-- Name: master_ekstra; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.master_ekstra (
    id integer NOT NULL,
    unit_id integer NOT NULL,
    nama_ekstra character varying(100) NOT NULL,
    jenis character varying(50) DEFAULT 'Peminatan'::character varying NOT NULL,
    pembina_id integer
);


ALTER TABLE public.master_ekstra OWNER TO postgres;

--
-- Name: master_ekstra_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.master_ekstra_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.master_ekstra_id_seq OWNER TO postgres;

--
-- Name: master_ekstra_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.master_ekstra_id_seq OWNED BY public.master_ekstra.id;


--
-- Name: mata_pelajaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.mata_pelajaran (
    id integer NOT NULL,
    unit_id integer NOT NULL,
    kode_mapel character varying(20) NOT NULL,
    nama_mapel character varying(100) NOT NULL,
    kelompok character varying(50) DEFAULT NULL::character varying,
    status_aktif smallint DEFAULT 1,
    created_at integer,
    updated_at integer,
    nama_kitab character varying(100) DEFAULT NULL::character varying,
    kategori character varying(50) DEFAULT NULL::character varying
);


ALTER TABLE public.mata_pelajaran OWNER TO postgres;

--
-- Name: mata_pelajaran_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.mata_pelajaran_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.mata_pelajaran_id_seq OWNER TO postgres;

--
-- Name: mata_pelajaran_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.mata_pelajaran_id_seq OWNED BY public.mata_pelajaran.id;


--
-- Name: migration; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.migration (
    version character varying(180) NOT NULL,
    apply_time integer
);


ALTER TABLE public.migration OWNER TO postgres;

--
-- Name: modul_ajar; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.modul_ajar (
    id integer NOT NULL,
    guru_id integer NOT NULL,
    unit_id integer,
    mata_pelajaran_id integer,
    kelas_id integer,
    tingkat character varying(50) DEFAULT 'semua'::character varying,
    semester character varying(20) DEFAULT 'Ganjil'::character varying,
    tahun_akademik_id integer,
    judul character varying(255) NOT NULL,
    deskripsi text,
    file_path character varying(255),
    file_nama_asli character varying(255),
    file_ukuran integer,
    link_eksternal character varying(500),
    status_publikasi character varying(20) DEFAULT 'publik'::character varying,
    jumlah_unduh integer DEFAULT 0,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    created_by integer
);


ALTER TABLE public.modul_ajar OWNER TO postgres;

--
-- Name: modul_ajar_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.modul_ajar_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.modul_ajar_id_seq OWNER TO postgres;

--
-- Name: modul_ajar_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.modul_ajar_id_seq OWNED BY public.modul_ajar.id;


--
-- Name: nilai; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.nilai (
    id integer NOT NULL,
    pengampu_id integer NOT NULL,
    santri_id integer NOT NULL,
    nilai_tugas numeric(5,2) DEFAULT 0.00,
    nilai_uts numeric(5,2) DEFAULT 0.00,
    nilai_uas numeric(5,2) DEFAULT 0.00,
    nilai_akhir numeric(5,2) DEFAULT 0.00,
    grade character varying(2) DEFAULT NULL::character varying,
    keterangan text,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.nilai OWNER TO postgres;

--
-- Name: nilai_ekstra; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.nilai_ekstra (
    id integer NOT NULL,
    ekstra_id integer NOT NULL,
    santri_id integer NOT NULL,
    nilai character varying(50) NOT NULL,
    keterangan character varying(255) DEFAULT NULL::character varying
);


ALTER TABLE public.nilai_ekstra OWNER TO postgres;

--
-- Name: nilai_ekstra_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.nilai_ekstra_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.nilai_ekstra_id_seq OWNER TO postgres;

--
-- Name: nilai_ekstra_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.nilai_ekstra_id_seq OWNED BY public.nilai_ekstra.id;


--
-- Name: nilai_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.nilai_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.nilai_id_seq OWNER TO postgres;

--
-- Name: nilai_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.nilai_id_seq OWNED BY public.nilai.id;


--
-- Name: pelanggaran_santri; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pelanggaran_santri (
    id integer NOT NULL,
    nomor_pelanggaran character varying(50),
    santri_id integer NOT NULL,
    tanggal_pelanggaran date NOT NULL,
    waktu_pelanggaran character varying(10),
    kategori_pelanggaran character varying(100) NOT NULL,
    tingkat_pelanggaran character varying(30) DEFAULT 'Ringan'::character varying NOT NULL,
    poin integer DEFAULT 5 NOT NULL,
    judul_pelanggaran character varying(255) NOT NULL,
    keterangan text,
    tindakan_hukuman text,
    status_penyelesaian character varying(50) DEFAULT 'Dalam Proses'::character varying NOT NULL,
    komplek character varying(100),
    kamar character varying(100),
    petugas_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.pelanggaran_santri OWNER TO postgres;

--
-- Name: pelanggaran_santri_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pelanggaran_santri_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pelanggaran_santri_id_seq OWNER TO postgres;

--
-- Name: pelanggaran_santri_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pelanggaran_santri_id_seq OWNED BY public.pelanggaran_santri.id;


--
-- Name: pemasukan_eksternal; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pemasukan_eksternal (
    id integer NOT NULL,
    kategori_unit character varying(50) DEFAULT 'Yayasan / Pusat'::character varying,
    sumber character varying(100) NOT NULL,
    nominal numeric(15,2) NOT NULL,
    tanggal date NOT NULL,
    keterangan text NOT NULL,
    created_by character varying(50) DEFAULT NULL::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.pemasukan_eksternal OWNER TO postgres;

--
-- Name: pemasukan_eksternal_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pemasukan_eksternal_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pemasukan_eksternal_id_seq OWNER TO postgres;

--
-- Name: pemasukan_eksternal_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pemasukan_eksternal_id_seq OWNED BY public.pemasukan_eksternal.id;


--
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pembayaran (
    id integer NOT NULL,
    tagihan_id integer NOT NULL,
    order_id character varying(50) NOT NULL,
    nominal_bayar numeric(15,2) NOT NULL,
    metode_pembayaran character varying(50) DEFAULT NULL::character varying,
    status_transaksi character varying(50) DEFAULT 'Pending'::character varying,
    waktu_bayar timestamp without time zone,
    url_pembayaran text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.pembayaran OWNER TO postgres;

--
-- Name: pembayaran_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pembayaran_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pembayaran_id_seq OWNER TO postgres;

--
-- Name: pembayaran_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pembayaran_id_seq OWNED BY public.pembayaran.id;


--
-- Name: pencairan_dana; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pencairan_dana (
    id integer NOT NULL,
    kantin_id integer NOT NULL,
    jumlah_pencairan numeric(15,2) NOT NULL,
    tanggal_pencairan date,
    status character varying(50) DEFAULT 'Disetujui'::character varying,
    keterangan text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.pencairan_dana OWNER TO postgres;

--
-- Name: COLUMN pencairan_dana.kantin_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.pencairan_dana.kantin_id IS 'ID user/akun kantin yang mencairkan';


--
-- Name: pencairan_dana_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pencairan_dana_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pencairan_dana_id_seq OWNER TO postgres;

--
-- Name: pencairan_dana_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pencairan_dana_id_seq OWNED BY public.pencairan_dana.id;


--
-- Name: pendaftaran_ppdb; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pendaftaran_ppdb (
    id integer NOT NULL,
    no_pendaftaran character varying(50) NOT NULL,
    tanggal_daftar date NOT NULL,
    jalur_pendaftaran character varying(50) DEFAULT 'Reguler'::character varying,
    pilihan_unit_id integer,
    nik character varying(20) DEFAULT NULL::character varying,
    nisn character varying(20) DEFAULT NULL::character varying,
    nama_lengkap character varying(150) NOT NULL,
    jenis_kelamin character varying(1) NOT NULL,
    tempat_lahir character varying(100) NOT NULL,
    tanggal_lahir date NOT NULL,
    anak_ke integer,
    jumlah_saudara integer,
    desa_kelurahan character varying(100) NOT NULL,
    kecamatan character varying(100) NOT NULL,
    kota_kabupaten character varying(100) NOT NULL,
    provinsi character varying(100) NOT NULL,
    alamat_lengkap text NOT NULL,
    asal_sekolah character varying(150) NOT NULL,
    npsn_sekolah_asal character varying(20) DEFAULT NULL::character varying,
    status_sekolah_asal character varying(50) DEFAULT 'Negeri'::character varying,
    alamat_sekolah_asal text,
    prestasi text,
    sumber_informasi character varying(100) DEFAULT NULL::character varying,
    nama_ayah character varying(100) DEFAULT NULL::character varying,
    pekerjaan_ayah character varying(100) DEFAULT NULL::character varying,
    pendidikan_ayah character varying(50) DEFAULT NULL::character varying,
    nama_ibu character varying(100) DEFAULT NULL::character varying,
    pekerjaan_ibu character varying(100) DEFAULT NULL::character varying,
    pendidikan_ibu character varying(50) DEFAULT NULL::character varying,
    no_hp_ortu character varying(20) NOT NULL,
    status_pendaftaran character varying(50) DEFAULT 'Baru'::character varying,
    catatan_panitia text,
    created_by character varying(50) DEFAULT NULL::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    jenis_pendaftaran character varying(50) DEFAULT 'Sekolah & Mondok'::character varying NOT NULL,
    berkas_kk character varying(255) DEFAULT NULL::character varying,
    berkas_akta character varying(255) DEFAULT NULL::character varying,
    berkas_rapor character varying(255) DEFAULT NULL::character varying,
    berkas_foto character varying(255) DEFAULT NULL::character varying,
    berkas_ijazah character varying(255) DEFAULT NULL::character varying,
    berkas_prestasi character varying(255) DEFAULT NULL::character varying,
    token_daftar_ulang character varying(64) DEFAULT NULL::character varying,
    status_daftar_ulang character varying(50) DEFAULT 'Belum Daftar Ulang'::character varying,
    tanggal_daftar_ulang timestamp without time zone,
    santri_id integer,
    pesan_wa_terkirim smallint DEFAULT 0,
    waktu_wa_terkirim timestamp without time zone
);


ALTER TABLE public.pendaftaran_ppdb OWNER TO postgres;

--
-- Name: pendaftaran_ppdb_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pendaftaran_ppdb_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pendaftaran_ppdb_id_seq OWNER TO postgres;

--
-- Name: pendaftaran_ppdb_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pendaftaran_ppdb_id_seq OWNED BY public.pendaftaran_ppdb.id;


--
-- Name: pengajuan_proposal; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengajuan_proposal (
    id integer NOT NULL,
    no_pengajuan character varying(50) NOT NULL,
    tanggal_pengajuan date NOT NULL,
    pemohon_id integer NOT NULL,
    nama_pemohon character varying(100) NOT NULL,
    jabatan_pemohon character varying(100) DEFAULT NULL::character varying,
    unit_id integer,
    judul_proposal character varying(255) NOT NULL,
    deskripsi_kebutuhan text NOT NULL,
    total_dana double precision DEFAULT 0 NOT NULL,
    file_lampiran character varying(255) DEFAULT NULL::character varying,
    status_pengajuan character varying(50) DEFAULT 'Menunggu'::character varying NOT NULL,
    catatan_kepala text,
    tanggal_keputusan timestamp without time zone,
    disetujui_oleh character varying(100) DEFAULT NULL::character varying,
    created_by character varying(50) DEFAULT NULL::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.pengajuan_proposal OWNER TO postgres;

--
-- Name: pengajuan_proposal_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pengajuan_proposal_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengajuan_proposal_id_seq OWNER TO postgres;

--
-- Name: pengajuan_proposal_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pengajuan_proposal_id_seq OWNED BY public.pengajuan_proposal.id;


--
-- Name: pengampu; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengampu (
    id integer NOT NULL,
    unit_id integer NOT NULL,
    tahun_akademik_id integer NOT NULL,
    kelas_id integer NOT NULL,
    mata_pelajaran_id integer NOT NULL,
    semester character varying(50) DEFAULT 'Ganjil'::character varying NOT NULL,
    guru_id integer NOT NULL,
    hari character varying(20) DEFAULT NULL::character varying,
    waktu_mulai time without time zone,
    waktu_selesai time without time zone,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.pengampu OWNER TO postgres;

--
-- Name: pengampu_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pengampu_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengampu_id_seq OWNER TO postgres;

--
-- Name: pengampu_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pengampu_id_seq OWNED BY public.pengampu.id;


--
-- Name: pengeluaran_kas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengeluaran_kas (
    id integer NOT NULL,
    kategori_unit character varying(50) NOT NULL,
    jenis_pengeluaran character varying(100) NOT NULL,
    nominal numeric(15,2) NOT NULL,
    tanggal date NOT NULL,
    keterangan text NOT NULL,
    created_by character varying(50) DEFAULT NULL::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.pengeluaran_kas OWNER TO postgres;

--
-- Name: pengeluaran_kas_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pengeluaran_kas_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengeluaran_kas_id_seq OWNER TO postgres;

--
-- Name: pengeluaran_kas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pengeluaran_kas_id_seq OWNED BY public.pengeluaran_kas.id;


--
-- Name: penggajian; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.penggajian (
    id integer NOT NULL,
    no_reff character varying(50) NOT NULL,
    tanggal date NOT NULL,
    bulan_gaji character varying(50) NOT NULL,
    kategori_unit character varying(50) NOT NULL,
    guru_id integer,
    nama_guru character varying(100) NOT NULL,
    jabatan character varying(100) DEFAULT NULL::character varying,
    honor_1_jenis character varying(100) DEFAULT NULL::character varying,
    honor_1_nominal double precision DEFAULT 0,
    honor_2_jenis character varying(100) DEFAULT NULL::character varying,
    honor_2_nominal double precision DEFAULT 0,
    honor_3_jenis character varying(100) DEFAULT NULL::character varying,
    honor_3_nominal double precision DEFAULT 0,
    honor_4_jenis character varying(100) DEFAULT NULL::character varying,
    honor_4_nominal double precision DEFAULT 0,
    honor_5_jenis character varying(100) DEFAULT NULL::character varying,
    honor_5_nominal double precision DEFAULT 0,
    potongan_keterangan character varying(200) DEFAULT NULL::character varying,
    potongan_nominal double precision DEFAULT 0,
    total_terima double precision DEFAULT 0 NOT NULL,
    created_by character varying(50) DEFAULT NULL::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.penggajian OWNER TO postgres;

--
-- Name: penggajian_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.penggajian_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.penggajian_id_seq OWNER TO postgres;

--
-- Name: penggajian_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.penggajian_id_seq OWNED BY public.penggajian.id;


--
-- Name: pengumuman; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengumuman (
    id integer NOT NULL,
    judul character varying(255) NOT NULL,
    deskripsi text,
    file_pdf character varying(255) NOT NULL,
    target_role character varying(50) DEFAULT 'Semua'::character varying,
    unit_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    created_by integer
);


ALTER TABLE public.pengumuman OWNER TO postgres;

--
-- Name: COLUMN pengumuman.target_role; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.pengumuman.target_role IS 'Semua, guru, walisantri';


--
-- Name: COLUMN pengumuman.unit_id; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.pengumuman.unit_id IS 'NULL = Semua Unit';


--
-- Name: pengumuman_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pengumuman_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengumuman_id_seq OWNER TO postgres;

--
-- Name: pengumuman_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pengumuman_id_seq OWNED BY public.pengumuman.id;


--
-- Name: penjengukan_santri; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.penjengukan_santri (
    id integer NOT NULL,
    nomor_kunjungan character varying(50),
    santri_id integer NOT NULL,
    nama_penjenguk character varying(150) NOT NULL,
    hubungan character varying(50) DEFAULT 'Orang Tua'::character varying NOT NULL,
    no_hp character varying(30),
    jumlah_pengunjung integer DEFAULT 1 NOT NULL,
    waktu_masuk timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    waktu_keluar timestamp without time zone,
    keperluan character varying(255) DEFAULT 'Sambangan / Kunjungan Rutin'::character varying,
    barang_titipan text,
    catatan text,
    status character varying(30) DEFAULT 'sedang_menjenguk'::character varying NOT NULL,
    petugas_id integer,
    nama_petugas character varying(100),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.penjengukan_santri OWNER TO postgres;

--
-- Name: penjengukan_santri_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.penjengukan_santri_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.penjengukan_santri_id_seq OWNER TO postgres;

--
-- Name: penjengukan_santri_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.penjengukan_santri_id_seq OWNED BY public.penjengukan_santri.id;


--
-- Name: periode_libur; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.periode_libur (
    id integer NOT NULL,
    nama_libur character varying(150) NOT NULL,
    kategori character varying(30) DEFAULT 'semua'::character varying NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_selesai date NOT NULL,
    unit_id integer,
    keterangan text,
    status_aktif smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    created_by integer,
    jenis_agenda character varying(50) DEFAULT 'libur'::character varying,
    tingkat character varying(50) DEFAULT 'semua'::character varying,
    kelas_id integer,
    tipe_off_absensi character varying(50) DEFAULT 'semua'::character varying
);


ALTER TABLE public.periode_libur OWNER TO postgres;

--
-- Name: periode_libur_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.periode_libur_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.periode_libur_id_seq OWNER TO postgres;

--
-- Name: periode_libur_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.periode_libur_id_seq OWNED BY public.periode_libur.id;


--
-- Name: pesan_pengaduan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pesan_pengaduan (
    id integer NOT NULL,
    nama character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    whatsapp character varying(50),
    subjek character varying(255) NOT NULL,
    pesan text NOT NULL,
    status character varying(50) DEFAULT 'Baru'::character varying,
    ip_address character varying(50),
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    catatan_balasan text,
    dibalas_oleh integer,
    dibalas_pada timestamp without time zone
);


ALTER TABLE public.pesan_pengaduan OWNER TO postgres;

--
-- Name: pesan_pengaduan_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pesan_pengaduan_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pesan_pengaduan_id_seq OWNER TO postgres;

--
-- Name: pesan_pengaduan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pesan_pengaduan_id_seq OWNED BY public.pesan_pengaduan.id;


--
-- Name: presensi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.presensi (
    id integer NOT NULL,
    sesi_id integer NOT NULL,
    santri_id integer NOT NULL,
    waktu_scan timestamp without time zone NOT NULL,
    status_kehadiran character varying(20) DEFAULT 'Hadir'::character varying,
    keterangan character varying(255) DEFAULT NULL::character varying,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.presensi OWNER TO postgres;

--
-- Name: presensi_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.presensi_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.presensi_id_seq OWNER TO postgres;

--
-- Name: presensi_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.presensi_id_seq OWNED BY public.presensi.id;


--
-- Name: prestasi_siswa; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.prestasi_siswa (
    id integer NOT NULL,
    santri_id integer NOT NULL,
    nama_prestasi character varying(255) NOT NULL,
    tingkat character varying(100) DEFAULT NULL::character varying,
    keterangan text
);


ALTER TABLE public.prestasi_siswa OWNER TO postgres;

--
-- Name: prestasi_siswa_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.prestasi_siswa_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.prestasi_siswa_id_seq OWNER TO postgres;

--
-- Name: prestasi_siswa_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.prestasi_siswa_id_seq OWNED BY public.prestasi_siswa.id;


--
-- Name: riwayat_uang_saku; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.riwayat_uang_saku (
    id integer NOT NULL,
    santri_id integer NOT NULL,
    kantin_id integer,
    jenis_transaksi character varying(50) NOT NULL,
    nominal integer NOT NULL,
    keterangan character varying(255) NOT NULL,
    created_at timestamp without time zone NOT NULL
);


ALTER TABLE public.riwayat_uang_saku OWNER TO postgres;

--
-- Name: riwayat_uang_saku_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.riwayat_uang_saku_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.riwayat_uang_saku_id_seq OWNER TO postgres;

--
-- Name: riwayat_uang_saku_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.riwayat_uang_saku_id_seq OWNED BY public.riwayat_uang_saku.id;


--
-- Name: santri; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.santri (
    id integer NOT NULL,
    kelas_id integer,
    kelas_madin_id integer,
    unit_id integer,
    nis character varying(20) NOT NULL,
    barcode character varying(50) DEFAULT NULL::character varying,
    nisn character varying(20) DEFAULT NULL::character varying,
    kode_santri character varying(5) DEFAULT NULL::character varying,
    no_kk character varying(20) DEFAULT NULL::character varying,
    nama_lengkap character varying(100) NOT NULL,
    jenis_kelamin character varying(1) NOT NULL,
    anak_ke integer,
    jumlah_saudara integer,
    komplek character varying(100) DEFAULT NULL::character varying,
    kamar character varying(100) DEFAULT NULL::character varying,
    foto character varying(255) DEFAULT NULL::character varying,
    tempat_lahir character varying(50) NOT NULL,
    tanggal_lahir date NOT NULL,
    alamat_lengkap text,
    status_tinggal character varying(100) DEFAULT NULL::character varying,
    dusun character varying(100) DEFAULT NULL::character varying,
    rt character varying(10) DEFAULT NULL::character varying,
    rw character varying(10) DEFAULT NULL::character varying,
    desa_kelurahan character varying(100) DEFAULT NULL::character varying,
    kecamatan character varying(100) DEFAULT NULL::character varying,
    kota_kabupaten character varying(100) DEFAULT NULL::character varying,
    provinsi character varying(100) DEFAULT NULL::character varying,
    kode_pos character varying(10) DEFAULT NULL::character varying,
    asal_sekolah character varying(150) DEFAULT NULL::character varying,
    alamat_asal_sekolah text,
    nama_ayah character varying(100) DEFAULT NULL::character varying,
    ayah_nik character varying(20) DEFAULT NULL::character varying,
    ayah_tempat_lahir character varying(100) DEFAULT NULL::character varying,
    ayah_tanggal_lahir date,
    ayah_status_hidup character varying(50) DEFAULT NULL::character varying,
    ayah_pendidikan character varying(50) DEFAULT NULL::character varying,
    ayah_pekerjaan character varying(100) DEFAULT NULL::character varying,
    ayah_penghasilan character varying(50) DEFAULT NULL::character varying,
    nama_ibu character varying(100) DEFAULT NULL::character varying,
    ibu_nik character varying(20) DEFAULT NULL::character varying,
    ibu_tempat_lahir character varying(100) DEFAULT NULL::character varying,
    ibu_tanggal_lahir date,
    ibu_status_hidup character varying(50) DEFAULT NULL::character varying,
    ibu_pendidikan character varying(50) DEFAULT NULL::character varying,
    ibu_pekerjaan character varying(100) DEFAULT NULL::character varying,
    ibu_penghasilan character varying(50) DEFAULT NULL::character varying,
    ibu_no_telepon character varying(20) DEFAULT NULL::character varying,
    no_telepon_wali character varying(30) DEFAULT NULL::character varying,
    status_aktif integer DEFAULT 1,
    kategori_prestasi character varying(100) DEFAULT NULL::character varying,
    prestasi character varying(255) DEFAULT NULL::character varying,
    riwayat_penyakit character varying(255) DEFAULT NULL::character varying,
    status_santri character varying(50) DEFAULT 'Santri'::character varying,
    is_tahfidz smallint DEFAULT 0,
    tanggal_masuk date,
    created_at integer,
    updated_at integer,
    is_naik_kelas smallint DEFAULT 1,
    catatan_wali text,
    tingkatan_quran character varying(50) DEFAULT NULL::character varying,
    kepribadian_adab character varying(5) DEFAULT '-'::character varying,
    kepribadian_disiplin character varying(5) DEFAULT '-'::character varying,
    kepribadian_rapi character varying(5) DEFAULT '-'::character varying,
    kepribadian_bersih character varying(5) DEFAULT '-'::character varying,
    nilai_jamaah character varying(5) DEFAULT '-'::character varying,
    ket_jamaah character varying(255) DEFAULT '-'::character varying,
    catatan_madin text,
    saldo_uang_saku integer DEFAULT 0 NOT NULL,
    pin_transaksi character varying(10) DEFAULT '123456'::character varying,
    status_mukim character varying(50) DEFAULT 'Mukim'::character varying NOT NULL,
    sakit integer DEFAULT 0,
    izin integer DEFAULT 0,
    alpa integer DEFAULT 0,
    madin_izin character varying(10) DEFAULT NULL::character varying,
    madin_sakit character varying(10) DEFAULT NULL::character varying,
    madin_alpha character varying(10) DEFAULT NULL::character varying,
    madin_adab character varying(5) DEFAULT NULL::character varying,
    madin_disiplin character varying(5) DEFAULT NULL::character varying,
    madin_rapi character varying(5) DEFAULT NULL::character varying,
    madin_bersih character varying(5) DEFAULT NULL::character varying,
    madin_catatan text,
    limit_harian_uang_saku integer DEFAULT 0,
    kamar_id integer,
    berkas_kk character varying(255),
    berkas_akta character varying(255),
    berkas_skl character varying(255),
    berkas_prestasi character varying(255),
    berkas_rapor character varying(255)
);


ALTER TABLE public.santri OWNER TO postgres;

--
-- Name: santri_haid; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.santri_haid (
    id integer NOT NULL,
    santri_id integer NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_selesai date NOT NULL,
    status character varying(20) DEFAULT 'Aktif'::character varying,
    keterangan text,
    petugas_id integer,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.santri_haid OWNER TO postgres;

--
-- Name: santri_haid_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.santri_haid_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.santri_haid_id_seq OWNER TO postgres;

--
-- Name: santri_haid_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.santri_haid_id_seq OWNED BY public.santri_haid.id;


--
-- Name: santri_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.santri_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.santri_id_seq OWNER TO postgres;

--
-- Name: santri_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.santri_id_seq OWNED BY public.santri.id;


--
-- Name: santri_pulang; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.santri_pulang (
    id integer NOT NULL,
    nomor_surat character varying(50),
    santri_id integer NOT NULL,
    komplek character varying(100),
    kamar character varying(100),
    unit_id integer,
    kelas_id integer,
    tanggal_pulang date NOT NULL,
    jam_pulang character varying(10) DEFAULT '08:00'::character varying,
    tanggal_kembali_rencana date NOT NULL,
    jam_kembali_rencana character varying(10) DEFAULT '17:00'::character varying,
    tanggal_kembali_aktual date,
    jam_kembali_aktual character varying(10),
    alasan character varying(255) NOT NULL,
    keterangan text,
    nama_penjemput character varying(150),
    hubungan_penjemput character varying(50),
    no_telp_penjemput character varying(30),
    status character varying(30) DEFAULT 'Sedang Pulang'::character varying NOT NULL,
    catatan_kembali text,
    petugas_id integer,
    petugas_kembali_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.santri_pulang OWNER TO postgres;

--
-- Name: santri_pulang_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.santri_pulang_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.santri_pulang_id_seq OWNER TO postgres;

--
-- Name: santri_pulang_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.santri_pulang_id_seq OWNED BY public.santri_pulang.id;


--
-- Name: santri_sakit; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.santri_sakit (
    id integer NOT NULL,
    santri_id integer NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_selesai date,
    status character varying(50) DEFAULT 'Dirawat di Asrama'::character varying,
    keluhan text NOT NULL,
    diagnosa character varying(255) DEFAULT NULL::character varying,
    suhu_tubuh character varying(20) DEFAULT NULL::character varying,
    obat_tindakan text,
    keterangan text,
    surat_dokter character varying(255) DEFAULT NULL::character varying,
    petugas_id integer,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.santri_sakit OWNER TO postgres;

--
-- Name: santri_sakit_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.santri_sakit_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.santri_sakit_id_seq OWNER TO postgres;

--
-- Name: santri_sakit_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.santri_sakit_id_seq OWNED BY public.santri_sakit.id;


--
-- Name: sesi_absensi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sesi_absensi (
    id integer NOT NULL,
    unit_id integer,
    nama_sesi character varying(100) NOT NULL,
    kategori character varying(20) DEFAULT 'Akademik'::character varying,
    pengampu_id integer,
    komplek_target character varying(50) DEFAULT NULL::character varying,
    tanggal date,
    hari_rutinan character varying(50) DEFAULT NULL::character varying,
    waktu_mulai time without time zone,
    waktu_selesai time without time zone,
    status_aktif integer DEFAULT 1,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.sesi_absensi OWNER TO postgres;

--
-- Name: sesi_absensi_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.sesi_absensi_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.sesi_absensi_id_seq OWNER TO postgres;

--
-- Name: sesi_absensi_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.sesi_absensi_id_seq OWNED BY public.sesi_absensi.id;


--
-- Name: siswa; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.siswa (
    id integer NOT NULL,
    nis character varying(20) NOT NULL,
    nama_siswa character varying(150) NOT NULL,
    kelas character varying(50) NOT NULL
);


ALTER TABLE public.siswa OWNER TO postgres;

--
-- Name: siswa_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.siswa_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.siswa_id_seq OWNER TO postgres;

--
-- Name: siswa_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.siswa_id_seq OWNED BY public.siswa.id;


--
-- Name: soal_ujian; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.soal_ujian (
    id integer NOT NULL,
    tahun_akademik_id integer,
    semester character varying(20) DEFAULT 'Ganjil'::character varying,
    jenis_ujian character varying(20) DEFAULT 'UTS'::character varying NOT NULL,
    unit_id integer NOT NULL,
    mata_pelajaran_id integer NOT NULL,
    guru_id integer NOT NULL,
    kelas_id integer,
    tingkat character varying(50),
    judul character varying(255) NOT NULL,
    tipe_soal character varying(50) DEFAULT 'Campuran'::character varying,
    jumlah_soal integer DEFAULT 0,
    file_soal character varying(255),
    file_kunci character varying(255),
    file_nama_asli character varying(255),
    file_ukuran integer,
    link_eksternal character varying(500),
    catatan text,
    status_verifikasi character varying(30) DEFAULT 'Menunggu'::character varying,
    catatan_revisi text,
    diverifikasi_oleh integer,
    diverifikasi_pada timestamp without time zone,
    waktu_unggah timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


ALTER TABLE public.soal_ujian OWNER TO postgres;

--
-- Name: soal_ujian_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.soal_ujian_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.soal_ujian_id_seq OWNER TO postgres;

--
-- Name: soal_ujian_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.soal_ujian_id_seq OWNED BY public.soal_ujian.id;


--
-- Name: tagihan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tagihan (
    id integer NOT NULL,
    santri_id integer NOT NULL,
    jenis_tagihan character varying(100) NOT NULL,
    nominal numeric(15,2) NOT NULL,
    jatuh_tempo date NOT NULL,
    status_tagihan character varying(50) DEFAULT 'Belum Bayar'::character varying,
    keterangan text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.tagihan OWNER TO postgres;

--
-- Name: tagihan_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.tagihan_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tagihan_id_seq OWNER TO postgres;

--
-- Name: tagihan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.tagihan_id_seq OWNED BY public.tagihan.id;


--
-- Name: tahun_akademik; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tahun_akademik (
    id integer NOT NULL,
    unit_id integer NOT NULL,
    nama_tahun character varying(20) NOT NULL,
    semester character varying(10) NOT NULL,
    status_aktif smallint DEFAULT 0,
    created_at integer,
    updated_at integer
);


ALTER TABLE public.tahun_akademik OWNER TO postgres;

--
-- Name: tahun_akademik_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.tahun_akademik_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tahun_akademik_id_seq OWNER TO postgres;

--
-- Name: tahun_akademik_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.tahun_akademik_id_seq OWNED BY public.tahun_akademik.id;


--
-- Name: unit_pendidikan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unit_pendidikan (
    id integer NOT NULL,
    nama_unit character varying(50) NOT NULL,
    keterangan text
);


ALTER TABLE public.unit_pendidikan OWNER TO postgres;

--
-- Name: unit_pendidikan_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.unit_pendidikan_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.unit_pendidikan_id_seq OWNER TO postgres;

--
-- Name: unit_pendidikan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.unit_pendidikan_id_seq OWNED BY public.unit_pendidikan.id;


--
-- Name: user; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public."user" (
    id integer NOT NULL,
    username character varying(255) NOT NULL,
    auth_key character varying(32) NOT NULL,
    password_hash character varying(255) NOT NULL,
    password_reset_token character varying(255) DEFAULT NULL::character varying,
    email character varying(255) NOT NULL,
    foto character varying(255) DEFAULT NULL::character varying,
    role character varying(50) DEFAULT '2'::character varying,
    unit_id integer,
    status smallint DEFAULT 10 NOT NULL,
    created_at integer NOT NULL,
    updated_at integer NOT NULL,
    verification_token character varying(255) DEFAULT NULL::character varying,
    guru_id integer
);


ALTER TABLE public."user" OWNER TO postgres;

--
-- Name: user_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.user_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.user_id_seq OWNER TO postgres;

--
-- Name: user_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.user_id_seq OWNED BY public."user".id;


--
-- Name: wp_commentmeta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_commentmeta (
    meta_id bigint NOT NULL,
    comment_id bigint DEFAULT 0 NOT NULL,
    meta_key character varying(255) DEFAULT NULL::character varying,
    meta_value text
);


ALTER TABLE public.wp_commentmeta OWNER TO postgres;

--
-- Name: wp_commentmeta_meta_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_commentmeta_meta_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_commentmeta_meta_id_seq OWNER TO postgres;

--
-- Name: wp_commentmeta_meta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_commentmeta_meta_id_seq OWNED BY public.wp_commentmeta.meta_id;


--
-- Name: wp_comments; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_comments (
    comment_id bigint NOT NULL,
    comment_post_id bigint DEFAULT 0 NOT NULL,
    comment_author text NOT NULL,
    comment_author_email character varying(100) DEFAULT ''::character varying NOT NULL,
    comment_author_url character varying(200) DEFAULT ''::character varying NOT NULL,
    comment_author_ip character varying(100) DEFAULT ''::character varying NOT NULL,
    comment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    comment_date_gmt timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    comment_content text NOT NULL,
    comment_karma integer DEFAULT 0 NOT NULL,
    comment_approved character varying(20) DEFAULT '1'::character varying NOT NULL,
    comment_agent character varying(255) DEFAULT ''::character varying NOT NULL,
    comment_type character varying(20) DEFAULT 'comment'::character varying NOT NULL,
    comment_parent bigint DEFAULT 0 NOT NULL,
    user_id bigint DEFAULT 0 NOT NULL
);


ALTER TABLE public.wp_comments OWNER TO postgres;

--
-- Name: wp_comments_comment_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_comments_comment_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_comments_comment_id_seq OWNER TO postgres;

--
-- Name: wp_comments_comment_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_comments_comment_id_seq OWNED BY public.wp_comments.comment_id;


--
-- Name: wp_links; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_links (
    link_id bigint NOT NULL,
    link_url character varying(255) DEFAULT ''::character varying NOT NULL,
    link_name character varying(255) DEFAULT ''::character varying NOT NULL,
    link_image character varying(255) DEFAULT ''::character varying NOT NULL,
    link_target character varying(25) DEFAULT ''::character varying NOT NULL,
    link_description character varying(255) DEFAULT ''::character varying NOT NULL,
    link_visible character varying(20) DEFAULT 'Y'::character varying NOT NULL,
    link_owner bigint DEFAULT 1 NOT NULL,
    link_rating integer DEFAULT 0 NOT NULL,
    link_updated timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    link_rel character varying(255) DEFAULT ''::character varying NOT NULL,
    link_notes text NOT NULL,
    link_rss character varying(255) DEFAULT ''::character varying NOT NULL
);


ALTER TABLE public.wp_links OWNER TO postgres;

--
-- Name: wp_links_link_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_links_link_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_links_link_id_seq OWNER TO postgres;

--
-- Name: wp_links_link_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_links_link_id_seq OWNED BY public.wp_links.link_id;


--
-- Name: wp_options; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_options (
    option_id bigint NOT NULL,
    option_name character varying(191) DEFAULT ''::character varying NOT NULL,
    option_value text NOT NULL,
    autoload character varying(20) DEFAULT 'yes'::character varying NOT NULL
);


ALTER TABLE public.wp_options OWNER TO postgres;

--
-- Name: wp_options_option_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_options_option_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_options_option_id_seq OWNER TO postgres;

--
-- Name: wp_options_option_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_options_option_id_seq OWNED BY public.wp_options.option_id;


--
-- Name: wp_postmeta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_postmeta (
    meta_id bigint NOT NULL,
    post_id bigint DEFAULT 0 NOT NULL,
    meta_key character varying(255) DEFAULT NULL::character varying,
    meta_value text
);


ALTER TABLE public.wp_postmeta OWNER TO postgres;

--
-- Name: wp_postmeta_meta_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_postmeta_meta_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_postmeta_meta_id_seq OWNER TO postgres;

--
-- Name: wp_postmeta_meta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_postmeta_meta_id_seq OWNED BY public.wp_postmeta.meta_id;


--
-- Name: wp_posts; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_posts (
    id bigint NOT NULL,
    post_author bigint DEFAULT 0 NOT NULL,
    post_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    post_date_gmt timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    post_content text NOT NULL,
    post_title text NOT NULL,
    post_excerpt text NOT NULL,
    post_status character varying(20) DEFAULT 'publish'::character varying NOT NULL,
    comment_status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    ping_status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    post_password character varying(255) DEFAULT ''::character varying NOT NULL,
    post_name character varying(200) DEFAULT ''::character varying NOT NULL,
    to_ping text NOT NULL,
    pinged text NOT NULL,
    post_modified timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    post_modified_gmt timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    post_content_filtered text NOT NULL,
    post_parent bigint DEFAULT 0 NOT NULL,
    guid character varying(255) DEFAULT ''::character varying NOT NULL,
    menu_order integer DEFAULT 0 NOT NULL,
    post_type character varying(20) DEFAULT 'post'::character varying NOT NULL,
    post_mime_type character varying(100) DEFAULT ''::character varying NOT NULL,
    comment_count bigint DEFAULT 0 NOT NULL
);


ALTER TABLE public.wp_posts OWNER TO postgres;

--
-- Name: wp_posts_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_posts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_posts_id_seq OWNER TO postgres;

--
-- Name: wp_posts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_posts_id_seq OWNED BY public.wp_posts.id;


--
-- Name: wp_term_relationships; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_term_relationships (
    object_id bigint DEFAULT 0 NOT NULL,
    term_taxonomy_id bigint DEFAULT 0 NOT NULL,
    term_order integer DEFAULT 0 NOT NULL
);


ALTER TABLE public.wp_term_relationships OWNER TO postgres;

--
-- Name: wp_term_taxonomy; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_term_taxonomy (
    term_taxonomy_id bigint NOT NULL,
    term_id bigint DEFAULT 0 NOT NULL,
    taxonomy character varying(32) DEFAULT ''::character varying NOT NULL,
    description text NOT NULL,
    parent bigint DEFAULT 0 NOT NULL,
    count bigint DEFAULT 0 NOT NULL
);


ALTER TABLE public.wp_term_taxonomy OWNER TO postgres;

--
-- Name: wp_term_taxonomy_term_taxonomy_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_term_taxonomy_term_taxonomy_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_term_taxonomy_term_taxonomy_id_seq OWNER TO postgres;

--
-- Name: wp_term_taxonomy_term_taxonomy_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_term_taxonomy_term_taxonomy_id_seq OWNED BY public.wp_term_taxonomy.term_taxonomy_id;


--
-- Name: wp_termmeta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_termmeta (
    meta_id bigint NOT NULL,
    term_id bigint DEFAULT 0 NOT NULL,
    meta_key character varying(255) DEFAULT NULL::character varying,
    meta_value text
);


ALTER TABLE public.wp_termmeta OWNER TO postgres;

--
-- Name: wp_termmeta_meta_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_termmeta_meta_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_termmeta_meta_id_seq OWNER TO postgres;

--
-- Name: wp_termmeta_meta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_termmeta_meta_id_seq OWNED BY public.wp_termmeta.meta_id;


--
-- Name: wp_terms; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_terms (
    term_id bigint NOT NULL,
    name character varying(200) DEFAULT ''::character varying NOT NULL,
    slug character varying(200) DEFAULT ''::character varying NOT NULL,
    term_group bigint DEFAULT 0 NOT NULL
);


ALTER TABLE public.wp_terms OWNER TO postgres;

--
-- Name: wp_terms_term_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_terms_term_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_terms_term_id_seq OWNER TO postgres;

--
-- Name: wp_terms_term_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_terms_term_id_seq OWNED BY public.wp_terms.term_id;


--
-- Name: wp_usermeta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_usermeta (
    umeta_id bigint NOT NULL,
    user_id bigint DEFAULT 0 NOT NULL,
    meta_key character varying(255) DEFAULT NULL::character varying,
    meta_value text
);


ALTER TABLE public.wp_usermeta OWNER TO postgres;

--
-- Name: wp_usermeta_umeta_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_usermeta_umeta_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_usermeta_umeta_id_seq OWNER TO postgres;

--
-- Name: wp_usermeta_umeta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_usermeta_umeta_id_seq OWNED BY public.wp_usermeta.umeta_id;


--
-- Name: wp_users; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.wp_users (
    id bigint NOT NULL,
    user_login character varying(60) DEFAULT ''::character varying NOT NULL,
    user_pass character varying(255) DEFAULT ''::character varying NOT NULL,
    user_nicename character varying(50) DEFAULT ''::character varying NOT NULL,
    user_email character varying(100) DEFAULT ''::character varying NOT NULL,
    user_url character varying(100) DEFAULT ''::character varying NOT NULL,
    user_registered timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    user_activation_key character varying(255) DEFAULT ''::character varying NOT NULL,
    user_status integer DEFAULT 0 NOT NULL,
    display_name character varying(250) DEFAULT ''::character varying NOT NULL
);


ALTER TABLE public.wp_users OWNER TO postgres;

--
-- Name: wp_users_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.wp_users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.wp_users_id_seq OWNER TO postgres;

--
-- Name: wp_users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.wp_users_id_seq OWNED BY public.wp_users.id;


--
-- Name: absen_harian id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absen_harian ALTER COLUMN id SET DEFAULT nextval('public.absen_harian_id_seq'::regclass);


--
-- Name: absen_mengajar id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absen_mengajar ALTER COLUMN id SET DEFAULT nextval('public.absen_mengajar_id_seq'::regclass);


--
-- Name: absen_siswa id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absen_siswa ALTER COLUMN id SET DEFAULT nextval('public.absen_siswa_id_seq'::regclass);


--
-- Name: absensi_libur_santri id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absensi_libur_santri ALTER COLUMN id SET DEFAULT nextval('public.absensi_libur_santri_id_seq'::regclass);


--
-- Name: agenda id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.agenda ALTER COLUMN id SET DEFAULT nextval('public.agenda_id_seq'::regclass);


--
-- Name: distribusi_dana id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.distribusi_dana ALTER COLUMN id SET DEFAULT nextval('public.distribusi_dana_id_seq'::regclass);


--
-- Name: evaluasi_diri id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.evaluasi_diri ALTER COLUMN id SET DEFAULT nextval('public.evaluasi_diri_id_seq'::regclass);


--
-- Name: guru id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru ALTER COLUMN id SET DEFAULT nextval('public.guru_id_seq'::regclass);


--
-- Name: guru_unit id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru_unit ALTER COLUMN id SET DEFAULT nextval('public.guru_unit_id_seq'::regclass);


--
-- Name: internal_chat id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.internal_chat ALTER COLUMN id SET DEFAULT nextval('public.internal_chat_id_seq'::regclass);


--
-- Name: jadwal_mengajar id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jadwal_mengajar ALTER COLUMN id SET DEFAULT nextval('public.jadwal_mengajar_id_seq'::regclass);


--
-- Name: jadwal_rutin id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jadwal_rutin ALTER COLUMN id SET DEFAULT nextval('public.jadwal_rutin_id_seq'::regclass);


--
-- Name: kamar id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kamar ALTER COLUMN id SET DEFAULT nextval('public.kamar_id_seq'::regclass);


--
-- Name: kantin id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kantin ALTER COLUMN id SET DEFAULT nextval('public.kantin_id_seq'::regclass);


--
-- Name: kelas id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas ALTER COLUMN id SET DEFAULT nextval('public.kelas_id_seq'::regclass);


--
-- Name: kelas_santri id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas_santri ALTER COLUMN id SET DEFAULT nextval('public.kelas_santri_id_seq'::regclass);


--
-- Name: lokasi_absen id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.lokasi_absen ALTER COLUMN id SET DEFAULT nextval('public.lokasi_absen_id_seq'::regclass);


--
-- Name: master_ekstra id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.master_ekstra ALTER COLUMN id SET DEFAULT nextval('public.master_ekstra_id_seq'::regclass);


--
-- Name: mata_pelajaran id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.mata_pelajaran ALTER COLUMN id SET DEFAULT nextval('public.mata_pelajaran_id_seq'::regclass);


--
-- Name: modul_ajar id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.modul_ajar ALTER COLUMN id SET DEFAULT nextval('public.modul_ajar_id_seq'::regclass);


--
-- Name: nilai id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai ALTER COLUMN id SET DEFAULT nextval('public.nilai_id_seq'::regclass);


--
-- Name: nilai_ekstra id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai_ekstra ALTER COLUMN id SET DEFAULT nextval('public.nilai_ekstra_id_seq'::regclass);


--
-- Name: pelanggaran_santri id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggaran_santri ALTER COLUMN id SET DEFAULT nextval('public.pelanggaran_santri_id_seq'::regclass);


--
-- Name: pemasukan_eksternal id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemasukan_eksternal ALTER COLUMN id SET DEFAULT nextval('public.pemasukan_eksternal_id_seq'::regclass);


--
-- Name: pembayaran id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran ALTER COLUMN id SET DEFAULT nextval('public.pembayaran_id_seq'::regclass);


--
-- Name: pencairan_dana id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pencairan_dana ALTER COLUMN id SET DEFAULT nextval('public.pencairan_dana_id_seq'::regclass);


--
-- Name: pendaftaran_ppdb id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran_ppdb ALTER COLUMN id SET DEFAULT nextval('public.pendaftaran_ppdb_id_seq'::regclass);


--
-- Name: pengajuan_proposal id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengajuan_proposal ALTER COLUMN id SET DEFAULT nextval('public.pengajuan_proposal_id_seq'::regclass);


--
-- Name: pengampu id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu ALTER COLUMN id SET DEFAULT nextval('public.pengampu_id_seq'::regclass);


--
-- Name: pengeluaran_kas id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengeluaran_kas ALTER COLUMN id SET DEFAULT nextval('public.pengeluaran_kas_id_seq'::regclass);


--
-- Name: penggajian id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penggajian ALTER COLUMN id SET DEFAULT nextval('public.penggajian_id_seq'::regclass);


--
-- Name: pengumuman id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengumuman ALTER COLUMN id SET DEFAULT nextval('public.pengumuman_id_seq'::regclass);


--
-- Name: penjengukan_santri id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penjengukan_santri ALTER COLUMN id SET DEFAULT nextval('public.penjengukan_santri_id_seq'::regclass);


--
-- Name: periode_libur id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.periode_libur ALTER COLUMN id SET DEFAULT nextval('public.periode_libur_id_seq'::regclass);


--
-- Name: pesan_pengaduan id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pesan_pengaduan ALTER COLUMN id SET DEFAULT nextval('public.pesan_pengaduan_id_seq'::regclass);


--
-- Name: presensi id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.presensi ALTER COLUMN id SET DEFAULT nextval('public.presensi_id_seq'::regclass);


--
-- Name: prestasi_siswa id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.prestasi_siswa ALTER COLUMN id SET DEFAULT nextval('public.prestasi_siswa_id_seq'::regclass);


--
-- Name: riwayat_uang_saku id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.riwayat_uang_saku ALTER COLUMN id SET DEFAULT nextval('public.riwayat_uang_saku_id_seq'::regclass);


--
-- Name: santri id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri ALTER COLUMN id SET DEFAULT nextval('public.santri_id_seq'::regclass);


--
-- Name: santri_haid id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_haid ALTER COLUMN id SET DEFAULT nextval('public.santri_haid_id_seq'::regclass);


--
-- Name: santri_pulang id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_pulang ALTER COLUMN id SET DEFAULT nextval('public.santri_pulang_id_seq'::regclass);


--
-- Name: santri_sakit id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_sakit ALTER COLUMN id SET DEFAULT nextval('public.santri_sakit_id_seq'::regclass);


--
-- Name: sesi_absensi id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sesi_absensi ALTER COLUMN id SET DEFAULT nextval('public.sesi_absensi_id_seq'::regclass);


--
-- Name: siswa id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.siswa ALTER COLUMN id SET DEFAULT nextval('public.siswa_id_seq'::regclass);


--
-- Name: soal_ujian id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.soal_ujian ALTER COLUMN id SET DEFAULT nextval('public.soal_ujian_id_seq'::regclass);


--
-- Name: tagihan id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tagihan ALTER COLUMN id SET DEFAULT nextval('public.tagihan_id_seq'::regclass);


--
-- Name: tahun_akademik id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tahun_akademik ALTER COLUMN id SET DEFAULT nextval('public.tahun_akademik_id_seq'::regclass);


--
-- Name: unit_pendidikan id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unit_pendidikan ALTER COLUMN id SET DEFAULT nextval('public.unit_pendidikan_id_seq'::regclass);


--
-- Name: user id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public."user" ALTER COLUMN id SET DEFAULT nextval('public.user_id_seq'::regclass);


--
-- Name: wp_commentmeta meta_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_commentmeta ALTER COLUMN meta_id SET DEFAULT nextval('public.wp_commentmeta_meta_id_seq'::regclass);


--
-- Name: wp_comments comment_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_comments ALTER COLUMN comment_id SET DEFAULT nextval('public.wp_comments_comment_id_seq'::regclass);


--
-- Name: wp_links link_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_links ALTER COLUMN link_id SET DEFAULT nextval('public.wp_links_link_id_seq'::regclass);


--
-- Name: wp_options option_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_options ALTER COLUMN option_id SET DEFAULT nextval('public.wp_options_option_id_seq'::regclass);


--
-- Name: wp_postmeta meta_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_postmeta ALTER COLUMN meta_id SET DEFAULT nextval('public.wp_postmeta_meta_id_seq'::regclass);


--
-- Name: wp_posts id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_posts ALTER COLUMN id SET DEFAULT nextval('public.wp_posts_id_seq'::regclass);


--
-- Name: wp_term_taxonomy term_taxonomy_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_term_taxonomy ALTER COLUMN term_taxonomy_id SET DEFAULT nextval('public.wp_term_taxonomy_term_taxonomy_id_seq'::regclass);


--
-- Name: wp_termmeta meta_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_termmeta ALTER COLUMN meta_id SET DEFAULT nextval('public.wp_termmeta_meta_id_seq'::regclass);


--
-- Name: wp_terms term_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_terms ALTER COLUMN term_id SET DEFAULT nextval('public.wp_terms_term_id_seq'::regclass);


--
-- Name: wp_usermeta umeta_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_usermeta ALTER COLUMN umeta_id SET DEFAULT nextval('public.wp_usermeta_umeta_id_seq'::regclass);


--
-- Name: wp_users id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_users ALTER COLUMN id SET DEFAULT nextval('public.wp_users_id_seq'::regclass);


--
-- Name: absen_harian absen_harian_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absen_harian
    ADD CONSTRAINT absen_harian_pkey PRIMARY KEY (id);


--
-- Name: absen_mengajar absen_mengajar_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absen_mengajar
    ADD CONSTRAINT absen_mengajar_pkey PRIMARY KEY (id);


--
-- Name: absen_siswa absen_siswa_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absen_siswa
    ADD CONSTRAINT absen_siswa_pkey PRIMARY KEY (id);


--
-- Name: absensi_libur_santri absensi_libur_santri_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absensi_libur_santri
    ADD CONSTRAINT absensi_libur_santri_pkey PRIMARY KEY (id);


--
-- Name: agenda agenda_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.agenda
    ADD CONSTRAINT agenda_pkey PRIMARY KEY (id);


--
-- Name: distribusi_dana distribusi_dana_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.distribusi_dana
    ADD CONSTRAINT distribusi_dana_pkey PRIMARY KEY (id);


--
-- Name: evaluasi_diri evaluasi_diri_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.evaluasi_diri
    ADD CONSTRAINT evaluasi_diri_pkey PRIMARY KEY (id);


--
-- Name: guru guru_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru
    ADD CONSTRAINT guru_pkey PRIMARY KEY (id);


--
-- Name: guru_unit guru_unit_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru_unit
    ADD CONSTRAINT guru_unit_pkey PRIMARY KEY (id);


--
-- Name: internal_chat internal_chat_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.internal_chat
    ADD CONSTRAINT internal_chat_pkey PRIMARY KEY (id);


--
-- Name: jadwal_mengajar jadwal_mengajar_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jadwal_mengajar
    ADD CONSTRAINT jadwal_mengajar_pkey PRIMARY KEY (id);


--
-- Name: jadwal_rutin jadwal_rutin_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jadwal_rutin
    ADD CONSTRAINT jadwal_rutin_pkey PRIMARY KEY (id);


--
-- Name: kamar kamar_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kamar
    ADD CONSTRAINT kamar_pkey PRIMARY KEY (id);


--
-- Name: kantin kantin_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kantin
    ADD CONSTRAINT kantin_pkey PRIMARY KEY (id);


--
-- Name: kelas kelas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas
    ADD CONSTRAINT kelas_pkey PRIMARY KEY (id);


--
-- Name: kelas_santri kelas_santri_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas_santri
    ADD CONSTRAINT kelas_santri_pkey PRIMARY KEY (id);


--
-- Name: lokasi_absen lokasi_absen_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.lokasi_absen
    ADD CONSTRAINT lokasi_absen_pkey PRIMARY KEY (id);


--
-- Name: master_ekstra master_ekstra_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.master_ekstra
    ADD CONSTRAINT master_ekstra_pkey PRIMARY KEY (id);


--
-- Name: mata_pelajaran mata_pelajaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.mata_pelajaran
    ADD CONSTRAINT mata_pelajaran_pkey PRIMARY KEY (id);


--
-- Name: migration migration_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.migration
    ADD CONSTRAINT migration_pkey PRIMARY KEY (version);


--
-- Name: modul_ajar modul_ajar_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.modul_ajar
    ADD CONSTRAINT modul_ajar_pkey PRIMARY KEY (id);


--
-- Name: nilai_ekstra nilai_ekstra_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai_ekstra
    ADD CONSTRAINT nilai_ekstra_pkey PRIMARY KEY (id);


--
-- Name: nilai nilai_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai
    ADD CONSTRAINT nilai_pkey PRIMARY KEY (id);


--
-- Name: pelanggaran_santri pelanggaran_santri_nomor_pelanggaran_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggaran_santri
    ADD CONSTRAINT pelanggaran_santri_nomor_pelanggaran_key UNIQUE (nomor_pelanggaran);


--
-- Name: pelanggaran_santri pelanggaran_santri_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggaran_santri
    ADD CONSTRAINT pelanggaran_santri_pkey PRIMARY KEY (id);


--
-- Name: pemasukan_eksternal pemasukan_eksternal_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemasukan_eksternal
    ADD CONSTRAINT pemasukan_eksternal_pkey PRIMARY KEY (id);


--
-- Name: pembayaran pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pkey PRIMARY KEY (id);


--
-- Name: pencairan_dana pencairan_dana_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pencairan_dana
    ADD CONSTRAINT pencairan_dana_pkey PRIMARY KEY (id);


--
-- Name: pendaftaran_ppdb pendaftaran_ppdb_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran_ppdb
    ADD CONSTRAINT pendaftaran_ppdb_pkey PRIMARY KEY (id);


--
-- Name: pengajuan_proposal pengajuan_proposal_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengajuan_proposal
    ADD CONSTRAINT pengajuan_proposal_pkey PRIMARY KEY (id);


--
-- Name: pengampu pengampu_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT pengampu_pkey PRIMARY KEY (id);


--
-- Name: pengeluaran_kas pengeluaran_kas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengeluaran_kas
    ADD CONSTRAINT pengeluaran_kas_pkey PRIMARY KEY (id);


--
-- Name: penggajian penggajian_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penggajian
    ADD CONSTRAINT penggajian_pkey PRIMARY KEY (id);


--
-- Name: pengumuman pengumuman_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengumuman
    ADD CONSTRAINT pengumuman_pkey PRIMARY KEY (id);


--
-- Name: penjengukan_santri penjengukan_santri_nomor_kunjungan_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penjengukan_santri
    ADD CONSTRAINT penjengukan_santri_nomor_kunjungan_key UNIQUE (nomor_kunjungan);


--
-- Name: penjengukan_santri penjengukan_santri_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penjengukan_santri
    ADD CONSTRAINT penjengukan_santri_pkey PRIMARY KEY (id);


--
-- Name: periode_libur periode_libur_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.periode_libur
    ADD CONSTRAINT periode_libur_pkey PRIMARY KEY (id);


--
-- Name: pesan_pengaduan pesan_pengaduan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pesan_pengaduan
    ADD CONSTRAINT pesan_pengaduan_pkey PRIMARY KEY (id);


--
-- Name: presensi presensi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.presensi
    ADD CONSTRAINT presensi_pkey PRIMARY KEY (id);


--
-- Name: prestasi_siswa prestasi_siswa_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.prestasi_siswa
    ADD CONSTRAINT prestasi_siswa_pkey PRIMARY KEY (id);


--
-- Name: riwayat_uang_saku riwayat_uang_saku_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.riwayat_uang_saku
    ADD CONSTRAINT riwayat_uang_saku_pkey PRIMARY KEY (id);


--
-- Name: santri_haid santri_haid_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_haid
    ADD CONSTRAINT santri_haid_pkey PRIMARY KEY (id);


--
-- Name: santri santri_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri
    ADD CONSTRAINT santri_pkey PRIMARY KEY (id);


--
-- Name: santri_pulang santri_pulang_nomor_surat_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_pulang
    ADD CONSTRAINT santri_pulang_nomor_surat_key UNIQUE (nomor_surat);


--
-- Name: santri_pulang santri_pulang_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_pulang
    ADD CONSTRAINT santri_pulang_pkey PRIMARY KEY (id);


--
-- Name: santri_sakit santri_sakit_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_sakit
    ADD CONSTRAINT santri_sakit_pkey PRIMARY KEY (id);


--
-- Name: sesi_absensi sesi_absensi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sesi_absensi
    ADD CONSTRAINT sesi_absensi_pkey PRIMARY KEY (id);


--
-- Name: siswa siswa_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.siswa
    ADD CONSTRAINT siswa_pkey PRIMARY KEY (id);


--
-- Name: soal_ujian soal_ujian_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.soal_ujian
    ADD CONSTRAINT soal_ujian_pkey PRIMARY KEY (id);


--
-- Name: tagihan tagihan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tagihan
    ADD CONSTRAINT tagihan_pkey PRIMARY KEY (id);


--
-- Name: tahun_akademik tahun_akademik_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tahun_akademik
    ADD CONSTRAINT tahun_akademik_pkey PRIMARY KEY (id);


--
-- Name: guru uk_guru_nip; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru
    ADD CONSTRAINT uk_guru_nip UNIQUE (nip);


--
-- Name: guru_unit uk_guru_unit_unik_guru_unit; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru_unit
    ADD CONSTRAINT uk_guru_unit_unik_guru_unit UNIQUE (guru_id, unit_id);


--
-- Name: kelas_santri uk_kelas_santri_unik_kelas_santri; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas_santri
    ADD CONSTRAINT uk_kelas_santri_unik_kelas_santri UNIQUE (kelas_id, santri_id);


--
-- Name: pendaftaran_ppdb uk_pendaftaran_ppdb_no_pendaftaran; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran_ppdb
    ADD CONSTRAINT uk_pendaftaran_ppdb_no_pendaftaran UNIQUE (no_pendaftaran);


--
-- Name: santri uk_santri_barcode; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri
    ADD CONSTRAINT uk_santri_barcode UNIQUE (barcode);


--
-- Name: santri uk_santri_nis; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri
    ADD CONSTRAINT uk_santri_nis UNIQUE (nis);


--
-- Name: santri uk_santri_nisn; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri
    ADD CONSTRAINT uk_santri_nisn UNIQUE (nisn);


--
-- Name: user uk_user_email; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public."user"
    ADD CONSTRAINT uk_user_email UNIQUE (email);


--
-- Name: user uk_user_password_reset_token; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public."user"
    ADD CONSTRAINT uk_user_password_reset_token UNIQUE (password_reset_token);


--
-- Name: user uk_user_username; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public."user"
    ADD CONSTRAINT uk_user_username UNIQUE (username);


--
-- Name: wp_options uk_wp_options_option_name; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_options
    ADD CONSTRAINT uk_wp_options_option_name UNIQUE (option_name);


--
-- Name: wp_term_taxonomy uk_wp_term_taxonomy_term_id_taxonomy; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_term_taxonomy
    ADD CONSTRAINT uk_wp_term_taxonomy_term_id_taxonomy UNIQUE (term_id, taxonomy);


--
-- Name: absensi_libur_santri unique_periode_santri; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absensi_libur_santri
    ADD CONSTRAINT unique_periode_santri UNIQUE (periode_libur_id, santri_id);


--
-- Name: unit_pendidikan unit_pendidikan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unit_pendidikan
    ADD CONSTRAINT unit_pendidikan_pkey PRIMARY KEY (id);


--
-- Name: user user_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public."user"
    ADD CONSTRAINT user_pkey PRIMARY KEY (id);


--
-- Name: wp_commentmeta wp_commentmeta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_commentmeta
    ADD CONSTRAINT wp_commentmeta_pkey PRIMARY KEY (meta_id);


--
-- Name: wp_comments wp_comments_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_comments
    ADD CONSTRAINT wp_comments_pkey PRIMARY KEY (comment_id);


--
-- Name: wp_links wp_links_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_links
    ADD CONSTRAINT wp_links_pkey PRIMARY KEY (link_id);


--
-- Name: wp_options wp_options_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_options
    ADD CONSTRAINT wp_options_pkey PRIMARY KEY (option_id);


--
-- Name: wp_postmeta wp_postmeta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_postmeta
    ADD CONSTRAINT wp_postmeta_pkey PRIMARY KEY (meta_id);


--
-- Name: wp_posts wp_posts_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_posts
    ADD CONSTRAINT wp_posts_pkey PRIMARY KEY (id);


--
-- Name: wp_term_relationships wp_term_relationships_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_term_relationships
    ADD CONSTRAINT wp_term_relationships_pkey PRIMARY KEY (object_id, term_taxonomy_id);


--
-- Name: wp_term_taxonomy wp_term_taxonomy_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_term_taxonomy
    ADD CONSTRAINT wp_term_taxonomy_pkey PRIMARY KEY (term_taxonomy_id);


--
-- Name: wp_termmeta wp_termmeta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_termmeta
    ADD CONSTRAINT wp_termmeta_pkey PRIMARY KEY (meta_id);


--
-- Name: wp_terms wp_terms_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_terms
    ADD CONSTRAINT wp_terms_pkey PRIMARY KEY (term_id);


--
-- Name: wp_usermeta wp_usermeta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_usermeta
    ADD CONSTRAINT wp_usermeta_pkey PRIMARY KEY (umeta_id);


--
-- Name: wp_users wp_users_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.wp_users
    ADD CONSTRAINT wp_users_pkey PRIMARY KEY (id);


--
-- Name: idx_abs_libur_kembali; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_abs_libur_kembali ON public.absensi_libur_santri USING btree (status_kembali);


--
-- Name: idx_abs_libur_periode; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_abs_libur_periode ON public.absensi_libur_santri USING btree (periode_libur_id);


--
-- Name: idx_abs_libur_pulang; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_abs_libur_pulang ON public.absensi_libur_santri USING btree (status_pulang);


--
-- Name: idx_abs_libur_santri; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_abs_libur_santri ON public.absensi_libur_santri USING btree (santri_id);


--
-- Name: idx_agenda_unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_agenda_unit_id ON public.agenda USING btree (unit_id);


--
-- Name: idx_evaluasi_diri_idx-evaluasi_diri-guru_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_evaluasi_diri_idx-evaluasi_diri-guru_id" ON public.evaluasi_diri USING btree (guru_id);


--
-- Name: idx_evaluasi_diri_idx-evaluasi_diri-tahun_akademik_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_evaluasi_diri_idx-evaluasi_diri-tahun_akademik_id" ON public.evaluasi_diri USING btree (tahun_akademik_id);


--
-- Name: idx_guru_idx-guru-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_guru_idx-guru-unit_id" ON public.guru USING btree (unit_id);


--
-- Name: idx_internal_chat_created_at; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_internal_chat_created_at ON public.internal_chat USING btree (created_at);


--
-- Name: idx_internal_chat_is_read; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_internal_chat_is_read ON public.internal_chat USING btree (is_read);


--
-- Name: idx_internal_chat_receiver; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_internal_chat_receiver ON public.internal_chat USING btree (receiver_id);


--
-- Name: idx_internal_chat_sender; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_internal_chat_sender ON public.internal_chat USING btree (sender_id);


--
-- Name: idx_kantin_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_kantin_status ON public.kantin USING btree (status_aktif);


--
-- Name: idx_kantin_user; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_kantin_user ON public.kantin USING btree (user_id);


--
-- Name: idx_kelas_idx-kelas-guru_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_kelas_idx-kelas-guru_id" ON public.kelas USING btree (guru_id);


--
-- Name: idx_kelas_idx-kelas-tahun_akademik_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_kelas_idx-kelas-tahun_akademik_id" ON public.kelas USING btree (tahun_akademik_id);


--
-- Name: idx_kelas_idx-kelas-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_kelas_idx-kelas-unit_id" ON public.kelas USING btree (unit_id);


--
-- Name: idx_mata_pelajaran_idx-mata_pelajaran-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_mata_pelajaran_idx-mata_pelajaran-unit_id" ON public.mata_pelajaran USING btree (unit_id);


--
-- Name: idx_nilai_idx-nilai-pengampu_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_nilai_idx-nilai-pengampu_id" ON public.nilai USING btree (pengampu_id);


--
-- Name: idx_nilai_idx-nilai-santri_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_nilai_idx-nilai-santri_id" ON public.nilai USING btree (santri_id);


--
-- Name: idx_pelanggaran_santri_santri_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pelanggaran_santri_santri_id ON public.pelanggaran_santri USING btree (santri_id);


--
-- Name: idx_pelanggaran_santri_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pelanggaran_santri_status ON public.pelanggaran_santri USING btree (status_penyelesaian);


--
-- Name: idx_pelanggaran_santri_tanggal; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pelanggaran_santri_tanggal ON public.pelanggaran_santri USING btree (tanggal_pelanggaran);


--
-- Name: idx_pembayaran_tagihan_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pembayaran_tagihan_id ON public.pembayaran USING btree (tagihan_id);


--
-- Name: idx_pengampu_idx-pengampu-guru_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_pengampu_idx-pengampu-guru_id" ON public.pengampu USING btree (guru_id);


--
-- Name: idx_pengampu_idx-pengampu-kelas_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_pengampu_idx-pengampu-kelas_id" ON public.pengampu USING btree (kelas_id);


--
-- Name: idx_pengampu_idx-pengampu-mata_pelajaran_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_pengampu_idx-pengampu-mata_pelajaran_id" ON public.pengampu USING btree (mata_pelajaran_id);


--
-- Name: idx_pengampu_idx-pengampu-tahun_akademik_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_pengampu_idx-pengampu-tahun_akademik_id" ON public.pengampu USING btree (tahun_akademik_id);


--
-- Name: idx_pengampu_idx-pengampu-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_pengampu_idx-pengampu-unit_id" ON public.pengampu USING btree (unit_id);


--
-- Name: idx_penjengukan_santri_santri_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_penjengukan_santri_santri_id ON public.penjengukan_santri USING btree (santri_id);


--
-- Name: idx_penjengukan_santri_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_penjengukan_santri_status ON public.penjengukan_santri USING btree (status);


--
-- Name: idx_penjengukan_santri_waktu_masuk; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_penjengukan_santri_waktu_masuk ON public.penjengukan_santri USING btree (waktu_masuk);


--
-- Name: idx_periode_libur_kategori; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_periode_libur_kategori ON public.periode_libur USING btree (kategori);


--
-- Name: idx_periode_libur_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_periode_libur_status ON public.periode_libur USING btree (status_aktif);


--
-- Name: idx_periode_libur_tgl; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_periode_libur_tgl ON public.periode_libur USING btree (tanggal_mulai, tanggal_selesai);


--
-- Name: idx_pesan_pengaduan_created_at; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pesan_pengaduan_created_at ON public.pesan_pengaduan USING btree (created_at);


--
-- Name: idx_pesan_pengaduan_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pesan_pengaduan_status ON public.pesan_pengaduan USING btree (status);


--
-- Name: idx_ppdb_token_daftar_ulang; Type: INDEX; Schema: public; Owner: postgres
--

CREATE UNIQUE INDEX idx_ppdb_token_daftar_ulang ON public.pendaftaran_ppdb USING btree (token_daftar_ulang) WHERE (token_daftar_ulang IS NOT NULL);


--
-- Name: idx_presensi_idx-presensi-santri_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_presensi_idx-presensi-santri_id" ON public.presensi USING btree (santri_id);


--
-- Name: idx_presensi_idx-presensi-sesi_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_presensi_idx-presensi-sesi_id" ON public.presensi USING btree (sesi_id);


--
-- Name: idx_santri_fk_santri_kelas; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_fk_santri_kelas ON public.santri USING btree (kelas_id);


--
-- Name: idx_santri_haid_santri; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_haid_santri ON public.santri_haid USING btree (santri_id);


--
-- Name: idx_santri_haid_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_haid_status ON public.santri_haid USING btree (status);


--
-- Name: idx_santri_haid_tanggal; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_haid_tanggal ON public.santri_haid USING btree (tanggal_mulai, tanggal_selesai);


--
-- Name: idx_santri_idx-santri-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_santri_idx-santri-unit_id" ON public.santri USING btree (unit_id);


--
-- Name: idx_santri_pulang_santri; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_pulang_santri ON public.santri_pulang USING btree (santri_id);


--
-- Name: idx_santri_pulang_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_pulang_status ON public.santri_pulang USING btree (status);


--
-- Name: idx_santri_pulang_tgl_pulang; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_pulang_tgl_pulang ON public.santri_pulang USING btree (tanggal_pulang);


--
-- Name: idx_santri_pulang_tgl_rencana; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_pulang_tgl_rencana ON public.santri_pulang USING btree (tanggal_kembali_rencana);


--
-- Name: idx_santri_sakit_santri; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_sakit_santri ON public.santri_sakit USING btree (santri_id);


--
-- Name: idx_santri_sakit_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_sakit_status ON public.santri_sakit USING btree (status);


--
-- Name: idx_santri_sakit_tanggal; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_santri_sakit_tanggal ON public.santri_sakit USING btree (tanggal_mulai, tanggal_selesai);


--
-- Name: idx_sesi_absensi_idx-sesi_absensi-pengampu_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_sesi_absensi_idx-sesi_absensi-pengampu_id" ON public.sesi_absensi USING btree (pengampu_id);


--
-- Name: idx_sesi_absensi_idx-sesi_absensi-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_sesi_absensi_idx-sesi_absensi-unit_id" ON public.sesi_absensi USING btree (unit_id);


--
-- Name: idx_soal_guru; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_soal_guru ON public.soal_ujian USING btree (guru_id);


--
-- Name: idx_soal_jenis; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_soal_jenis ON public.soal_ujian USING btree (jenis_ujian, semester);


--
-- Name: idx_soal_mapel; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_soal_mapel ON public.soal_ujian USING btree (mata_pelajaran_id);


--
-- Name: idx_soal_unit; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_soal_unit ON public.soal_ujian USING btree (unit_id);


--
-- Name: idx_tahun_akademik_idx-tahun_akademik-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_tahun_akademik_idx-tahun_akademik-unit_id" ON public.tahun_akademik USING btree (unit_id);


--
-- Name: idx_user_idx-user-unit_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "idx_user_idx-user-unit_id" ON public."user" USING btree (unit_id);


--
-- Name: idx_wp_commentmeta_comment_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_commentmeta_comment_id ON public.wp_commentmeta USING btree (comment_id);


--
-- Name: idx_wp_commentmeta_meta_key; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_commentmeta_meta_key ON public.wp_commentmeta USING btree (meta_key);


--
-- Name: idx_wp_comments_comment_approved_date_gmt; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_comments_comment_approved_date_gmt ON public.wp_comments USING btree (comment_approved, comment_date_gmt);


--
-- Name: idx_wp_comments_comment_author_email; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_comments_comment_author_email ON public.wp_comments USING btree (comment_author_email);


--
-- Name: idx_wp_comments_comment_date_gmt; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_comments_comment_date_gmt ON public.wp_comments USING btree (comment_date_gmt);


--
-- Name: idx_wp_comments_comment_parent; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_comments_comment_parent ON public.wp_comments USING btree (comment_parent);


--
-- Name: idx_wp_comments_comment_post_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_comments_comment_post_id ON public.wp_comments USING btree (comment_post_id);


--
-- Name: idx_wp_links_link_visible; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_links_link_visible ON public.wp_links USING btree (link_visible);


--
-- Name: idx_wp_options_autoload; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_options_autoload ON public.wp_options USING btree (autoload);


--
-- Name: idx_wp_postmeta_meta_key; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_postmeta_meta_key ON public.wp_postmeta USING btree (meta_key);


--
-- Name: idx_wp_postmeta_post_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_postmeta_post_id ON public.wp_postmeta USING btree (post_id);


--
-- Name: idx_wp_posts_post_author; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_posts_post_author ON public.wp_posts USING btree (post_author);


--
-- Name: idx_wp_posts_post_name; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_posts_post_name ON public.wp_posts USING btree (post_name);


--
-- Name: idx_wp_posts_post_parent; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_posts_post_parent ON public.wp_posts USING btree (post_parent);


--
-- Name: idx_wp_posts_type_status_author; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_posts_type_status_author ON public.wp_posts USING btree (post_type, post_status, post_author);


--
-- Name: idx_wp_posts_type_status_date; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_posts_type_status_date ON public.wp_posts USING btree (post_type, post_status, post_date, id);


--
-- Name: idx_wp_term_relationships_term_taxonomy_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_term_relationships_term_taxonomy_id ON public.wp_term_relationships USING btree (term_taxonomy_id);


--
-- Name: idx_wp_term_taxonomy_taxonomy; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_term_taxonomy_taxonomy ON public.wp_term_taxonomy USING btree (taxonomy);


--
-- Name: idx_wp_termmeta_meta_key; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_termmeta_meta_key ON public.wp_termmeta USING btree (meta_key);


--
-- Name: idx_wp_termmeta_term_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_termmeta_term_id ON public.wp_termmeta USING btree (term_id);


--
-- Name: idx_wp_terms_name; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_terms_name ON public.wp_terms USING btree (name);


--
-- Name: idx_wp_terms_slug; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_terms_slug ON public.wp_terms USING btree (slug);


--
-- Name: idx_wp_usermeta_meta_key; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_usermeta_meta_key ON public.wp_usermeta USING btree (meta_key);


--
-- Name: idx_wp_usermeta_user_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_usermeta_user_id ON public.wp_usermeta USING btree (user_id);


--
-- Name: idx_wp_users_user_email; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_users_user_email ON public.wp_users USING btree (user_email);


--
-- Name: idx_wp_users_user_login_key; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_users_user_login_key ON public.wp_users USING btree (user_login);


--
-- Name: idx_wp_users_user_nicename; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_wp_users_user_nicename ON public.wp_users USING btree (user_nicename);


--
-- Name: evaluasi_diri fk-evaluasi_diri-guru_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.evaluasi_diri
    ADD CONSTRAINT "fk-evaluasi_diri-guru_id" FOREIGN KEY (guru_id) REFERENCES public.guru(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: evaluasi_diri fk-evaluasi_diri-tahun_akademik_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.evaluasi_diri
    ADD CONSTRAINT "fk-evaluasi_diri-tahun_akademik_id" FOREIGN KEY (tahun_akademik_id) REFERENCES public.tahun_akademik(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: guru fk-guru-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.guru
    ADD CONSTRAINT "fk-guru-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: kelas fk-kelas-guru_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas
    ADD CONSTRAINT "fk-kelas-guru_id" FOREIGN KEY (guru_id) REFERENCES public.guru(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: kelas fk-kelas-tahun_akademik_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas
    ADD CONSTRAINT "fk-kelas-tahun_akademik_id" FOREIGN KEY (tahun_akademik_id) REFERENCES public.tahun_akademik(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: kelas fk-kelas-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelas
    ADD CONSTRAINT "fk-kelas-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: mata_pelajaran fk-mata_pelajaran-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.mata_pelajaran
    ADD CONSTRAINT "fk-mata_pelajaran-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: nilai fk-nilai-pengampu_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai
    ADD CONSTRAINT "fk-nilai-pengampu_id" FOREIGN KEY (pengampu_id) REFERENCES public.pengampu(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: nilai fk-nilai-santri_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai
    ADD CONSTRAINT "fk-nilai-santri_id" FOREIGN KEY (santri_id) REFERENCES public.santri(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: pengampu fk-pengampu-guru_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT "fk-pengampu-guru_id" FOREIGN KEY (guru_id) REFERENCES public.guru(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: pengampu fk-pengampu-kelas_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT "fk-pengampu-kelas_id" FOREIGN KEY (kelas_id) REFERENCES public.kelas(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: pengampu fk-pengampu-mata_pelajaran_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT "fk-pengampu-mata_pelajaran_id" FOREIGN KEY (mata_pelajaran_id) REFERENCES public.mata_pelajaran(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: pengampu fk-pengampu-tahun_akademik_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT "fk-pengampu-tahun_akademik_id" FOREIGN KEY (tahun_akademik_id) REFERENCES public.tahun_akademik(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: pengampu fk-pengampu-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT "fk-pengampu-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: presensi fk-presensi-santri_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.presensi
    ADD CONSTRAINT "fk-presensi-santri_id" FOREIGN KEY (santri_id) REFERENCES public.santri(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: presensi fk-presensi-sesi_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.presensi
    ADD CONSTRAINT "fk-presensi-sesi_id" FOREIGN KEY (sesi_id) REFERENCES public.sesi_absensi(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: santri fk-santri-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri
    ADD CONSTRAINT "fk-santri-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sesi_absensi fk-sesi_absensi-pengampu_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sesi_absensi
    ADD CONSTRAINT "fk-sesi_absensi-pengampu_id" FOREIGN KEY (pengampu_id) REFERENCES public.pengampu(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sesi_absensi fk-sesi_absensi-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sesi_absensi
    ADD CONSTRAINT "fk-sesi_absensi-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: tahun_akademik fk-tahun_akademik-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tahun_akademik
    ADD CONSTRAINT "fk-tahun_akademik-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: user fk-user-unit_id; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public."user"
    ADD CONSTRAINT "fk-user-unit_id" FOREIGN KEY (unit_id) REFERENCES public.unit_pendidikan(id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: absensi_libur_santri fk_abs_libur_periode; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absensi_libur_santri
    ADD CONSTRAINT fk_abs_libur_periode FOREIGN KEY (periode_libur_id) REFERENCES public.periode_libur(id) ON DELETE CASCADE;


--
-- Name: absensi_libur_santri fk_abs_libur_santri; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.absensi_libur_santri
    ADD CONSTRAINT fk_abs_libur_santri FOREIGN KEY (santri_id) REFERENCES public.santri(id) ON DELETE CASCADE;


--
-- Name: santri fk_santri_kelas; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri
    ADD CONSTRAINT fk_santri_kelas FOREIGN KEY (kelas_id) REFERENCES public.kelas(id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: pelanggaran_santri pelanggaran_santri_petugas_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggaran_santri
    ADD CONSTRAINT pelanggaran_santri_petugas_id_fkey FOREIGN KEY (petugas_id) REFERENCES public."user"(id) ON DELETE SET NULL;


--
-- Name: pelanggaran_santri pelanggaran_santri_santri_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggaran_santri
    ADD CONSTRAINT pelanggaran_santri_santri_id_fkey FOREIGN KEY (santri_id) REFERENCES public.santri(id) ON DELETE CASCADE;


--
-- Name: pembayaran pembayaran_ibfk_1; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_ibfk_1 FOREIGN KEY (tagihan_id) REFERENCES public.tagihan(id) ON DELETE CASCADE;


--
-- Name: penjengukan_santri penjengukan_santri_petugas_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penjengukan_santri
    ADD CONSTRAINT penjengukan_santri_petugas_id_fkey FOREIGN KEY (petugas_id) REFERENCES public."user"(id) ON DELETE SET NULL;


--
-- Name: penjengukan_santri penjengukan_santri_santri_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penjengukan_santri
    ADD CONSTRAINT penjengukan_santri_santri_id_fkey FOREIGN KEY (santri_id) REFERENCES public.santri(id) ON DELETE CASCADE;


--
-- Name: santri_pulang santri_pulang_santri_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.santri_pulang
    ADD CONSTRAINT santri_pulang_santri_id_fkey FOREIGN KEY (santri_id) REFERENCES public.santri(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict FrhZbGKnJ8hNT6WRd1RgWZQhURg8J4eyuIVVdXOZcn4a4trCDWC2VGjQg1EaQMD



-- ============================================================================
-- AUDIT HARDENING SCHEMA EXTENSIONS (Sync with m261122_120000 & m261122_120500)
-- ============================================================================
ALTER TABLE santri ADD COLUMN IF NOT EXISTS limit_harian_uang_saku INTEGER NOT NULL DEFAULT 0;
ALTER TABLE santri ADD COLUMN IF NOT EXISTS user_id INTEGER NULL;
ALTER TABLE santri ADD COLUMN IF NOT EXISTS dapur_id INTEGER NULL;
ALTER TABLE santri ALTER COLUMN pin_transaksi TYPE VARCHAR(255);
ALTER TABLE santri ALTER COLUMN pin_transaksi DROP DEFAULT;
ALTER TABLE sesi_absensi ADD COLUMN IF NOT EXISTS dapur_id INTEGER NULL;

DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_santri_saldo_nonneg') THEN
        ALTER TABLE santri ADD CONSTRAINT chk_santri_saldo_nonneg CHECK (saldo_uang_saku >= 0);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_santri_limit_nonneg') THEN
        ALTER TABLE santri ADD CONSTRAINT chk_santri_limit_nonneg CHECK (limit_harian_uang_saku >= 0);
    END IF;
END $$;

CREATE TABLE IF NOT EXISTS app_setting (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at INTEGER NULL
);

CREATE TABLE IF NOT EXISTS dapur (
    id SERIAL PRIMARY KEY,
    kode_dapur VARCHAR(30) NOT NULL UNIQUE,
    nama_dapur VARCHAR(120) NOT NULL,
    lokasi VARCHAR(150),
    jenis_gender VARCHAR(10) DEFAULT 'Putra',
    penanggung_jawab VARCHAR(100),
    kapasitas INTEGER DEFAULT 100,
    status_aktif SMALLINT DEFAULT 1,
    keterangan TEXT,
    created_at INTEGER,
    updated_at INTEGER
);

CREATE TABLE IF NOT EXISTS tingkatan_quran (
    id SERIAL PRIMARY KEY,
    nama_tingkatan VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) DEFAULT 'Al-Quran',
    urutan INTEGER DEFAULT 1,
    deskripsi TEXT,
    status_aktif SMALLINT DEFAULT 1,
    created_at INTEGER,
    updated_at INTEGER
);

CREATE INDEX IF NOT EXISTS idx_santri_unit_aktif ON santri (unit_id, status_aktif);
CREATE INDEX IF NOT EXISTS idx_santri_user_id ON santri (user_id);
CREATE INDEX IF NOT EXISTS idx_santri_nis ON santri (nis);
CREATE INDEX IF NOT EXISTS idx_presensi_sesi_santri ON presensi (sesi_id, santri_id);
CREATE INDEX IF NOT EXISTS idx_presensi_waktu_scan ON presensi (waktu_scan);
CREATE INDEX IF NOT EXISTS idx_tagihan_santri_status ON tagihan (santri_id, status_tagihan);
CREATE INDEX IF NOT EXISTS idx_pembayaran_order_id ON pembayaran (order_id);
CREATE INDEX IF NOT EXISTS idx_pembayaran_tagihan_id ON pembayaran (tagihan_id);
CREATE INDEX IF NOT EXISTS idx_riwayat_uang_saku_santri_id ON riwayat_uang_saku (santri_id);
CREATE INDEX IF NOT EXISTS idx_riwayat_uang_saku_kantin ON riwayat_uang_saku (kantin_id);
CREATE INDEX IF NOT EXISTS idx_nilai_pengampu_santri ON nilai (pengampu_id, santri_id);
CREATE INDEX IF NOT EXISTS idx_kelas_santri_kelas_santri ON kelas_santri (kelas_id, santri_id);
