-- =====================================================================
--  BENCH WARRIORS · Datos de prueba
--  Ejecutar DESPUÉS de 01_esquema.sql (que deja las tablas vacías).
--
--  Todos los usuarios tienen la contraseña:  bench1234
--  'admin' es administrador (revisa las recetas y rutas que suben los usuarios).
--  El usuario con id 1 (deniiiss.utl) es el que se usa por defecto
--  mientras el login no esté conectado.
--
--  Las fechas son relativas a NOW() para que "últimos entrenamientos"
--  y "últimas comidas" salgan siempre recientes.
-- =====================================================================

USE benchwarriors;

-- ---------- Usuarios ----------
INSERT INTO usuarios (id_usuario, nombre_usuario, nombre, email, password_hash, rol, perfil, objetivo, es_pro, bio, localidad, puntos, racha_actual, racha_maxima, fecha_alta) VALUES
(1, 'deniiiss.utl',     'Denis',  'denis@benchwarriors.test',  '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'user',  'gymbro', 'volumen',    FALSE, 'Hola, soy Denis y esta es una prueba de descripción :)', 'Utiel',    840,  5, 12, NOW() - INTERVAL 120 DAY),
(2, 'marcosllorente14', 'Marcos', 'marcos@benchwarriors.test', '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'user',  'gymbro', 'definicion', TRUE,  'Cardio por la mañana, hierro por la tarde.',              'Requena', 1520, 14, 30, NOW() - INTERVAL 200 DAY),
(3, 'marc_pubill',      'Marc',   'marc@benchwarriors.test',   '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'user',  'runner', 'mantener',   FALSE, 'Corriendo entre viñedos los findes.',                      'Requena', 1210,  8, 21, NOW() - INTERVAL 150 DAY),
(4, 'koke6',            'Koke',   'koke@benchwarriors.test',   '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'user',  'gymbro', 'volumen',    FALSE, 'Pierna todos los días. Bueno, casi.',                      'Utiel',    990,  3,  9, NOW() - INTERVAL 90 DAY),
(5, 'lucia.fit',        'Lucía',  'lucia@benchwarriors.test',  '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'user',  'gymbro', 'definicion', TRUE,  'Entrenadora personal. Pregúntame lo que quieras.',         'Valencia', 2310, 40, 40, NOW() - INTERVAL 300 DAY),
(6, 'sara_runner',      'Sara',   'sara@benchwarriors.test',   '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'user',  'runner', 'mantener',   FALSE, NULL,                                                       'Chiva',    460,  0,  6, NOW() - INTERVAL 30 DAY),
(7, 'admin',            'Admin',  'admin@benchwarriors.test',  '$2y$10$x6gHRlG4y72Sl80vHYOkvuhdP/9rLXjRuBGz.pZG0Uuy3FbZIbkte', 'admin', 'gymbro', NULL,         FALSE, 'Cuenta de administración.',                                NULL,         0,  0,  0, NOW() - INTERVAL 365 DAY);

-- ---------- Amistades ----------
-- Denis es amigo de Marcos, Marc y Koke; Lucía le ha mandado solicitud (pendiente).
INSERT INTO amistades (id_usuario, id_amigo, estado, fecha) VALUES
(1, 2, 'aceptada',  NOW() - INTERVAL 100 DAY),
(3, 1, 'aceptada',  NOW() - INTERVAL 80 DAY),
(1, 4, 'aceptada',  NOW() - INTERVAL 60 DAY),
(5, 1, 'pendiente', NOW() - INTERVAL 2 DAY),
(2, 3, 'aceptada',  NOW() - INTERVAL 140 DAY),
(6, 2, 'rechazada', NOW() - INTERVAL 20 DAY);

-- ---------- Ejercicios ----------
INSERT INTO ejercicios (id_ejercicio, nombre, grupo_muscular, icono, descripcion, tecnica) VALUES
(1,  'Press de banca',          'Pecho',    'banco',     'Empuje horizontal tumbado en banco plano con barra.',           'Escápulas juntas, pies firmes en el suelo y baja la barra a la altura del esternón.'),
(2,  'Press inclinado con mancuernas', 'Pecho', 'banco', 'Press en banco inclinado a 30-45º con mancuernas.',            'No bloquees los codos arriba y controla la bajada.'),
(3,  'Curl de bíceps',          'Bíceps',   'mancuerna', 'Flexión de codo con mancuernas, de pie.',                       'Codos pegados al cuerpo, sin balancear la espalda.'),
(4,  'Press militar',           'Hombro',   'mancuerna', 'Empuje vertical por encima de la cabeza.',                      'Abdomen apretado y sin arquear la zona lumbar.'),
(5,  'Remo con mancuerna',      'Espalda',  'mancuerna', 'Tirón horizontal a una mano apoyado en banco.',                 'Lleva el codo hacia la cadera, no hacia el techo.'),
(6,  'Swing con pesa rusa',     'Glúteo',   'pesa_rusa', 'Movimiento explosivo de cadera con kettlebell.',                'La fuerza sale de la cadera, no de los brazos.'),
(7,  'Goblet squat',            'Pierna',   'pesa_rusa', 'Sentadilla sujetando la pesa rusa delante del pecho.',          'Rodillas en la línea de los pies y espalda recta.'),
(8,  'Hip thrust',              'Glúteo',   'banco',     'Extensión de cadera con la espalda apoyada en banco.',          'Barbilla al pecho y aprieta glúteo arriba un segundo.'),
(9,  'Bicicleta estática',      'Cardio',   'cardio',    'Cardio de intensidad moderada.',                                NULL),
(10, 'Burpees',                 'Cardio',   'cardio',    'Ejercicio de cuerpo completo de alta intensidad.',              'Aterriza suave y mantén el core activo.'),
(11, 'Plancha',                 'Core',     'tiempo',    'Isométrico de abdomen apoyado en antebrazos.',                  'Cuerpo en línea recta, sin hundir la cadera.'),
(12, 'Sentadilla isométrica',   'Pierna',   'tiempo',    'Mantener la sentadilla contra la pared.',                       'Muslos paralelos al suelo.');

-- ---------- Rutinas ----------
INSERT INTO rutinas (id_rutina, id_usuario, nombre, orden, dia_semana) VALUES
(1, 1, 'Pecho y bíceps',  1, 1),
(2, 1, 'Pierna y glúteo', 2, 2),
(3, 1, 'Espalda y hombro',3, 4),
(4, 1, 'Full body + core',4, 5),
(5, 2, 'Torso',           1, 1),
(6, 2, 'Pierna',          2, 3);

INSERT INTO rutina_ejercicios (id_rutina, id_ejercicio, orden, series, repeticiones, descanso_seg) VALUES
-- Día 1 de Denis
(1, 1, 1, 4, 10, 90), (1, 2, 2, 3, 12, 90), (1, 3, 3, 3, 12, 60), (1, 9, 4, 1, 10, 0), (1, 11, 5, 3, 45, 30),
-- Día 2
(2, 7, 1, 4, 12, 90), (2, 8, 2, 4, 10, 90), (2, 6, 3, 3, 15, 60), (2, 12, 4, 3, 40, 45),
-- Día 3
(3, 5, 1, 4, 10, 90), (3, 4, 2, 4, 10, 90), (3, 3, 3, 3, 12, 60), (3, 9, 4, 1, 15, 0),
-- Día 4
(4, 1, 1, 3, 10, 90), (4, 6, 2, 3, 15, 60), (4, 10, 3, 3, 12, 45), (4, 7, 4, 3, 12, 60), (4, 11, 5, 3, 60, 30),
-- Rutinas de Marcos
(5, 1, 1, 4, 8, 120), (5, 5, 2, 4, 10, 90), (5, 4, 3, 3, 10, 90),
(6, 7, 1, 4, 12, 90), (6, 8, 2, 4, 10, 90), (6, 9, 3, 1, 20, 0);

-- ---------- Entrenamientos ----------
INSERT INTO entrenamientos (id_entrenamiento, id_usuario, id_rutina, fecha, duracion_min, notas) VALUES
(1, 1, 1, NOW() - INTERVAL 8 DAY, 62, NULL),
(2, 1, 2, NOW() - INTERVAL 7 DAY, 55, 'Pierna muerta.'),
(3, 1, 3, NOW() - INTERVAL 5 DAY, 58, NULL),
(4, 1, 4, NOW() - INTERVAL 4 DAY, 70, 'Nuevo récord en banca'),
(5, 1, 1, NOW() - INTERVAL 1 DAY, 60, NULL),
(6, 1, 2, NOW() - INTERVAL 3 HOUR, 50, NULL),
(7, 2, 5, NOW() - INTERVAL 1 DAY, 75, NULL),
(8, 2, 6, NOW() - INTERVAL 2 DAY, 65, NULL),
(9, 4, NULL, NOW() - INTERVAL 2 DAY, 40, 'Sesión libre');

INSERT INTO series (id_entrenamiento, id_ejercicio, numero, repeticiones, peso_kg) VALUES
(4, 1, 1, 10, 60.00), (4, 1, 2, 8, 65.00), (4, 1, 3, 6, 70.00),
(5, 1, 1, 10, 60.00), (5, 1, 2, 10, 62.50), (5, 1, 3, 8, 65.00), (5, 1, 4, 8, 65.00),
(5, 3, 1, 12, 12.00), (5, 3, 2, 12, 12.00), (5, 3, 3, 10, 14.00),
(6, 7, 1, 12, 20.00), (6, 7, 2, 12, 24.00), (6, 7, 3, 10, 24.00),
(6, 8, 1, 10, 60.00), (6, 8, 2, 10, 70.00), (6, 8, 3, 8, 80.00);

-- ---------- Recetas ----------
-- id_autor NULL = recetas oficiales (salen como "Recomendación diaria", una distinta cada día).
INSERT INTO recetas (id_receta, id_autor, titulo, descripcion, ingredientes, pasos, objetivo, tiempo_min, raciones, dificultad, kcal, proteinas_g, carbohidratos_g, grasas_g, imagen) VALUES
(1, NULL, 'Pollo a la parrilla con arroz integral y verduras',
 'Disfruta de una jugosa pechuga de pollo a la parrilla sazonada con finas hierbas, acompañada de una ración de arroz integral y un vibrante salteado de brócoli, pimientos, judías verdes y tomates cherry.',
 'Pechuga de pollo | 300 g\nArroz integral (en seco) | 120 g\nBrócoli | 150 g\nPimiento rojo | ½ unidad\nJudías verdes | 100 g\nTomates cherry | 100 g\nAceite de oliva | 1 cda.\nLimón | ½ unidad\nHierbas, sal y pimienta | Al gusto',
 'Cuece el arroz integral | Enjuaga el arroz y cuécelo en agua con una pizca de sal durante 25–30 minutos, o según el envase. Escurre y reserva.\nPrepara las verduras | Lava y corta el brócoli, el pimiento y las judías. Saltéalos con la mitad del aceite durante 8–10 minutos. Añade los cherry al final.\nCocina el pollo | Sazona con hierbas, sal, pimienta y unas gotas de limón. Cocina a la parrilla con el resto del aceite, 6–7 minutos por lado, hasta que esté bien hecho.\nMonta el plato y sirve | Reparte el arroz como base, añade las verduras y coloca la pechuga cortada encima. Termina con limón y sirve caliente.',
 'mantener', 30, 2, 'Fácil', 520, 45, 55, 12, '../assets/img/recetas/receta_diaria.png'),

(2, NULL, 'Tortitas de avena y plátano',
 'Desayuno rápido sin azúcar añadido: tortitas esponjosas de avena, plátano y claras, perfectas antes de entrenar.',
 'Copos de avena | 80 g\nPlátano maduro | 1 unidad\nClaras de huevo | 150 ml\nCanela | 1 cdta.\nLevadura química | ½ cdta.',
 'Tritura la masa | Mete todos los ingredientes en la batidora y tritura hasta que no queden grumos.\nCocina las tortitas | Calienta una sartén antiadherente a fuego medio y vierte cucharones de masa. Dales la vuelta cuando salgan burbujas.\nSirve | Acompaña con fruta fresca o un poco de yogur griego.',
 'volumen', 15, 1, 'Fácil', 430, 25, 70, 6, '../assets/img/recetas/receta_diaria.png'),

(3, NULL, 'Ensalada de garbanzos y atún',
 'Una ensalada completa, fresca y saciante que se prepara en diez minutos con ingredientes de despensa.',
 'Garbanzos cocidos | 200 g\nAtún al natural | 2 latas\nTomate | 1 unidad\nPepino | ½ unidad\nCebolla morada | ¼ unidad\nAceite de oliva | 1 cda.\nVinagre, sal y orégano | Al gusto',
 'Lava los garbanzos | Escúrrelos y enjuágalos bajo el grifo.\nCorta las verduras | Corta el tomate, el pepino y la cebolla en dados pequeños.\nMezcla y aliña | Junta todo con el atún escurrido y aliña con aceite, vinagre, sal y orégano.',
 'definicion', 10, 2, 'Fácil', 380, 32, 30, 11, '../assets/img/recetas/receta_diaria.png'),

(4, 2, 'Poke bowl de atún, aguacate y edamame',
 'Un bol fresco y cargado de proteína: dados de atún marinado con soja y sésamo sobre arroz, con aguacate, edamame, zanahoria, cebolla morada y un toque de lima.',
 'Atún fresco (apto para crudo) | 250 g\nArroz para sushi (en seco) | 150 g\nAguacate | 1 unidad\nEdamame pelado | 100 g\nZanahoria | 1 unidad\nCebolla morada | ¼ unidad\nSalsa de soja | 2 cdas.\nSésamo | 1 cdta.\nLima | ½ unidad',
 'Cuece el arroz | Lava el arroz hasta que el agua salga clara y cuécelo según el envase. Déjalo templar.\nMarina el atún | Corta el atún en dados y mézclalo con la soja y el sésamo. Déjalo en la nevera mientras preparas el resto.\nCorta los acompañamientos | Corta el aguacate en dados, la zanahoria en tiras finas y la cebolla en juliana. Calienta el edamame un par de minutos.\nMonta el bol | Pon el arroz como base y reparte encima el atún y las verduras por secciones. Termina con unas gotas de lima.',
 'definicion', 25, 2, 'Fácil', 610, 42, 68, 18, '../assets/img/recetas/receta_usuario.png'),

(5, 1, 'Batido de proteínas casero',
 'Mi batido de después de entrenar: plátano, avena, crema de cacahuete y leche. Sin polvos raros.',
 'Leche | 300 ml\nPlátano | 1 unidad\nCopos de avena | 40 g\nCrema de cacahuete | 1 cda.\nCacao puro | 1 cdta.',
 'Tritura | Echa todo en la batidora y tritura un minuto.\nSirve frío | Añade hielo si lo quieres más fresquito.',
 'volumen', 5, 1, 'Fácil', 550, 24, 70, 18, '../assets/img/recetas/receta_usuario.png'),

(6, 5, 'Salmón al horno con espárragos',
 'Cena ligera y rica en omega-3. Todo en una bandeja y sin manchar casi nada.',
 'Lomo de salmón | 2 unidades\nEspárragos verdes | 1 manojo\nLimón | 1 unidad\nAjo | 2 dientes\nAceite de oliva | 1 cda.',
 'Precalienta el horno | A 200 ºC con calor arriba y abajo.\nPrepara la bandeja | Coloca el salmón y los espárragos, añade el ajo picado, el aceite y rodajas de limón.\nHornea | 15 minutos y listo.',
 'definicion', 25, 2, 'Media', 450, 38, 8, 28, '../assets/img/recetas/receta_usuario.png');

-- Las anteriores ya están aprobadas (las de usuario, por el admin: id 7)
UPDATE recetas SET
    estado            = 'aprobada',
    fecha_publicacion = NOW() - INTERVAL (10 - id_receta) DAY,
    fecha_revision    = NOW() - INTERVAL (10 - id_receta) DAY + INTERVAL 3 HOUR,
    id_revisor        = IF(id_autor IS NULL, NULL, 7);

-- Para probar la revisión: una pendiente (Koke) y una rechazada (Sara)
INSERT INTO recetas (id_receta, id_autor, titulo, descripcion, ingredientes, pasos, objetivo, tiempo_min, raciones, dificultad, kcal, proteinas_g, carbohidratos_g, grasas_g, imagen, estado, motivo_rechazo, id_revisor, fecha_publicacion, fecha_revision) VALUES
(7, 4, 'Tortilla de claras con espinacas',
 'Cena rápida y muy ligera: tortilla de claras con espinacas salteadas y un poco de queso fresco batido por encima.',
 'Claras de huevo | 250 ml\nEspinacas frescas | 100 g\nQueso fresco batido | 60 g\nAjo | 1 diente\nAceite de oliva | 1 cdta.',
 'Saltea las espinacas | En una sartén con el aceite y el ajo picado, un par de minutos hasta que reduzcan.\nCuaja la tortilla | Añade las claras batidas con sal y cocina a fuego medio-bajo hasta que cuajen.\nSirve | Dóblala por la mitad y pon el queso batido por encima.',
 'definicion', 10, 1, 'Fácil', 240, 35, 6, 8, NULL,
 'pendiente', NULL, NULL, NOW() - INTERVAL 5 HOUR, NULL),

(8, 6, 'Bocadillo de nocilla',
 'El mejor bocadillo para después de correr, no hace falta explicar mucho más la verdad.',
 'Pan de barra | 1 unidad\nNocilla | 3 cdas.',
 'Unta | Abre el pan y unta la nocilla generosamente.',
 'volumen', 2, 1, 'Fácil', 650, 12, 95, 25, NULL,
 'rechazada', 'No es una receta fit: casi todo azúcar y sin aporte de proteína.', 7, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY);

-- ---------- Comidas registradas ----------
INSERT INTO comidas (id_usuario, id_receta, nombre, kcal, fecha) VALUES
(1, NULL, 'Salmón ahumado con fuet', 480, NOW() - INTERVAL 2 HOUR),
(1, NULL, 'Tostada de aguacate',     320, NOW() - INTERVAL 7 HOUR),
(1, 1,    'Pollo a la parrilla con arroz integral y verduras', 520, NOW() - INTERVAL 1 DAY),
(1, 5,    'Batido de proteínas casero', 550, NOW() - INTERVAL 1 DAY - INTERVAL 4 HOUR),
(2, 4,    'Poke bowl de atún, aguacate y edamame', 610, NOW() - INTERVAL 5 HOUR);

-- ---------- Rutas ----------
-- id_autor NULL = rutas oficiales (salen como "Ruta diaria", una distinta cada día).
INSERT INTO rutas (id_autor, titulo, descripcion, localidad, distancia_km, url_maps, imagen, fecha_publicacion) VALUES
(NULL, 'Utiel – Requena entre viñedos',
 'Ruta llana de 10 km entre Utiel y Requena por caminos rurales. Un trayecto tranquilo rodeado de viñedos, perfecto para desconectar al aire libre.',
 'Utiel', 10.00, 'https://www.google.com/maps/dir/?api=1&origin=Utiel&destination=Requena&travelmode=walking', '../assets/img/rutas/ruta_mapa.png', NOW() - INTERVAL 60 DAY),
(NULL, 'Vuelta al río Magro',
 'Circular de 6 km junto al río Magro, con sombra casi todo el recorrido. Ideal para rodajes suaves o para empezar a correr.',
 'Requena', 6.00, 'https://www.google.com/maps/search/?api=1&query=R%C3%ADo+Magro+Requena', '../assets/img/rutas/ruta_mapa.png', NOW() - INTERVAL 45 DAY),
(3, 'Ruta de fin de semana',
 'Ruta 10/10 para salir a correr el fin de semana. La primera mitad tiene un poco de pendiente, pero luego es todo llano por pista de tierra; súper recomendada si buscas un entrenamiento tranquilo y sin cruzar apenas carreteras.',
 'Requena', 8.50, 'https://www.google.com/maps/search/?api=1&query=Requena', '../assets/img/rutas/ruta_mapa.png', NOW() - INTERVAL 3 DAY),
(6, 'Subida al castillo',
 'Corta pero intensa: 4 km con cuesta hasta el castillo. Las vistas de arriba compensan el sufrimiento.',
 'Chiva', 4.20, 'https://www.google.com/maps/search/?api=1&query=Castillo+de+Chiva', '../assets/img/rutas/ruta_mapa.png', NOW() - INTERVAL 1 DAY),
(1, 'Paseo por Utiel',
 'Mi ruta de recuperación por el casco antiguo y el parque. 5 km a ritmo suave.',
 'Utiel', 5.00, 'https://www.google.com/maps/search/?api=1&query=Utiel', '../assets/img/rutas/ruta_mapa.png', NOW() - INTERVAL 10 DAY);

-- Las anteriores ya están aprobadas (las de usuario, por el admin: id 7)
UPDATE rutas SET
    estado         = 'aprobada',
    fecha_revision = fecha_publicacion + INTERVAL 3 HOUR,
    id_revisor     = IF(id_autor IS NULL, NULL, 7);

-- Para probar la revisión: una pendiente (Lucía) y una rechazada (Koke)
INSERT INTO rutas (id_autor, titulo, descripcion, localidad, distancia_km, url_maps, imagen, estado, motivo_rechazo, id_revisor, fecha_publicacion, fecha_revision) VALUES
(5, 'Vuelta a la Albufera en bici',
 'Recorrido llano alrededor de la Albufera, ideal para hacer kilómetros sin cuestas. Mejor a primera hora para evitar el calor.',
 'Valencia', 22.00, 'https://www.google.com/maps/search/?api=1&query=Albufera+Valencia', NULL,
 'pendiente', NULL, NULL, NOW() - INTERVAL 4 HOUR, NULL),
(4, 'Por la carretera nacional',
 'Corro por el arcén de la nacional porque es recto y no hay que pensar, se hace rápido.',
 'Requena', 7.00, 'https://www.google.com/maps/search/?api=1&query=N-III+Requena', NULL,
 'rechazada', 'Correr por el arcén de una carretera nacional es peligroso: busca un camino o una vía verde.', 7, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY);
