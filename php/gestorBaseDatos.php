<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 *
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez
 * v2 - B. Cristina Pelayo García-Bustelo
 * v3 - Mateo Escobedo Fraga (métodos completados en la práctica P11)
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión a la base de datos */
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

    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Ejecuta un script con varias sentencias SQL y recorre todos sus resultados */
    private function ejecutarScript(mysqli $conexion, string $script): void
    {
        $conexion->multi_query($script);
        do {
            $resultado = $conexion->store_result();
            if ($resultado instanceof mysqli_result) {
                $resultado->free();
            }
        } while ($conexion->more_results() && $conexion->next_result());
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            $conexion?->close();
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            $conexion?->close();
        }
    }

    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos '{$this->database}' reinicializada: todas las tablas están vacías.";
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            /* Si el script falla a mitad, las claves foráneas podrían quedar desactivadas */
            if ($conexion !== null) {
                try {
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (mysqli_sql_exception $e) {
                    /* La conexión ya no es utilizable: no hay nada más que reactivar */
                }
                $conexion->close();
            }
        }
    }

    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    public function cargarCSV(): string
    {
        $conexion = null;
        $sentencia = null;
        $archivo = false;
        try {
            $consulta = $this->leerScriptSQL("insertarEtapa.sql");
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($consulta);

            $archivo = fopen(__DIR__ . "/etapas.csv", "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir el archivo etapas.csv.");
            }

            fgetcsv($archivo, 0, ";"); /* Cabecera: num;fecha;salida;llegada;distancia;tipo */

            $insertadas = 0;
            while (($linea = fgetcsv($archivo, 0, ";")) !== false) {
                if (count($linea) < 5) {
                    continue; /* Líneas vacías */
                }
                $etapa = (int) $linea[0];
                $fecha = $linea[1];
                $salida = $linea[2];
                $llegada = $linea[3];
                $kilometros = (float) str_replace(" km", "", $linea[4]);

                $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $insertadas++;
            }

            return "Etapas cargadas correctamente desde etapas.csv: $insertadas etapas.";
        } catch (Exception $e) {
            return "Error al cargar las etapas (CSV): " . $e->getMessage();
        } finally {
            if ($archivo !== false) {
                fclose($archivo);
            }
            $sentencia?->close();
            $conexion?->close();
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;
        try {
            $contenido = file_get_contents(__DIR__ . "/../js/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo lavuelta.json.");
            }
            $datos = json_decode($contenido, true);
            if (!is_array($datos) || !isset($datos["equipos"])) {
                throw new Exception("El archivo lavuelta.json no tiene el formato esperado.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $sentenciaCorredor = $conexion->prepare($this->leerScriptSQL("insertarCorredor.sql"));

            $numEquipos = 0;
            $numCorredores = 0;
            foreach ($datos["equipos"] as $indice => $equipo) {
                /* El JSON no trae identificador numérico: se usa su posición en el archivo */
                $idEquipo = $indice + 1;
                $sentenciaEquipo->bind_param("iss", $idEquipo, $equipo["codigo_uci"], $equipo["nombre"]);
                $sentenciaEquipo->execute();
                $numEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];
                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $numCorredores++;
                }
            }

            return "Datos cargados correctamente desde lavuelta.json: $numEquipos equipos y $numCorredores corredores.";
        } catch (Exception $e) {
            return "Error al cargar los equipos y corredores (JSON): " . $e->getMessage();
        } finally {
            $sentenciaEquipo?->close();
            $sentenciaCorredor?->close();
            $conexion?->close();
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;
        try {
            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo abandonos.xml.");
            }
            $xml = new SimpleXMLElement($contenido);

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarAbandono.sql"));

            $insertados = 0;
            foreach ($xml->etapa as $etapa) {
                $numEtapa = (int) $etapa["numero"];
                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);
                    $sentencia->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Abandonos cargados correctamente desde abandonos.xml: $insertados abandonos.";
        } catch (Exception $e) {
            return "Error al cargar los abandonos (XML): " . $e->getMessage();
        } finally {
            $sentencia?->close();
            $conexion?->close();
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $corredores = [];
            $archivo = false;
            try {
                $archivo = fopen(__DIR__ . "/etapa21.csv", "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir el archivo etapa21.csv.");
                }

                fgetcsv($archivo, 0, ";"); /* Cabecera */

                while (($linea = fgetcsv($archivo, 0, ";")) !== false) {
                    if (count($linea) < 8) {
                        continue;
                    }
                    $corredores[] = new Corredor(
                        $linea[0], $linea[1], $linea[2], $linea[3],
                        $linea[4], $linea[5], $linea[6], $linea[7]
                    );
                }
                return $corredores;
            } catch (Exception $e) {
                throw new Exception("Error al leer la etapa 21 (etapa21.csv): " . $e->getMessage());
            } finally {
                if ($archivo !== false) {
                    fclose($archivo);
                }
            }
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }

    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        /* Descargar varias páginas de la web oficial puede superar el límite de 30 segundos de PHP */
        set_time_limit(600);

        $conexion = null;
        $sentencia = null;
        try {
            $conexion = $this->conectarBaseDatos();
            $conexion->query($this->leerScriptSQL("vaciarClasificacionEtapa.sql"));
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarClasificacionEtapa.sql"));

            $insertados = 0;
            $etapasSinDatos = [];
            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);
                $dorsalesEtapa = [];

                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    /* El scraper devuelve un registro "Sin datos" con dorsal 0 si la etapa no tiene clasificación */
                    if ($dorsal <= 0 || isset($dorsalesEtapa[$dorsal])) {
                        continue;
                    }
                    $dorsalesEtapa[$dorsal] = true;

                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();
                    $insertados++;
                }

                if (count($dorsalesEtapa) === 0) {
                    $etapasSinDatos[] = $numEtapa;
                }
            }

            $mensaje = "Clasificaciones cargadas de la etapa 1 a la etapa $etapa: $insertados registros.";
            if (!empty($etapasSinDatos)) {
                $mensaje .= " Etapas sin clasificación publicada: " . implode(", ", $etapasSinDatos) . ".";
            }
            return $mensaje;
        } catch (Exception $e) {
            return "Error al obtener las clasificaciones de las etapas: " . $e->getMessage();
        } finally {
            $sentencia?->close();
            $conexion?->close();
        }
    }

    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $fila = $resultado->fetch_assoc();
            $resultado->free();
            $etapaActual = (int) ($fila["ultima"] ?? 0);

            if ($etapaActual === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error al consultar las clasificaciones: " . $e->getMessage());
        } finally {
            $conexion?->close();
        }
    }

    /* Devuelve el texto ("Salida > Llegada – dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $fila = $sentencia->get_result()->fetch_assoc();
        } finally {
            $sentencia->close();
        }

        if ($fila === null) {
            return "";
        }

        $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"]);
        return $fila["salida"] . " > " . $fila["llegada"] . " – " . $fecha->format("d/m/Y");
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $filas = $sentencia->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $sentencia->close();
        }

        $clasificacion = [];
        foreach ($filas as $fila) {
            $clasificacion[] = [
                'posicion'     => (int) $fila["posicion"],
                'dorsal'       => (int) $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo"]
            ];
        }
        return $clasificacion;
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        try {
            /* La consulta usa la etapa dos veces: tiempos acumulados y abandonos hasta esa etapa */
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();
            $filas = $sentencia->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $sentencia->close();
        }

        /* La consulta ya viene ordenada por tiempo total (con bonificaciones y penalizaciones) */
        $clasificacion = [];
        foreach ($filas as $indice => $fila) {
            $clasificacion[] = [
                'posicion'     => $indice + 1,
                'dorsal'       => (int) $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo_total"]
            ];
        }
        return $clasificacion;
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        try {
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();
            $filas = $sentencia->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $sentencia->close();
        }

        /* 1) Agrupar los tiempos por etapa y equipo (vienen ordenados de menor a mayor) */
        $tiemposPorEtapaEquipo = [];
        $equipos = [];
        foreach ($filas as $fila) {
            $idEquipo = (int) $fila["id_equipo"];
            $tiemposPorEtapaEquipo[(int) $fila["etapa"]][$idEquipo][] = (int) $fila["tiempo_segundos"];
            $equipos[$idEquipo] = ['codigo_uci' => $fila["codigo_uci"], 'equipo' => $fila["equipo"]];
        }

        /* 2) Sumar los 3 mejores tiempos de cada equipo en cada etapa y acumularlos */
        $totales = [];
        foreach ($tiemposPorEtapaEquipo as $tiemposEquipos) {
            foreach ($tiemposEquipos as $idEquipo => $tiempos) {
                $totales[$idEquipo] = ($totales[$idEquipo] ?? 0) + array_sum(array_slice($tiempos, 0, 3));
            }
        }

        /* 3) Ordenar por el tiempo total acumulado */
        asort($totales);

        $clasificacion = [];
        $posicion = 1;
        foreach ($totales as $idEquipo => $segundos) {
            $clasificacion[] = [
                'posicion'   => $posicion++,
                'codigo_uci' => $equipos[$idEquipo]['codigo_uci'],
                'equipo'     => $equipos[$idEquipo]['equipo'],
                'tiempo'     => $this->segundosATiempo($segundos)
            ];
        }
        return $clasificacion;
    }

    /* Convierte segundos enteros al formato hh:mm:ss (las horas pueden pasar de 24) */
    private function segundosATiempo(int $segundos): string
    {
        return sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60);
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
