--
-- PostgreSQL database dump
--

\restrict 0Wm0m5WDXh1bUPAj5kQFomUnBq8kqOVUtUVmPUqlPc8uMgdJtvukf5nTorMEbPT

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
-- Data for Name: personas; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (1, 'Juan Alberto', 'Piguave Loor', '1203574901', '1985-03-12', '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (2, 'María Fernanda', 'Zambrano Vera', '0923456781', '1990-07-25', '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (3, 'José Andrés', 'Piguave López', '1309876542', '1995-11-02', '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (4, 'Carla Daniela', 'Mendoza Ríos', '0102938475', '1998-01-30', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (5, 'Marc Aaron', 'Andrés Roldán', '2313043486', '1971-05-26', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (6, 'Marina Vera', 'Valdivia Castañeda', '5865924587', '1968-08-10', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (7, 'María Pilar Omar', 'Muro Puig', '4353733473', '1977-08-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (8, 'José Guillem', 'Arredondo Rosario', '3387600434', '1984-09-30', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (9, 'Nadia Andrea', 'Pereira Saldaña', '5154765800', '2006-04-10', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (10, 'Dario Rubén', 'Fierro Arevalo', '6348457242', '1979-03-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (11, 'Olga Valentina', 'Padilla Verduzco', '5656347339', '1990-10-21', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (12, 'Olivia Elena', 'Zelaya Montañez', '5061973838', '2006-02-15', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (13, 'Paola Iván', 'Tafoya Magaña', '2421685743', '2003-12-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (14, 'Gabriela Elsa', 'Ríos Prieto', '2808458542', '2006-08-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (15, 'Naia Laia', 'Padilla Roque', '0234948924', '1996-04-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (16, 'Cristian José Antonio', 'Alejandro Puga', '1137440478', '2004-10-11', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (17, 'Carlota Mario', 'Gurule Vela', '6690697230', '1969-01-07', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (18, 'Eric Rosario', 'Henríquez Marroquín', '9041852173', '1982-02-24', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (19, 'Pablo Joel', 'Redondo García', '1267176315', '1979-07-14', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (20, 'Nicolás Lucía', 'Otero Esteban', '9517846653', '1997-06-17', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (21, 'Santiago Verónica', 'Franco Rubio', '8296484763', '1995-08-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (22, 'Alejandro Jaime', 'Portillo Haro', '0361587438', '1984-11-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (23, 'Yago Ángela', 'Carrión Roldán', '1091882520', '2005-05-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (24, 'Noelia Gabriela', 'Mendoza Crespo', '9118654232', '1988-05-17', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (25, 'Malak Laura', 'Sierra Serrano', '7014937564', '1991-02-10', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (26, 'Inmaculada Luna', 'Carrión Solorzano', '1870241424', '2005-07-23', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (27, 'Abril Andrés', 'Avilés Martínez', '4441470414', '2003-09-19', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (28, 'Andrea Álvaro', 'Zamora Rosas', '3013695376', '1994-05-31', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (29, 'Laura Ainhoa', 'Lira Arroyo', '0862313921', '2006-03-31', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (30, 'José Manuel Aitor', 'Pabón Alcaráz', '5483096180', '1990-06-15', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (31, 'Ainara Ángeles', 'Morán Briones', '0564707956', '1984-07-04', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (32, 'Vera Noa', 'Tórrez Bueno', '3285178676', '1995-10-22', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (33, 'Ariadna Mario', 'Herrera Correa', '8236531692', '1994-12-09', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (34, 'Lara José Antonio', 'Lorenzo Sauceda', '8185349739', '2001-01-03', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (35, 'Joel Francisca', 'Rosales Téllez', '5339028327', '1995-03-01', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (36, 'Biel Daniel', 'Sáez Villanueva', '4840609517', '2000-03-29', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (37, 'Adam Carlos', 'Alemán Santana', '0720358877', '1981-02-03', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (38, 'Jon Amparo', 'Rocha Cintrón', '5241554018', '1978-06-02', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (39, 'Marta María Dolores', 'Apodaca Rey', '1402527317', '1975-06-24', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (40, 'Guillem Eduardo', 'Ochoa Reyna', '3127070658', '1973-09-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (41, 'Ona Jon', 'Vila Padilla', '2855453834', '1967-05-31', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (42, 'César Unai', 'Enríquez Rodríquez', '2671230409', '1990-04-17', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (43, 'Raquel Carlota', 'Tirado Delrío', '7016794445', '1980-05-20', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.personas (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) VALUES (44, 'Lorena Gonzalo', 'Terán Lomeli', '6515747809', '1980-06-08', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);


--
-- Data for Name: rol_opciones; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.rol_opciones (id_opcion, nombre_opcion, ruta, icono, orden, created_at, updated_at) VALUES (1, 'Bienvenida', '/bienvenida', 'home', 10, '2026-12-06 12:07:37-05', '2026-12-06 12:07:37-05');
INSERT INTO public.rol_opciones (id_opcion, nombre_opcion, ruta, icono, orden, created_at, updated_at) VALUES (2, 'Dashboard', '/dashboard', 'chart', 20, '2026-12-06 12:07:37-05', '2026-12-06 12:07:37-05');
INSERT INTO public.rol_opciones (id_opcion, nombre_opcion, ruta, icono, orden, created_at, updated_at) VALUES (3, 'Usuarios', '/usuarios', 'users', 30, '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05');
INSERT INTO public.rol_opciones (id_opcion, nombre_opcion, ruta, icono, orden, created_at, updated_at) VALUES (4, 'Carga masiva', '/carga-masiva', 'upload', 40, '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05');


--
-- Data for Name: roles; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.roles (id_rol, rol_name, descripcion, created_at, updated_at) VALUES (1, 'Administrador', 'Gestiona usuarios comunes, cargas masivas e indicadores', '2026-12-06 12:07:37-05', '2026-12-06 12:07:37-05');
INSERT INTO public.roles (id_rol, rol_name, descripcion, created_at, updated_at) VALUES (2, 'Usuario', 'Usuario comun: gestiona solo sus datos', '2026-12-06 12:07:37-05', '2026-12-06 12:07:37-05');


--
-- Data for Name: rol_rol_opciones; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.rol_rol_opciones (id_rol, id_opcion) VALUES (1, 1);
INSERT INTO public.rol_rol_opciones (id_rol, id_opcion) VALUES (2, 1);
INSERT INTO public.rol_rol_opciones (id_rol, id_opcion) VALUES (1, 2);
INSERT INTO public.rol_rol_opciones (id_rol, id_opcion) VALUES (1, 3);
INSERT INTO public.rol_rol_opciones (id_rol, id_opcion) VALUES (2, 3);
INSERT INTO public.rol_rol_opciones (id_rol, id_opcion) VALUES (1, 4);


--
-- Data for Name: usuarios; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (1, 'Admin2026', '$2y$12$3AFs3B2YUndeOFeNpacN9u65YPIJQcECzJiKpVCriKnTb2TxbStmK', 'jpiguavel@mail.com', false, 1, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (2, 'Soporte2026', '$2y$12$KR1pSsEYCUnPg3unAnAv7utRvgLKf83Fl1i2T.YxJQrUAOKRC5O0G', 'mzambranov@mail.com', false, 2, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', '2026-12-06 12:07:38-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (3, 'Usuario2026', '$2y$12$hEh2u2u4yHnLyHPLJUdNluu02UVc0pRc2/y1a9k/Be6HcPy1ZtonG', 'jpiguavel1@mail.com', false, 3, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (4, 'Bloqueado2026', '$2y$12$2JawrLE7ETUfXOZlLl7AdO19u9DKkQJE8yteMcCvQqIX0KbX2avg2', 'cmendozar@mail.com', false, 4, 'BLOQUEADO', 3, '2026-12-06 11:07:39-05', NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (5, 'Demo0001X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'mandresr@mail.com', false, 5, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (6, 'Demo0002X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'mvaldiviac@mail.com', false, 6, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (8, 'Demo0004X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'jarredondor@mail.com', false, 8, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (9, 'Demo0005X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'npereiras@mail.com', false, 9, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (10, 'Demo0006X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'dfierroa@mail.com', false, 10, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (11, 'Demo0007X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'opadillav@mail.com', false, 11, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (12, 'Demo0008X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'ozelayam@mail.com', false, 12, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (13, 'Demo0009X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'ptafoyam@mail.com', false, 13, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (14, 'Demo0010X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'griosp@mail.com', false, 14, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (15, 'Demo0011X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'npadillar@mail.com', false, 15, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (18, 'Demo0014X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'ehenriquezm@mail.com', false, 18, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (19, 'Demo0015X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'predondog@mail.com', false, 19, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (20, 'Demo0016X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'noteroe@mail.com', false, 20, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (21, 'Demo0017X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'sfrancor@mail.com', false, 21, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (22, 'Demo0018X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'aportilloh@mail.com', false, 22, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (23, 'Demo0019X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'ycarrionr@mail.com', false, 23, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (24, 'Demo0020X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'nmendozac@mail.com', false, 24, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (25, 'Demo0021X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'msierras@mail.com', false, 25, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (26, 'Demo0022X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'icarrions@mail.com', false, 26, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (27, 'Demo0023X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'aavilesm@mail.com', false, 27, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (28, 'Demo0024X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'azamorar@mail.com', false, 28, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (29, 'Demo0025X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'lliraa@mail.com', false, 29, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (30, 'Demo0026X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'jpabona@mail.com', false, 30, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (31, 'Demo0027X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'amoranb@mail.com', false, 31, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (32, 'Demo0028X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'vtorrezb@mail.com', false, 32, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (33, 'Demo0029X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'aherrerac@mail.com', false, 33, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (34, 'Demo0030X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'llorenzos@mail.com', false, 34, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (35, 'Demo0031X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'jrosalest@mail.com', false, 35, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (36, 'Demo0032X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'bsaezv@mail.com', false, 36, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (37, 'Demo0033X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'aalemans@mail.com', false, 37, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (38, 'Demo0034X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'jrochac@mail.com', false, 38, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (39, 'Demo0035X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'mapodacar@mail.com', false, 39, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (40, 'Demo0036X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'gochoar@mail.com', false, 40, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (41, 'Demo0037X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'ovilap@mail.com', false, 41, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (42, 'Demo0038X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'cenriquezr@mail.com', false, 42, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (43, 'Demo0039X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'rtiradod@mail.com', false, 43, 'ACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (16, 'Demo0012X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'calejandrop@mail.com', false, 16, 'INACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (17, 'Demo0013X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'cgurulev@mail.com', false, 17, 'INACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (7, 'Demo0003X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'mmurop@mail.com', false, 7, 'INACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);
INSERT INTO public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, failed_attempts, blocked_at, last_login_at, password_changed_at, created_at, updated_at, deleted_at) VALUES (44, 'Demo0040X', '$2y$12$o0d61aeaSThAGQUkAKcGfesCMXIcMrSzhB207Dsi3YW4bTYJyChn2', 'lteranl@mail.com', false, 44, 'INACTIVO', 0, NULL, NULL, '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', '2026-12-06 12:07:39-05', NULL);


--
-- Data for Name: rol_usuarios; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (1, 1);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (1, 2);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 3);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 4);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 5);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 6);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 7);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 8);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 9);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 10);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 11);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 12);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 13);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 14);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 15);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 16);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 17);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 18);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 19);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 20);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 21);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 22);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 23);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 24);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 25);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 26);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 27);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 28);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 29);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 30);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 31);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 32);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 33);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 34);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 35);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 36);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 37);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 38);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 39);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 40);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 41);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 42);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 43);
INSERT INTO public.rol_usuarios (id_rol, id_usuario) VALUES (2, 44);


--
-- Name: personas_id_persona_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.personas_id_persona_seq', 44, true);


--
-- Name: rol_opciones_id_opcion_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.rol_opciones_id_opcion_seq', 4, true);


--
-- Name: roles_id_rol_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.roles_id_rol_seq', 2, true);


--
-- Name: usuarios_id_usuario_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.usuarios_id_usuario_seq', 44, true);


--
-- PostgreSQL database dump complete
--

\unrestrict 0Wm0m5WDXh1bUPAj5kQFomUnBq8kqOVUtUVmPUqlPc8uMgdJtvukf5nTorMEbPT

