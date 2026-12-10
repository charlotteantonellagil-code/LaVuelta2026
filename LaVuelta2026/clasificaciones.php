<?php
declare(strict_types=1);
require_once "php/gestorBaseDatos.php";

$gestor = new GestorBaseDatos();
$datos = $gestor->obtenerDatosClasificaciones();

$etapaActual = (int)($datos["etapaActual"] ?? 0);
$infoEtapa = (string)($datos["infoEtapa"] ?? "");
$clasificacionEtapa = $datos["etapa"] ?? [];
$clasificacionGeneral = $datos["general"] ?? [];
$clasificacionEquipos = $datos["equipos"] ?? [];
?>
<!DOCTYPE HTML>

<html lang="es">

<head>
  <!-- Datos que describen el documento -->
  <meta charset="UTF-8" />
  <title>LaVuelta2026: Clasificaciones</title>
  <link rel="Icon" href="multimedia/favicon.ico" />

  <meta name="author" content="Charlotte Antonella Gil Henriquez" />
  <meta name="description" content="documento clasificaciones" />

  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <!--Enlace a las hojas de estilo-->
  <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
  <link rel="stylesheet" type="text/css" href="estilo/layout.css" />

  <script src="js/menu.js" defer></script>
  <script src="js/buscador.js" defer></script>
</head>

<body>
  <!-- contenido de clasificaciones.html  -->
  <header>
    <h1>
      <a href="index.html">LaVuelta2026</a>
    </h1>
    <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
    <nav>
      <a href="index.html" title="Ir al inicio de La Vuelta 2026">Inicio</a>
      <a href="ciclista.html" title="Ir al ciclista">Ciclista</a>
      <a href="equipo.html" title="Ir al equipo">Equipo</a>
      <a href="etapa.html" title="Ir a la etapa">Etapa</a>
      <a href="meteorologia.html" title="Ir a la meteorología">Meteorología</a>
      <a href="clasificaciones.php" title="Ir a las clacificaciones" aria-current="page">Clasificaciones</a>
      <a href="juegos.html" title="Ir a los juegos">Juegos</a>
      <a href="ayuda.html" title="Ir a la ayuda">Ayuda</a>
    </nav>
  </header>

  <!-- Herramientas -->
  <div>
    <search aria-label="Buscador">
      <label for="busqueda">
        <img src="multimedia/buscador.png" alt="icono lupa" />
      </label>
      <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..." />
    </search>
    <a href="php/admin.php" title="Zona de administración">
      <img src="multimedia/admin.png" alt="icono admin" width="16" height="16" />
      Admin
    </a>
  </div>

  <nav aria-label="migas">
    <ol>
      <li><a href="index.html">Inicio</a></li>
      <li> >> </li>
      <li>Clasificaciones</li>
    </ol>
  </nav>

  <main>
    <h2>
      Clasificaciones
    </h2>

    <?php if ($etapaActual <= 0): ?>
      <p>No hay clasificaciones cargadas todavia.</p>
    <?php else: ?>
      <p>Etapa <?= htmlspecialchars((string)$etapaActual) ?>: <?= htmlspecialchars($infoEtapa) ?></p>

      <section>
        <h3>Clasificacion de la etapa <?= htmlspecialchars((string)$etapaActual) ?></h3>
        <table>
          <thead>
            <tr>
              <th>Posicion</th>
              <th>Dorsal</th>
              <th>Ciclista</th>
              <th>Nacionalidad</th>
              <th>Equipo</th>
              <th>Tiempo</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clasificacionEtapa as $fila): ?>
              <tr>
                <td><?= htmlspecialchars((string)$fila["posicion"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["dorsal"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["ciclista"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["nacionalidad"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["equipo"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["tiempo"]) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>

      <section>
        <h3>Clasificacion general individual</h3>
        <table>
          <thead>
            <tr>
              <th>Posicion</th>
              <th>Dorsal</th>
              <th>Ciclista</th>
              <th>Nacionalidad</th>
              <th>Equipo</th>
              <th>Tiempo total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clasificacionGeneral as $fila): ?>
              <tr>
                <td><?= htmlspecialchars((string)$fila["posicion"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["dorsal"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["ciclista"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["nacionalidad"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["equipo"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["tiempo_total"]) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>

      <section>
        <h3>Clasificacion general por equipos</h3>
        <table>
          <thead>
            <tr>
              <th>Posicion</th>
              <th>Codigo UCI</th>
              <th>Equipo</th>
              <th>Tiempo total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clasificacionEquipos as $fila): ?>
              <tr>
                <td><?= htmlspecialchars((string)$fila["posicion"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["codigo_uci"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["equipo"]) ?></td>
                <td><?= htmlspecialchars((string)$fila["tiempo_total"]) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php endif; ?>
  </main>


  <footer>
    <p>Charlotte A. Gil Henriquez</p>
    <address><a href="mailto:uo308964@uniovi.es">uo308964@uniovi.es</a></address>

  </footer>
</body>

</html>