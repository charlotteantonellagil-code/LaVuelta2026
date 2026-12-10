<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexion con el servidor MySQL, la creacion y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importacion de datos desde
 * ficheros heterogeneos (SQL, CSV, JSON y XML), la extraccion web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solis Martinez 
 * v2 - B. Cristina Pelayo Garcia-Bustelo
 */

declare(strict_types=1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once "scraper.php";

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexion con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password);
            $conexion->set_charset("utf8mb4");
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexion con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificacion de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos \"{$this->database}\": " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "\\scripts-SQL\\" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo \"$ruta\".");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de \"$ruta\".");
        }

        return $contenido;
    }

    /* TODO: Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion = null;

        try {
            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al ejecutar el script de creacion: " . $conexion->error);
            }

            while ($conexion->more_results() && $conexion->next_result()) {
            }

            return "Base de datos y tablas creadas correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al crear la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion = null;

        try {
            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al ejecutar el script de borrado: " . $conexion->error);
            }

            while ($conexion->more_results() && $conexion->next_result()) {
            }

            return "Base de datos eliminada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al borrar la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Vacia el contenido de todas las tablas ejecutando el script SQL de reinicializacion */
    /* Es necesario rereactivar las claves foraneas antes de finalizar el metodo */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;

        try {
            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarBaseDatos();

            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al ejecutar el script de reinicializacion: " . $conexion->error);
            }

            while ($conexion->more_results() && $conexion->next_result()) {
            }

            $conexion->query("SET FOREIGN_KEY_CHECKS = 1");

            return "Base de datos reinicializada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al reinicializar la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                $conexion->close();
            }
        }
    }
    
    /* TODO: Carga la informacion de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $conexion = null;
        $fichero = null;

        try {
            $rutaCSV = __DIR__ . "\\etapas.csv";
            if (!file_exists($rutaCSV)) {
                throw new Exception("No se encuentra el archivo \"$rutaCSV\".");
            }

            $fichero = fopen($rutaCSV, "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir el archivo \"$rutaCSV\".");
            }

            $conexion = $this->conectarBaseDatos();
            $conexion->begin_transaction();

            $sql = "
                INSERT INTO etapas (etapa, fecha, salida, llegada, kilometros)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    fecha = VALUES(fecha),
                    salida = VALUES(salida),
                    llegada = VALUES(llegada),
                    kilometros = VALUES(kilometros)
            ";

            $stmt = $conexion->prepare($sql);

            $filaNum = 0;
            $insertadas = 0;

            while (($datos = fgetcsv($fichero, 0, ";")) !== false) {
                $filaNum++;
                if ($filaNum === 1 && !is_numeric(trim((string)($datos[0] ?? "")))) {
                    continue;
                }
                if (count($datos) < 5) {
                    continue;
                }

                $numEtapa = (int)trim($datos[0]);
                $fechaRaw = trim($datos[1]);
                $fechaObj = DateTime::createFromFormat("d/m/Y", $fechaRaw) ?: DateTime::createFromFormat("Y-m-d", $fechaRaw);
                $fecha = $fechaObj ? $fechaObj->format("Y-m-d") : $fechaRaw;
                $salida = trim($datos[2]);
                $llegada = trim($datos[3]);
                $km = (float)str_replace(",", ".", trim($datos[4]));

                $stmt->bind_param("isssd", $numEtapa, $fecha, $salida, $llegada, $km);
                $stmt->execute();
                $insertadas++;
            }

            $stmt->close();
            $conexion->commit();

            return "Etapas cargadas desde CSV correctamente ($insertadas registros).";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al cargar el CSV: " . $e->getMessage();
        } catch (Exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al cargar el CSV: " . $e->getMessage();
        } finally {
            if (is_resource($fichero)) {
                fclose($fichero);
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;

        try {
            $rutaJSON = __DIR__ . "\\..\\js\\lavuelta.json";
            if (!file_exists($rutaJSON)) {
                throw new Exception("No se encuentra el archivo \"$rutaJSON\".");
            }

            $contenido = file_get_contents($rutaJSON);
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo \"$rutaJSON\".");
            }

            $datos = json_decode($contenido, true);
            if (!is_array($datos) || !isset($datos["equipos"]) || !is_array($datos["equipos"])) {
                throw new Exception("El JSON no tiene la estructura esperada de \"equipos\".");
            }

            $conexion = $this->conectarBaseDatos();
            $conexion->begin_transaction();

            $sqlEquipo = "
                INSERT INTO equipos (id_equipo, codigo_uci, nombre)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    codigo_uci = VALUES(codigo_uci),
                    nombre = VALUES(nombre)
            ";

            $sqlCorredor = "
                INSERT INTO corredores (dorsal, nombre, nacionalidad, id_equipo)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    nacionalidad = VALUES(nacionalidad),
                    id_equipo = VALUES(id_equipo)
            ";

            $stmtEquipo = $conexion->prepare($sqlEquipo);
            $stmtCorredor = $conexion->prepare($sqlCorredor);

            $idEquipo = 1;
            $totalEquipos = 0;
            $totalCorredores = 0;

            foreach ($datos["equipos"] as $equipo) {
                $codigoUci = substr(trim((string)($equipo["codigo_uci"] ?? "")), 0, 3);
                $nombreEquipo = trim((string)($equipo["nombre"] ?? ""));

                $stmtEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $stmtEquipo->execute();
                $totalEquipos++;

                if (isset($equipo["corredores"]) && is_array($equipo["corredores"])) {
                    foreach ($equipo["corredores"] as $corredor) {
                        $dorsal = (int)($corredor["dorsal"] ?? 0);
                        $nombreCompleto = trim(
                            trim((string)($corredor["nombre"] ?? "")) . " " . trim((string)($corredor["apellidos"] ?? ""))
                        );
                        $nacionalidad = substr(
                            trim((string)($corredor["nacionalidad_codigo"] ?? $corredor["nacionalidad"] ?? "")),
                            0,
                            3
                        );

                        $stmtCorredor->bind_param("issi", $dorsal, $nombreCompleto, $nacionalidad, $idEquipo);
                        $stmtCorredor->execute();
                        $totalCorredores++;
                    }
                }

                $idEquipo++;
            }

            $stmtEquipo->close();
            $stmtCorredor->close();
            $conexion->commit();

            return "Cargados $totalEquipos equipos y $totalCorredores corredores desde JSON.";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al cargar el JSON: " . $e->getMessage();
        } catch (Exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al cargar el JSON: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;

        try {
            $rutaXML = __DIR__ . "\\abandonos.xml";
            if (!file_exists($rutaXML)) {
                throw new Exception("No se encuentra el archivo \"$rutaXML\".");
            }

            $contenidoXML = file_get_contents($rutaXML);
            if ($contenidoXML === false) {
                throw new Exception("No se pudo leer el archivo XML \"$rutaXML\".");
            }

            libxml_use_internal_errors(true);
            $xml = new SimpleXMLElement($contenidoXML);

            $conexion = $this->conectarBaseDatos();
            $conexion->begin_transaction();

            $sql = "
                INSERT INTO abandonos (dorsal, etapa_abandono, motivo)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    etapa_abandono = VALUES(etapa_abandono),
                    motivo = VALUES(motivo)
            ";

            $stmt = $conexion->prepare($sql);
            $totalAbandonos = 0;

            foreach ($xml->etapa as $etapaNode) {
                $numEtapa = (int)$etapaNode["numero"];

                foreach ($etapaNode->abandono as $abandonoNode) {
                    $dorsal = (int)$abandonoNode["dorsal"];
                    $motivo = trim((string)$abandonoNode);

                    $stmt->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $stmt->execute();
                    $totalAbandonos++;
                }
            }

            $stmt->close();
            $conexion->commit();

            return "Cargados $totalAbandonos abandonos desde XML.";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al cargar el XML: " . $e->getMessage();
        } catch (Exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al cargar el XML: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la informacion de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            return [];
        }

        /* Procesa la informacion de la etapa desde ScraperVuelta y la devuelve */
        $url = $this->urlBaseEtapa . $numEtapa;
        $scraper = new ScraperVuelta($url);
        return $scraper->procesar();
    }
    
    /* TODO: Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;

        try {
            set_time_limit(300);

            $conexion = $this->conectarBaseDatos();
            $conexion->begin_transaction();

            $conexion->query("DELETE FROM clasificacion_etapa");

            $sql = "
                INSERT INTO clasificacion_etapa (
                    etapa,
                    posicion,
                    dorsal,
                    tiempo_segundos,
                    bonificacion_segundos,
                    penalizacion_segundos
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ";

            $stmt = $conexion->prepare($sql);
            $totalInsertados = 0;

            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);

                foreach ($corredores as $corredor) {
                    $posicion = (int)$corredor->puesto;
                    $dorsal = (int)$corredor->dorsal;

                    if ($posicion <= 0 || $dorsal <= 0) {
                        continue;
                    }

                    $tiempoSeg = $this->tiempoEnSegundos((string)$corredor->tiempo);
                    $bonifSeg = $this->tiempoEnSegundos((string)$corredor->bonificacion);
                    $penalSeg = $this->tiempoEnSegundos((string)$corredor->penalizacion);

                    $stmt->bind_param(
                        "iiiiii",
                        $numEtapa,
                        $posicion,
                        $dorsal,
                        $tiempoSeg,
                        $bonifSeg,
                        $penalSeg
                    );
                    $stmt->execute();
                    $totalInsertados++;
                }
            }

            $stmt->close();
            $conexion->commit();

            return "Clasificaciones cargadas hasta la etapa $etapa ($totalInsertados registros).";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al obtener clasificaciones: " . $e->getMessage();
        } catch (Exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al obtener clasificaciones: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* TODO: Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $sqlUltima = $this->leerScriptSQL("consultarUltimaEtapa.sql");
            $resultado = $conexion->query($sqlUltima);
            $fila = $resultado->fetch_assoc();
            $etapaActual = (int)($fila["ultima"] ?? 0);

            if ($etapaActual <= 0) {
                return [
                    "etapaActual" => 0,
                    "infoEtapa"   => "",
                    "etapa"       => [],
                    "general"     => [],
                    "equipos"     => []
                ];
            }

            return [
                "etapaActual" => $etapaActual,
                "infoEtapa"   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                "etapa"       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                "general"     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                "equipos"     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (mysqli_sql_exception $e) {
            return [
                "etapaActual" => 0,
                "infoEtapa"   => "",
                "etapa"       => [],
                "general"     => [],
                "equipos"     => []
            ];
        } catch (Exception $e) {
            return [
                "etapaActual" => 0,
                "infoEtapa"   => "",
                "etapa"       => [],
                "general"     => [],
                "equipos"     => []
            ];
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* TODO: Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sql = $this->leerScriptSQL("consultarInfoEtapa.sql");
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $etapa);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $fila = $resultado->fetch_assoc();
        $stmt->close();

        if (!$fila) {
            return "";
        }

        $fechaObj = DateTime::createFromFormat("Y-m-d", (string)$fila["fecha"]);
        $fechaFormateada = $fechaObj ? $fechaObj->format("d/m/Y") : (string)$fila["fecha"];

        return "{$fila["salida"]} > {$fila["llegada"]} - $fechaFormateada";
    }

    /* TODO: Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $nombreScript = file_exists(__DIR__ . "\\scripts-SQL\\consultarClasificacionEtapaIndividual.sql")
            ? "consultarClasificacionEtapaIndividual.sql"
            : "consultarClasificacionEtapa.sql";

        $sql = $this->leerScriptSQL($nombreScript);
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $etapa);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $clasificacion = [];

        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                "posicion"     => $fila["posicion"],
                "dorsal"       => $fila["dorsal"],
                "ciclista"     => $fila["ciclista"],
                "nacionalidad" => $fila["nacionalidad"],
                "equipo"       => $fila["equipo"],
                "tiempo"       => $fila["tiempo"]
            ];
        }

        $stmt->close();
        return $clasificacion;
    }

    /* TODO: Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = $this->leerScriptSQL("consultarClasificacionGeneral.sql");
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ii", $hastaEtapa, $hastaEtapa);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $general = [];
        $posicion = 1;

        while ($fila = $resultado->fetch_assoc()) {
            $general[] = [
                "posicion"     => $posicion++,
                "dorsal"       => $fila["dorsal"],
                "ciclista"     => $fila["ciclista"],
                "nacionalidad" => $fila["nacionalidad"],
                "equipo"       => $fila["equipo"],
                "tiempo"       => $fila["tiempo_total"],
                "tiempo_total" => $fila["tiempo_total"]
            ];
        }

        $stmt->close();
        return $general;
    }

    /* TODO: Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = $this->leerScriptSQL("consultarClasificacionEquipos.sql");
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $hastaEtapa);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $conteoPorEtapaEquipo = [];
        $totalesPorEquipo = [];

        while ($fila = $resultado->fetch_assoc()) {
            $numEtapa = (int)$fila["etapa"];
            $idEquipo = (int)$fila["id_equipo"];
            $clave = $numEtapa . "_" . $idEquipo;

            if (!isset($conteoPorEtapaEquipo[$clave])) {
                $conteoPorEtapaEquipo[$clave] = 0;
            }

            if ($conteoPorEtapaEquipo[$clave] < 3) {
                $conteoPorEtapaEquipo[$clave]++;

                if (!isset($totalesPorEquipo[$idEquipo])) {
                    $totalesPorEquipo[$idEquipo] = [
                        "id_equipo"      => $idEquipo,
                        "codigo_uci"     => $fila["codigo_uci"],
                        "equipo"         => $fila["equipo"],
                        "total_segundos" => 0
                    ];
                }

                $totalesPorEquipo[$idEquipo]["total_segundos"] += (int)$fila["tiempo_segundos"];
            }
        }

        $stmt->close();

        $equiposOrdenados = array_values($totalesPorEquipo);
        usort($equiposOrdenados, function (array $a, array $b): int {
            return $a["total_segundos"] <=> $b["total_segundos"];
        });

        $equipos = [];
        $posicion = 1;

        foreach ($equiposOrdenados as $eq) {
            $segundos = (int)$eq["total_segundos"];
            $horas = intdiv($segundos, 3600);
            $minutos = intdiv($segundos % 3600, 60);
            $segs = $segundos % 60;
            $tiempoFormateado = sprintf("%02d:%02d:%02d", $horas, $minutos, $segs);

            $equipos[] = [
                "posicion"     => $posicion++,
                "codigo_uci"   => $eq["codigo_uci"],
                "equipo"       => $eq["equipo"],
                "tiempo"       => $tiempoFormateado,
                "tiempo_total" => $tiempoFormateado
            ];
        }

        return $equipos;
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(["B :", "P :", "+", "h", "''", "'"], " ", $tiempo));

        if ($limpio === "" || $limpio === "-") {
            return 0;
        }

        $partes = array_map("intval", preg_split("/\s+/", $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos