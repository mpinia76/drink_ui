<?php
/**
 * TODO trabajar en el manejo de errores genéricos.
 * 
 * P,ej: mostrar una página linda y registrar el error: log + email.
 * 
 */

function shutdown() {
 // Solo errores fatales: error_get_last() también devuelve warnings y deprecations
 // (en PHP 8 hay muchas más), y volcarlos rompería las respuestas HTML/JSON.
 $error = error_get_last();
 if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
   //ob_clean();
   echo "<pre>";
   var_dump($error);
   echo "</pre>";
  }
}

register_shutdown_function('shutdown');


?>
