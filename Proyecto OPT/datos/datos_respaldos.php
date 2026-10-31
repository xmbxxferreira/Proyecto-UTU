<?php
// El respaldo usa las tablas y columnas de esta base. No ejecuta SQL recibido de un archivo.
if (!defined("ACCESO_APLICACION")) exit;
class DatosRespaldos
{
    public static function tablas($conexion)
    {
        $tablas=[];
        foreach ($conexion->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'") as $fila) {
            $nombre=array_values($fila)[0];
            if (!preg_match('/^[a-z][a-z0-9_]*$/',$nombre)) throw new RuntimeException("Nombre de tabla no admitido para el respaldo.");
            $tablas[]=$nombre;
        }
        sort($tablas);return $tablas;
    }

    public static function columnas($conexion,$tabla)
    {
        $columnas=[];
        foreach ($conexion->query("SHOW COLUMNS FROM `".$tabla."`") as $fila) $columnas[$fila["Field"]]=$fila["Type"];
        return $columnas;
    }

    public static function leer($conexion)
    {
        $copia=["formato"=>"vetsoft-respaldo","version"=>2,"fecha"=>date(DATE_ATOM),"tablas"=>[],"columnas"=>[]];
        // La lectura consistente evita combinar dos estados diferentes de una factura.
        $conexion->query("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
        $conexion->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
        try {
            foreach (self::tablas($conexion) as $tabla) {
                $copia["columnas"][$tabla]=self::columnas($conexion,$tabla);
                $copia["tablas"][$tabla]=$conexion->query("SELECT * FROM `".$tabla."`")->fetch_all(MYSQLI_ASSOC);
            }
            $conexion->commit();return $copia;
        } catch (Throwable $error) {$conexion->rollback();throw $error;}
    }

    public static function ordenRelaciones($conexion,$tablas)
    {
        $dependencias=array_fill_keys($tablas,[]);
        $consulta=$conexion->query("SELECT TABLE_NAME,REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL");
        foreach ($consulta as $fila) if ($fila["TABLE_NAME"]!==$fila["REFERENCED_TABLE_NAME"]) $dependencias[$fila["TABLE_NAME"]][]=$fila["REFERENCED_TABLE_NAME"];
        $orden=[];
        while ($dependencias) {
            $encontrado=false;
            foreach ($dependencias as $tabla=>$padres) if (!array_diff($padres,$orden)) {
                $orden[]=$tabla;unset($dependencias[$tabla]);$encontrado=true;
            }
            if (!$encontrado) throw new RuntimeException("No se pudo ordenar las relaciones de la base.");
        }
        return $orden;
    }

    public static function adaptarInicioAtencion($conexion,$copia)
    {
        // Una copia anterior no tenía la hora de inicio. Solo se admite esa diferencia conocida.
        // La firma se comprueba antes de llegar aquí; el resto de las tablas conserva su validación.
        $actuales=self::columnas($conexion,"cita");$anteriores=$actuales;
        unset($anteriores["fecha_inicio_atencion"]);
        if (($copia["columnas"]["cita"] ?? null)!==$anteriores) return $copia;
        if (!is_array($copia["tablas"]["cita"] ?? null)) return $copia;
        foreach ($copia["tablas"]["cita"] as &$fila) {
            if (!is_array($fila) || array_keys($fila)!==array_keys($anteriores)) throw new RuntimeException("Hay una cita incompleta en el respaldo.");
            $ordenada=[];
            foreach ($actuales as $campo=>$tipo) $ordenada[$campo]=$campo==="fecha_inicio_atencion" ? null : $fila[$campo];
            $fila=$ordenada;
        }
        unset($fila);$copia["columnas"]["cita"]=$actuales;
        return $copia;
    }

    public static function validar($conexion,$copia)
    {
        if (($copia["formato"] ?? "")!=="vetsoft-respaldo" || ($copia["version"] ?? 0)!==2 || !is_array($copia["tablas"] ?? null) || !is_array($copia["columnas"] ?? null)) throw new RuntimeException("El archivo no corresponde a un respaldo de esta versión.");
        $tablas=array_keys($copia["tablas"]);sort($tablas);
        if ($tablas!==self::tablas($conexion)) throw new RuntimeException("Las tablas del respaldo no coinciden con la instalación. Actualizá primero el programa.");
        foreach ($tablas as $tabla) {
            $columnas=self::columnas($conexion,$tabla);
            if (($copia["columnas"][$tabla] ?? null)!==$columnas || !is_array($copia["tablas"][$tabla])) throw new RuntimeException("La estructura del respaldo no coincide: ".$tabla.".");
            foreach ($copia["tablas"][$tabla] as $fila) if (!is_array($fila) || array_keys($fila)!==array_keys($columnas)) throw new RuntimeException("Hay un registro incompleto en el respaldo.");
        }
    }

    public static function escribir($conexion,$copia)
    {
        self::validar($conexion,$copia);
        $orden=self::ordenRelaciones($conexion,self::tablas($conexion));
        $versionActual=1;
        foreach ($conexion->query("SELECT version_sesion FROM usuario FOR UPDATE") as $usuarioActual) $versionActual=max($versionActual,(int)$usuarioActual["version_sesion"]);
        foreach ($copia["tablas"]["usuario"] as $usuario) $versionActual=max($versionActual,(int)$usuario["version_sesion"]);
        if ($versionActual>=2147483646) throw new RuntimeException("No se puede generar una nueva versión de sesión.");
        $conservarBitacora=$conexion->query("SELECT 1 FROM bitacora LIMIT 1")->num_rows>0;
        // Se borran primero hijos y luego padres, sin desactivar las claves foráneas.
        foreach (array_reverse($orden) as $tabla) if (!($tabla==="bitacora" && $conservarBitacora)) $conexion->query("DELETE FROM `".$tabla."`");
        foreach ($orden as $tabla) {
            if ($tabla==="bitacora" && $conservarBitacora) continue;
            $campos=array_keys($copia["columnas"][$tabla]);
            $sql="INSERT INTO `".$tabla."` (`".implode("`,`",$campos)."`) VALUES (".implode(",",array_fill(0,count($campos),"?")).")";
            $consulta=$conexion->prepare($sql);
            foreach ($copia["tablas"][$tabla] as $fila) {
                $valores=array_values($fila);
                // Las cadenas conservan ceros iniciales y NULL se envía como un valor nulo.
                $consulta->bind_param(str_repeat("s",count($valores)),...$valores);$consulta->execute();
            }
            $consulta->close();
        }
        // Un respaldo nunca reactiva enlaces de contraseña ni sesiones antiguas.
        $conexion->query("UPDATE usuario SET version_sesion=".($versionActual+1));
        $conexion->query("UPDATE recuperacion_clave SET usado=1");
        // Restaurar datos antiguos no elimina la constancia del campo incorporado a esta versión.
        $conexion->query("INSERT IGNORE INTO version_esquema(version) VALUES(3)");
    }
}
