<?php
// La misma configuración se usa al ingresar, registrarse y recuperar la contraseña.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
function crearCaptchaLegible()
{
    // Se evitan pares parecidos como O/0, I/1, B/8 y S/5.
    $frase=new Gregwar\Captcha\PhraseBuilder(5,"ACDEFGHJKMNPQRTUVWXY");
    $captcha=new Gregwar\Captcha\CaptchaBuilder(null,$frase);
    $captcha->setBackgroundColor(255,255,255);
    $captcha->setTextColor(45,35,50);
    // Un poco de inclinación y líneas suaves dificultan la lectura automática.
    $captcha->setLineColor(175,165,185);
    $captcha->setMaxBehindLines(2);
    $captcha->setMaxFrontLines(1);
    $captcha->setDistortion(false);
    $captcha->setScatterEffect(false);
    $captcha->setMaxAngle(12);
    $captcha->setMaxOffset(3);
    $captcha->build(190,62,dirname(__DIR__)."/vendor/gregwar/captcha/src/Gregwar/Captcha/Font/captcha0.ttf");
    return $captcha;
}
