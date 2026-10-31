<?php
// Envío SMTP sencillo. La cuenta y la clave se leen de la configuración privada.
// La integración está preparada: la cuenta de correo se configura más adelante.
// No se escriben claves reales en este archivo. El controlador de recuperación informa un fallo
// si SMTP no está disponible; los avisos de Agenda permanecen dentro de la aplicación.
if (!defined("ACCESO_APLICACION")) exit;
function enviarCorreoRecuperacion($destino,$enlace)
{
    global $configuracionApp;
    $host=$configuracionApp["correo_host"];$remitente=$configuracionApp["correo_remitente"];
    if (!preg_match('/^[A-Za-z0-9.\-]+$/',$host) || !filter_var($remitente,FILTER_VALIDATE_EMAIL) || !filter_var($destino,FILTER_VALIDATE_EMAIL)) throw new RuntimeException("Revisá la configuración del correo.");
    $seguridad=$configuracionApp["correo_seguridad"];
    if (!in_array($seguridad,["tls","ssl","ninguna"],true) || ($seguridad==="ninguna" && !in_array($host,["localhost","127.0.0.1"],true))) throw new RuntimeException("El correo externo necesita una conexión segura.");
    $contexto=stream_context_create(["ssl"=>["verify_peer"=>true,"verify_peer_name"=>true,"peer_name"=>$host]]);
    $conexion=@stream_socket_client(($seguridad==="ssl" ? "ssl://" : "tcp://").$host.":".(int)$configuracionApp["correo_puerto"],$codigo,$error,3,STREAM_CLIENT_CONNECT,$contexto);
    if (!$conexion) throw new RuntimeException("No se pudo conectar con el servidor de correo.");
    stream_set_timeout($conexion,3);
    try {
        esperarRespuestaCorreo($conexion,220);
        comandoCorreo($conexion,"EHLO vetsoft.local",250);
        if ($seguridad==="tls") {
            comandoCorreo($conexion,"STARTTLS",220);
            if (!@stream_socket_enable_crypto($conexion,true,STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT|STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException("No se pudo proteger la conexión del correo.");
            comandoCorreo($conexion,"EHLO vetsoft.local",250);
        }
        if ($configuracionApp["correo_usuario"]!=="") {
            comandoCorreo($conexion,"AUTH LOGIN",334);
            comandoCorreo($conexion,base64_encode($configuracionApp["correo_usuario"]),334);
            comandoCorreo($conexion,base64_encode($configuracionApp["correo_clave"]),235);
        }
        comandoCorreo($conexion,"MAIL FROM:<".$remitente.">",250);
        comandoCorreo($conexion,"RCPT TO:<".$destino.">",250);
        comandoCorreo($conexion,"DATA",354);
        $cuerpo="Se solicitó cambiar la contraseña de tu cuenta en Clínica Veterinaria Sienra.\r\n\r\nAbrí este enlace dentro de los próximos 15 minutos:\r\n".$enlace."\r\n\r\nEl enlace sirve una sola vez. Si no lo solicitaste, podés ignorar este mensaje.\r\n";
        $mensaje="From: ".$remitente."\r\nTo: ".$destino."\r\nSubject: =?UTF-8?B?".base64_encode("Recuperar acceso a VetSoft")."?=\r\nDate: ".date(DATE_RFC2822)."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($cuerpo),76,"\r\n");
        fwrite($conexion,$mensaje."\r\n.\r\n");esperarRespuestaCorreo($conexion,250);
        comandoCorreo($conexion,"QUIT",221);
    } finally { fclose($conexion); }
}

function comandoCorreo($conexion,$comando,$esperado)
{
    if (fwrite($conexion,$comando."\r\n")===false) throw new RuntimeException("El servidor de correo no respondió.");
    esperarRespuestaCorreo($conexion,$esperado);
}

function esperarRespuestaCorreo($conexion,$esperado)
{
    $linea="";$cantidad=0;
    do {
        $linea=fgets($conexion,2048);
        if ($linea===false || ++$cantidad>100) throw new RuntimeException("El servidor de correo no respondió a tiempo.");
    } while (strlen($linea)>3 && $linea[3]==="-");
    if ((int)substr($linea,0,3)!==$esperado) throw new RuntimeException("El servidor de correo rechazó el envío.");
}
