<?php
//Declarar el uso estricto de tipos
declare(strict_types=1);
//Cargar controladorClasificaciones.php
require_once 'php/controladorClasificaciones.php';
//Crear instancia de la clase ControladorClasificaciones
$controlador = new ControladorClasificaciones();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Clasificaciones
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>

<html lang="es">

<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>

    <meta name="author" content="Mateo Escobedo Fraga" />
    <meta name="description" content="Documento clasificaciones del proyecto LaVuelta2026" />

    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />

    <script src="js/menu.js" defer></script>
    <script src="js/buscador.js" defer></script>

    <link rel="icon" type="image/x-icon" href="multimedia/favicon.ico" />
</head>

<body>
    <!-- contenido de clasificaciones.php  -->
    <header>
        <h1><a href="index.html" title="Página principal del proyecto LaVuelta2026">LaVuelta2026</a></h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="index.html" title="Documento index del proyecto LaVuelta2026">Inicio</a>
            <a href="ciclista.html" title="Documento ciclista del proyecto LaVuelta2026">Ciclista</a>
            <a href="equipo.html" title="Documento equipo del proyecto LaVuelta2026">Equipo</a>
            <a href="etapa.html" title="Documento etapa del proyecto LaVuelta2026">Etapa</a>
            <a href="meteorologia.html" title="Documento meteorología del proyecto LaVuelta2026">Meteorología</a>
            <a href="clasificaciones.php" aria-current="page"
                title="Documento clasificaciones del proyecto LaVuelta2026">Clasificaciones</a>
            <a href="juegos.html" title="Documento juegos del proyecto LaVuelta2026">Juegos</a>
            <a href="ayuda.html" title="Documento ayuda del proyecto LaVuelta2026">Ayuda</a>
        </nav>
    </header>

    <!-- Herramientas -->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda"><img src="multimedia/buscador.png" alt="icono lupa" width="16" height="16" /></label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…" />
        </search>
        <a href="php/admin.php" title="Zona de administración del proyecto LaVuelta2026"><img src="multimedia/admin.png" alt="icono admin" width="16" height="16" /> Admin</a>
    </div>

    <nav aria-label="migas">
        <ol>
            <li><a href="index.html" title="Página principal del proyecto LaVuelta2026">Inicio</a> >></li>
            <li>Clasificaciones</li>
        </ol>
    </nav>

    <main>
        <?= $contenidoMain ?>
    </main>

    <footer>
        <p>Mateo Escobedo Fraga</p>
        <address>
            <a href="mailto:UO308020@uniovi.es" title="Enviar correo al autor del proyecto">UO308020@uniovi.es</a>
        </address>
    </footer>
</body>

</html>