--
-- PostgreSQL database dump
--

\restrict 5rPFl5FusLLf2GTokJ27DFOC7LTD5iSR6GfKScShZANsAJxdkPZ8IgyB5baIkhn

-- Dumped from database version 17.6
-- Dumped by pg_dump version 17.6

-- Started on 2026-05-01 20:02:02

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

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 224 (class 1259 OID 33075)
-- Name: cart_items; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.cart_items (
    cart_item_id integer NOT NULL,
    user_id integer,
    product_id integer,
    quantity integer DEFAULT 1 NOT NULL,
    added_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.cart_items OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 33074)
-- Name: cart_items_cart_item_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.cart_items_cart_item_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.cart_items_cart_item_id_seq OWNER TO postgres;

--
-- TOC entry 4980 (class 0 OID 0)
-- Dependencies: 223
-- Name: cart_items_cart_item_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.cart_items_cart_item_id_seq OWNED BY public.cart_items.cart_item_id;


--
-- TOC entry 220 (class 1259 OID 33052)
-- Name: categories; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.categories (
    category_id integer NOT NULL,
    name character varying(255) NOT NULL,
    icon_class character varying(100) DEFAULT 'fas fa-layer-group'::character varying
);


ALTER TABLE public.categories OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 33051)
-- Name: categories_category_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.categories_category_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.categories_category_id_seq OWNER TO postgres;

--
-- TOC entry 4981 (class 0 OID 0)
-- Dependencies: 219
-- Name: categories_category_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.categories_category_id_seq OWNED BY public.categories.category_id;


--
-- TOC entry 228 (class 1259 OID 33107)
-- Name: order_items; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.order_items (
    order_item_id integer NOT NULL,
    order_id integer,
    product_id integer,
    quantity integer NOT NULL,
    price numeric(10,2) NOT NULL
);


ALTER TABLE public.order_items OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 33106)
-- Name: order_items_order_item_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.order_items_order_item_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.order_items_order_item_id_seq OWNER TO postgres;

--
-- TOC entry 4982 (class 0 OID 0)
-- Dependencies: 227
-- Name: order_items_order_item_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.order_items_order_item_id_seq OWNED BY public.order_items.order_item_id;


--
-- TOC entry 226 (class 1259 OID 33094)
-- Name: orders; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.orders (
    order_id integer NOT NULL,
    user_id integer,
    total numeric(12,2) NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    completed_at timestamp without time zone,
    confirmed_at timestamp without time zone,
    ready_for_pickup_at timestamp without time zone,
    cancelled_at timestamp without time zone,
    phone character varying(20),
    pickup_date date,
    student_id character varying(50)
);


ALTER TABLE public.orders OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 33093)
-- Name: orders_order_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.orders_order_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.orders_order_id_seq OWNER TO postgres;

--
-- TOC entry 4983 (class 0 OID 0)
-- Dependencies: 225
-- Name: orders_order_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.orders_order_id_seq OWNED BY public.orders.order_id;


--
-- TOC entry 222 (class 1259 OID 33059)
-- Name: products; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.products (
    product_id integer NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    price numeric(10,2) DEFAULT 0 NOT NULL,
    image_url character varying(1024),
    category_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    stock_quantity integer DEFAULT 0,
    CONSTRAINT products_stock_quantity_check CHECK ((stock_quantity >= 0))
);


ALTER TABLE public.products OWNER TO postgres;

--
-- TOC entry 221 (class 1259 OID 33058)
-- Name: products_product_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.products_product_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.products_product_id_seq OWNER TO postgres;

--
-- TOC entry 4984 (class 0 OID 0)
-- Dependencies: 221
-- Name: products_product_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.products_product_id_seq OWNED BY public.products.product_id;


--
-- TOC entry 230 (class 1259 OID 33125)
-- Name: slider_slides; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.slider_slides (
    slide_id integer NOT NULL,
    product_id integer,
    heading character varying(255) NOT NULL,
    subheading character varying(255),
    image_url character varying(255) NOT NULL,
    btn_text character varying(50) DEFAULT 'Shop Now'::character varying,
    btn_link character varying(255),
    display_order integer DEFAULT 0,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    is_active integer DEFAULT 1
);


ALTER TABLE public.slider_slides OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 33124)
-- Name: slider_slides_slide_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.slider_slides_slide_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.slider_slides_slide_id_seq OWNER TO postgres;

--
-- TOC entry 4985 (class 0 OID 0)
-- Dependencies: 229
-- Name: slider_slides_slide_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.slider_slides_slide_id_seq OWNED BY public.slider_slides.slide_id;


--
-- TOC entry 218 (class 1259 OID 33039)
-- Name: users; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.users (
    user_id integer NOT NULL,
    email character varying(255) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(255),
    role character varying(50) DEFAULT 'customer'::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.users OWNER TO postgres;

--
-- TOC entry 217 (class 1259 OID 33038)
-- Name: users_user_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.users_user_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.users_user_id_seq OWNER TO postgres;

--
-- TOC entry 4986 (class 0 OID 0)
-- Dependencies: 217
-- Name: users_user_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.users_user_id_seq OWNED BY public.users.user_id;


--
-- TOC entry 4781 (class 2604 OID 33078)
-- Name: cart_items cart_item_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cart_items ALTER COLUMN cart_item_id SET DEFAULT nextval('public.cart_items_cart_item_id_seq'::regclass);


--
-- TOC entry 4775 (class 2604 OID 33055)
-- Name: categories category_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories ALTER COLUMN category_id SET DEFAULT nextval('public.categories_category_id_seq'::regclass);


--
-- TOC entry 4787 (class 2604 OID 33110)
-- Name: order_items order_item_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.order_items ALTER COLUMN order_item_id SET DEFAULT nextval('public.order_items_order_item_id_seq'::regclass);


--
-- TOC entry 4784 (class 2604 OID 33097)
-- Name: orders order_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.orders ALTER COLUMN order_id SET DEFAULT nextval('public.orders_order_id_seq'::regclass);


--
-- TOC entry 4777 (class 2604 OID 33062)
-- Name: products product_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.products ALTER COLUMN product_id SET DEFAULT nextval('public.products_product_id_seq'::regclass);


--
-- TOC entry 4788 (class 2604 OID 33128)
-- Name: slider_slides slide_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.slider_slides ALTER COLUMN slide_id SET DEFAULT nextval('public.slider_slides_slide_id_seq'::regclass);


--
-- TOC entry 4772 (class 2604 OID 33042)
-- Name: users user_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users ALTER COLUMN user_id SET DEFAULT nextval('public.users_user_id_seq'::regclass);


--
-- TOC entry 4968 (class 0 OID 33075)
-- Dependencies: 224
-- Data for Name: cart_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.cart_items (cart_item_id, user_id, product_id, quantity, added_at) FROM stdin;
43	9	2	2	2025-12-13 22:08:22.546418
125	1	1	1	2026-01-04 22:55:21.912905
127	1	5	1	2026-01-04 22:55:26.01921
128	1	6	1	2026-01-04 22:55:28.653029
129	1	2	1	2026-01-04 22:55:34.063577
42	9	3	1	2025-12-13 22:08:21.04935
\.


--
-- TOC entry 4964 (class 0 OID 33052)
-- Dependencies: 220
-- Data for Name: categories; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.categories (category_id, name, icon_class) FROM stdin;
1	Electronics	fas fa-laptop
2	Fashion	fas fa-star
3	Home & Living	fas fa-couch
4	Accessories	fas fa-headphones
9	Food	fas fa-utensils
\.


--
-- TOC entry 4972 (class 0 OID 33107)
-- Dependencies: 228
-- Data for Name: order_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.order_items (order_item_id, order_id, product_id, quantity, price) FROM stdin;
1	1	1	1	299.99
2	9	5	1	25.00
3	9	10	1	85.00
4	10	10	1	85.00
5	11	5	1	25.00
6	11	6	1	180.00
7	12	10	1	85.00
8	13	6	1	180.00
9	14	10	2	85.00
10	15	4	1	999.00
11	16	10	1	85.00
12	16	6	1	180.00
13	17	5	1	25.00
14	17	1	1	299.99
15	18	6	1	180.00
16	19	3	2	350.00
17	19	10	1	85.00
18	20	9	1	45.00
19	21	9	1	45.00
23	23	2	6	149.50
24	23	4	1	999.00
25	23	9	1	45.00
26	23	10	2	85.00
27	28	6	1	180.00
28	29	2	1	149.50
29	29	6	2	180.00
30	30	\N	1	254.00
41	33	6	2	180.00
42	33	3	7	350.00
43	33	1	1	299.99
44	33	2	2	149.50
45	33	5	1	25.00
46	34	6	1	180.00
47	34	1	1	299.99
48	34	2	1	149.50
49	34	5	1	25.00
50	34	\N	1	23.00
51	35	1	5	299.99
21	22	3	23	350.00
22	22	6	7	180.00
54	37	6	2	180.00
55	38	22	1	561.00
56	39	1	2	299.99
\.


--
-- TOC entry 4970 (class 0 OID 33094)
-- Dependencies: 226
-- Data for Name: orders; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.orders (order_id, user_id, total, created_at, status, completed_at, confirmed_at, ready_for_pickup_at, cancelled_at, phone, pickup_date, student_id) FROM stdin;
23	1	2111.00	2025-12-21 16:28:18.050996	cancelled	\N	\N	\N	2025-12-26 16:38:43.685482	\N	\N	\N
27	1	6563.99	2025-12-25 21:38:19.044566	cancelled	\N	\N	\N	2025-12-26 16:32:58.49446	\N	\N	\N
30	12	254.00	2026-01-02 17:53:28.586489	completed	2026-01-06 17:10:33.080206	\N	\N	\N	\N	\N	\N
33	1	3433.99	2026-01-04 22:20:54.716558	cancelled_admin	2026-01-06 19:27:52.273476	2026-01-06 19:52:28.41995	2026-01-06 19:52:27.803499	2026-01-06 17:12:31.214754	\N	\N	\N
1	2	299.99	2025-12-03 15:01:57.691811	pending	\N	\N	\N	\N	\N	\N	\N
34	1	677.49	2026-01-04 22:40:23.766534	ready_for_pickup	2026-01-06 22:03:05.240551	2026-01-06 19:58:14.274285	2026-01-06 22:02:56.866513	2026-01-06 21:55:03.668409	asd	2026-01-24	asd
28	1	180.00	2025-12-25 21:54:00.882425	pending	\N	2026-01-06 19:17:28.225865	2026-01-06 19:17:27.806826	\N	\N	\N	\N
2	\N	0.00	2025-12-03 19:18:55.980154	pending	\N	\N	\N	\N	\N	\N	\N
3	\N	0.00	2025-12-04 00:25:52.601607	pending	\N	\N	\N	\N	\N	\N	\N
4	\N	0.00	2025-12-04 00:25:54.193727	pending	\N	\N	\N	\N	\N	\N	\N
5	\N	0.00	2025-12-04 00:25:54.834597	pending	\N	\N	\N	\N	\N	\N	\N
6	\N	0.00	2025-12-04 00:25:55.145638	pending	\N	\N	\N	\N	\N	\N	\N
7	\N	0.00	2025-12-04 00:26:31.705219	pending	\N	\N	\N	\N	\N	\N	\N
8	\N	0.00	2025-12-04 00:33:31.524326	pending	\N	\N	\N	\N	\N	\N	\N
9	\N	110.00	2025-12-04 00:43:11.20475	pending	\N	\N	\N	\N	\N	\N	\N
10	\N	85.00	2025-12-04 00:59:13.450693	pending	\N	\N	\N	\N	\N	\N	\N
11	\N	205.00	2025-12-04 01:02:36.44568	pending	\N	\N	\N	\N	\N	\N	\N
12	\N	85.00	2025-12-04 01:03:31.432822	pending	\N	\N	\N	\N	\N	\N	\N
13	\N	180.00	2025-12-04 12:02:32.709564	pending	\N	\N	\N	\N	\N	\N	\N
17	\N	324.99	2025-12-04 13:14:30.026829	pending	\N	\N	\N	\N	\N	\N	\N
18	\N	180.00	2025-12-04 13:17:45.946175	pending	\N	\N	\N	\N	\N	\N	\N
19	\N	785.00	2025-12-11 03:20:46.471439	pending	\N	\N	\N	\N	\N	\N	\N
20	\N	45.00	2025-12-11 03:21:03.469255	pending	\N	\N	\N	\N	\N	\N	\N
21	\N	45.00	2025-12-11 09:55:13.516024	pending	\N	\N	\N	\N	\N	\N	\N
35	1	1499.95	2026-01-04 22:41:55.733005	ready_for_pickup	2026-01-06 22:05:10.000805	2026-01-06 22:05:04.478319	2026-01-06 22:05:03.15447	2026-01-06 21:59:37.199646	asd	2026-01-23	asd
14	6	170.00	2025-12-04 12:40:47.60439	pending	2025-12-31 15:07:57.932515	\N	\N	\N	\N	\N	\N
37	13	360.00	2026-01-22 21:50:43.608446	pending	\N	\N	\N	\N	9952228535	2026-01-25	56777
38	14	561.00	2026-01-22 21:56:57.781557	pending	\N	\N	\N	\N	125	2026-01-30	123
39	13	599.98	2026-01-22 21:58:56.840528	pending	\N	\N	\N	\N	985258886	2026-01-24	36688543
24	1	50150.50	2025-12-21 19:38:48.080776	completed	2026-01-02 20:27:23.607643	2026-01-02 20:26:19.950606	2026-01-02 20:27:08.838469	2025-12-31 15:07:40.833226	\N	\N	\N
29	1	509.50	2025-12-26 17:06:02.180137	confirmed	2026-01-02 20:01:25.180069	2026-01-02 20:33:14.115043	2025-12-30 17:43:33.656295	2025-12-30 22:13:29.753328	\N	\N	\N
22	1	9310.00	2025-12-20 20:13:22.07145	pending	\N	\N	\N	2025-12-31 11:14:34.507994	\N	\N	\N
16	6	265.00	2025-12-04 12:43:50.702081	pending	\N	\N	\N	\N	\N	\N	\N
15	6	999.00	2025-12-04 12:41:21.822202	pending	\N	2025-12-30 14:04:44.712739	\N	\N	\N	\N	\N
\.


--
-- TOC entry 4966 (class 0 OID 33059)
-- Dependencies: 222
-- Data for Name: products; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.products (product_id, name, description, price, image_url, category_id, created_at, stock_quantity) FROM stdin;
10	Running Sneakers	Lightweight running shoes with foam cushioning.	85.00	https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&q=80	2	2025-12-03 15:01:57.691811	0
2	Minimalist Wrist Watch	Elegant analog watch with leather strap. Water resistant.	149.50	https://images.unsplash.com/photo-1524805444758-089113d48a6d?w=500&q=80	4	2025-12-03 15:01:57.691811	59
5	Cotton Crew Neck T-Shirt	100% organic cotton basic tee. Comfortable fit.	25.00	https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=500&q=80	2	2025-12-03 15:01:57.691811	35
3	Ergonomic Office Chair	Breathable mesh chair with lumbar support for long work hours.	350.00	https://images.unsplash.com/photo-1505843490538-5133c6c7d0e1?w=500&q=80	3	2025-12-03 15:01:57.691811	0
6	Leather Weekend Bag	Durable leather travel bag with multiple compartments.	180.00	https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&q=80	2	2025-12-03 15:01:57.691811	44
22	asd	asd	561.00	https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&q=80	1	2026-01-22 21:12:10.162494	48
1	Premium Wireless Headphones	Noise cancelling over-ear headphones with 40h battery life.	299.99	https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&q=80	1	2025-12-03 15:01:57.691811	43
4	Smartphone 14 Pro	Latest generation smartphone with pro camera system.	999.00	https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=500&q=80	1	2025-12-03 15:01:57.691811	0
9	Ceramic Coffee Mug Set	Set of 4 handcrafted ceramic mugs in pastel colors.	45.00	https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=500&q=80	3	2025-12-03 15:01:57.691811	0
\.


--
-- TOC entry 4974 (class 0 OID 33125)
-- Dependencies: 230
-- Data for Name: slider_slides; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.slider_slides (slide_id, product_id, heading, subheading, image_url, btn_text, btn_link, display_order, created_at, is_active) FROM stdin;
2	4	Smartphone 14 Pro	Latest generation smartphone with pro camera system.	https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=500&q=80	Shop Now	product.php?id=4	0	2025-12-11 01:16:25.809109	1
3	9	Ceramic Coffee Mug Set	Set of 4 handcrafted ceramic mugs in pastel colors.	https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=500&q=80	Shop Now	product.php?id=9	0	2025-12-11 01:16:29.99484	1
4	2	Minimalist Wrist Watch	Elegant analog watch with leather strap. Water resistant.	https://images.unsplash.com/photo-1524805444758-089113d48a6d?w=500&q=80	Shop Now	product.php?id=2	0	2025-12-11 01:16:34.807563	1
6	10	Running Sneakers	Lightweight running shoes with foam cushioning.	https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&q=80	Shop Now	product.php?id=10	0	2025-12-11 01:16:43.366766	1
5	1	Premium Wireless Headphones	Noise cancelling over-ear headphones with 40h battery life.	https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&q=80	Shop Now	product.php?id=1	0	2025-12-11 01:16:39.071319	1
8	5	asd	100% organic cotton basic tee. Comfortable fit.	https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=500&q=80	Shop Now	product.php?id=5	0	2026-01-02 20:34:54.968001	0
\.


--
-- TOC entry 4962 (class 0 OID 33039)
-- Dependencies: 218
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.users (user_id, email, password_hash, full_name, role, created_at) FROM stdin;
1	admin@example.com	$2y$10$q1Vx/mayhmltcoFEQfFVauz58HSHYN2eELmemR3lww2L2rpcukPeG	Super admin	admin	2025-12-20 19:57:40.841945
2	user@example.com	$2y$10$V30KQXGwSjpjUiYJx1B/ruY8a3VDp1UqvK2lNytB2kol.bGaasCZ.	John Doe	admin	2025-12-03 15:01:57.691811
6	sarvar@gmail.com	$2y$10$KzrxwTJ8cXRm7kScyF2DvupDa5XJfGGn5XkBz99FVaPh/BXAtanP.	sarik	customer	2025-12-04 12:40:29.328952
7	ascda@a.com	$2y$10$.37dn0hOFOfn7LmfBIR0puZQDKHew0s9ZdyZsIAvWQGErOezBhp6W	asdcsa	customer	2025-12-11 11:28:14.267054
8	shoxa@example.com	$2y$10$KeSPJSmI9fWdW1vyvu7CU.UG6wUghZtHfA3iUlYpw1Tmoq0ovIhH.	Shoxrux	customer	2025-12-11 12:09:41.849151
9	shoxa@gmail.com	$2y$10$ziygnZecTQxp.pgOVluoD.olJ7sSSt9gDE2UKdBu7aIQVd5eylrFq	Shoxa	customer	2025-12-13 22:08:02.982442
10	asdf@gmail.com	$2y$10$fsxX9tlitaDnUVNaSBQwo.OpBW/h4UbnLSrbWrAo3pmw3wIFESVoG	asdf	customer	2025-12-15 22:56:55.361326
12	asd@com.com	$2y$10$LUTPC2lhHGeK3gwG/e8rleuQn6GsQigfP1dek8uMOjXu1mtTVcnUW	asd	customer	2026-01-02 17:53:04.648752
13	xggxff@gcgui.com	$2y$10$/.fUtb8znlv4rMwcvxgrWu8fGHO4uxqp2agK33siTht491/pol4Bu	Xusha	customer	2026-01-22 21:42:01.766487
14	asd@gmail.com	$2y$10$R8PbnSM6W9Durdc1V6mfD.EEhTxTlZ7soY68KLOzWTlRlkrzNHvqS	Asd	customer	2026-01-22 21:56:07.391986
\.


--
-- TOC entry 4987 (class 0 OID 0)
-- Dependencies: 223
-- Name: cart_items_cart_item_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.cart_items_cart_item_id_seq', 132, true);


--
-- TOC entry 4988 (class 0 OID 0)
-- Dependencies: 219
-- Name: categories_category_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.categories_category_id_seq', 9, true);


--
-- TOC entry 4989 (class 0 OID 0)
-- Dependencies: 227
-- Name: order_items_order_item_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.order_items_order_item_id_seq', 56, true);


--
-- TOC entry 4990 (class 0 OID 0)
-- Dependencies: 225
-- Name: orders_order_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.orders_order_id_seq', 39, true);


--
-- TOC entry 4991 (class 0 OID 0)
-- Dependencies: 221
-- Name: products_product_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.products_product_id_seq', 22, true);


--
-- TOC entry 4992 (class 0 OID 0)
-- Dependencies: 229
-- Name: slider_slides_slide_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.slider_slides_slide_id_seq', 8, true);


--
-- TOC entry 4993 (class 0 OID 0)
-- Dependencies: 217
-- Name: users_user_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.users_user_id_seq', 14, true);


--
-- TOC entry 4803 (class 2606 OID 33082)
-- Name: cart_items cart_items_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cart_items
    ADD CONSTRAINT cart_items_pkey PRIMARY KEY (cart_item_id);


--
-- TOC entry 4799 (class 2606 OID 33057)
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (category_id);


--
-- TOC entry 4807 (class 2606 OID 33112)
-- Name: order_items order_items_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_pkey PRIMARY KEY (order_item_id);


--
-- TOC entry 4805 (class 2606 OID 33100)
-- Name: orders orders_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_pkey PRIMARY KEY (order_id);


--
-- TOC entry 4801 (class 2606 OID 33068)
-- Name: products products_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (product_id);


--
-- TOC entry 4809 (class 2606 OID 33135)
-- Name: slider_slides slider_slides_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.slider_slides
    ADD CONSTRAINT slider_slides_pkey PRIMARY KEY (slide_id);


--
-- TOC entry 4795 (class 2606 OID 33050)
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- TOC entry 4797 (class 2606 OID 33048)
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (user_id);


--
-- TOC entry 4811 (class 2606 OID 33088)
-- Name: cart_items cart_items_product_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cart_items
    ADD CONSTRAINT cart_items_product_id_fkey FOREIGN KEY (product_id) REFERENCES public.products(product_id) ON DELETE CASCADE;


--
-- TOC entry 4812 (class 2606 OID 33083)
-- Name: cart_items cart_items_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cart_items
    ADD CONSTRAINT cart_items_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(user_id) ON DELETE CASCADE;


--
-- TOC entry 4814 (class 2606 OID 33113)
-- Name: order_items order_items_order_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_order_id_fkey FOREIGN KEY (order_id) REFERENCES public.orders(order_id) ON DELETE CASCADE;


--
-- TOC entry 4815 (class 2606 OID 33118)
-- Name: order_items order_items_product_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_product_id_fkey FOREIGN KEY (product_id) REFERENCES public.products(product_id) ON DELETE SET NULL;


--
-- TOC entry 4813 (class 2606 OID 33101)
-- Name: orders orders_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(user_id) ON DELETE SET NULL;


--
-- TOC entry 4810 (class 2606 OID 33069)
-- Name: products products_category_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_category_id_fkey FOREIGN KEY (category_id) REFERENCES public.categories(category_id) ON DELETE SET NULL;


-- Completed on 2026-05-01 20:02:02

--
-- PostgreSQL database dump complete
--

\unrestrict 5rPFl5FusLLf2GTokJ27DFOC7LTD5iSR6GfKScShZANsAJxdkPZ8IgyB5baIkhn

