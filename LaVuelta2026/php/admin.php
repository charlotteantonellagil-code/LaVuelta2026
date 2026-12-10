<?php
//Declarar el uso estricto de tipos
declare(strict_types=1);
//Cargar controladorClasificaciones.php
require_once 'controladorAdmin.php';
//Crear instancia de la clase ControladorClasificaciones
$controlador = new ControladorAdmin();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Clasificaciones
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LaVuelta2026: Administración</title>

    <!-- Metadatos del proyecto -->
    <meta name="author" content="Charlotte A. Gil Henriquez">
    <meta name="description" content="Administración del proyecto LaVuelta2026">
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- COMPROBAR 
          ENLACES -->
    <link rel="icon" href="../multimedia/favicon.ico">
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css">
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css">

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
     <h1>
            <a href="../index.html">LaVuelta2026</a>
        </h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="../index.html" title="Ir al inicio de La Vuelta 2026">Inicio</a>
            <a href="../ciclista.html" title="Ir al ciclista">Ciclista</a>
            <a href="../equipo.html" title="Ir al equipo">Equipo</a>
            <a href="../etapa.html" title="Ir a la etapa">Etapa</a>
            <a href="../meteorologia.html" title="Ir a la meteorología">Meteorología</a>
            <a href="../clasificaciones.php" title="Ir a las clacificaciones">Clasificaciones</a>
            <a href="../juegos.html" title="Ir a los juegos">Juegos</a>
            <a href="../ayuda.html" title="Ir a la ayuda">Ayuda</a>
        </nav>
</header>

<nav aria-label="migas">
        <ol>
            <li><a href="../index.html">Inicio</a></li>
            <li> >> </li>
            <li>Admin</li>
        </ol>
    </nav>

<!-- Herramientas -->
<div>
    <search aria-label="Buscador">
        <label for="busqueda">
            <img src="../multimedia/buscador.png" alt="icono lupa">
        </label>
        <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar...">
    </search>
    <a href="admin.php" title="Acceso a la zona de administración" aria-current="page">
        <img src="../multimedia/admin.png" alt="icono admin" width="16" height="16">
        Admin
    </a>
</div>

<main>
   <?= $contenidoMain ?>
</main>

<footer>
        <p>Charlotte A. Gil Henriquez</p>
        <address><a href="mailto:uo308964@uniovi.es">uo308964@uniovi.es</a></address>

    </footer>

</body>
</html>
