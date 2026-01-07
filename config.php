<?php
// config.php - Configuración de conexión a la base de datos

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'sistema_cotizacion');

// Helper: normalizar cadenas a UTF-8 en tiempo de ejecución (evita mojibake si el archivo está en otra codificación)
if (!function_exists('ensure_utf8')) {
    function ensure_utf8(string $s): string {
        // Si ya es UTF-8 válido, devolver tal cual
        if (function_exists('mb_check_encoding') && mb_check_encoding($s, 'UTF-8')) {
            return $s;
        }

        // Intentar detectar codificación y convertir
        if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
            $enc = mb_detect_encoding($s, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
            if ($enc && strtoupper($enc) !== 'UTF-8') {
                return mb_convert_encoding($s, 'UTF-8', $enc);
            }
        }

        // Fallback a iconv
        if (function_exists('iconv')) {
            $conv = @iconv('ISO-8859-1', 'UTF-8//TRANSLIT', $s);
            if ($conv !== false) return $conv;
        }

        // Último recurso: utf8_encode (convierte ISO-8859-1 -> UTF-8)
        if (function_exists('utf8_encode')) {
            return utf8_encode($s);
        }

        return $s;
    }
}

// Información de la empresa (centralizada) - normalizada a UTF-8
if (!defined('COMPANY_NAME')) define('COMPANY_NAME', ensure_utf8('Aluvijohn'));
if (!defined('COMPANY_LINE1')) define('COMPANY_LINE1', ensure_utf8('Barrio La Concepción La Paz, Honduras C.A'));
if (!defined('COMPANY_LINE2')) define('COMPANY_LINE2', ensure_utf8('Tel: 2774-2282 | Cel: 3388-1442'));
if (!defined('COMPANY_LINE3')) define('COMPANY_LINE3', ensure_utf8('Comayagua, Barrio San Miguel uno 99611493'));
if (!defined('COMPANY_RTN')) define('COMPANY_RTN', ensure_utf8('RTN: 0318-1983-001860'));
if (!defined('COMPANY_CAI')) define('COMPANY_CAI', ensure_utf8('CAI: E1C5C4-A0506F-D34BB7-BAD3A2-5351E0-D6'));

// Ajustes por defecto para moneda, impuesto y recursos
if (!defined('CURRENCY_SYMBOL')) define('CURRENCY_SYMBOL', ensure_utf8('L.'));
if (!defined('TAX_RATE')) define('TAX_RATE', 0.15); // 15% por defecto
if (!defined('LOGO_PATH')) define('LOGO_PATH', 'logo.png');
if (!defined('FAVICON_PATH')) define('FAVICON_PATH', 'favicon.png');

// Extraer color dominante del logo automáticamente (solo PNG/JPEG)
if (!defined('PRIMARY_COLOR')) {
    $logoFile = __DIR__ . '/' . LOGO_PATH;
    $primaryColor = '#0077b6'; // fallback azul
    // Solo intentar si GD está disponible
    if (file_exists($logoFile) && function_exists('imagecolorat')) {
        $ext = strtolower(pathinfo($logoFile, PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
            try {
                if ($ext === 'png' && function_exists('imagecreatefrompng')) {
                    $img = @imagecreatefrompng($logoFile);
                } elseif (($ext === 'jpg' || $ext === 'jpeg') && function_exists('imagecreatefromjpeg')) {
                    $img = @imagecreatefromjpeg($logoFile);
                } else {
                    $img = false;
                }
                if ($img) {
                    $w = imagesx($img);
                    $h = imagesy($img);
                    $histogram = [];
                    // Muestreo rápido: 20x20 grid
                    for ($x = 0; $x < $w; $x += max(1, intval($w/20))) {
                        for ($y = 0; $y < $h; $y += max(1, intval($h/20))) {
                            $rgba = imagecolorat($img, $x, $y);
                            $r = ($rgba >> 16) & 0xFF;
                            $g = ($rgba >> 8) & 0xFF;
                            $b = $rgba & 0xFF;
                            $a = ($rgba & 0x7F000000) >> 24;
                            // Para PNG, alpha es 0 (opaco) a 127 (transparente)
                            if ($ext === 'png' && $a > 100) continue; // ignorar píxeles muy transparentes
                            $key = sprintf('%02x%02x%02x', $r, $g, $b);
                            if (!isset($histogram[$key])) $histogram[$key] = ['count'=>0,'r'=>$r,'g'=>$g,'b'=>$b];
                            $histogram[$key]['count']++;
                        }
                    }
                    if (count($histogram) > 0) {
                        // Tomar los 5 colores más frecuentes
                        usort($histogram, function($a, $b){ return $b['count'] - $a['count']; });
                        $top = array_slice($histogram,0,5);
                        // Elegir el más saturado
                        $maxSat = -1;
                        $best = $top[0];
                        foreach($top as $c){
                            $sat = max($c['r'],$c['g'],$c['b']) - min($c['r'],$c['g'],$c['b']);
                            if($sat > $maxSat){ $maxSat = $sat; $best = $c; }
                        }
                        $primaryColor = sprintf('#%02x%02x%02x', $best['r'], $best['g'], $best['b']);
                    }
                    imagedestroy($img);
                }
            } catch (Exception $e) {
                // fallback
            }
        }
    }
    define('PRIMARY_COLOR', $primaryColor);
}

// Control de debug (activar manualmente en servidor para diagnóstico)
if (!defined('APP_DEBUG')) define('APP_DEBUG', false);

// Requerir versión mínima de PHP (8.0)
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    // Mostrar mensaje claro y detener ejecución
    header('Content-Type: text/plain; charset=utf-8');
    die("Este proyecto requiere PHP 8.0 o superior. Versión actual: " . PHP_VERSION);
}

// Configuración de errores según APP_DEBUG
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    // En producción: registrar errores pero no mostrarlos en pantalla
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

// Zona horaria por defecto (evita warnings al usar date())
if (!ini_get('date.timezone')) {
    date_default_timezone_set('America/Tegucigalpa');
}

// Debug: log cuando se carga config.php (útil para identificar qué PHP/archivo está cargando el config en el servidor)
try {
    $logFile = __DIR__ . '/config_load.log';
    $logLine = date('Y-m-d H:i:s') . " | config.php loaded | PHP_VERSION=" . PHP_VERSION . " | SCRIPT=" . (isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : php_sapi_name()) . "\n";
    // Intentar escribir en modo append; si no se puede, no interrumpir la ejecución
    @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
} catch (Exception $e) {
    // Ignorar errores de logging
}

class Database {
    private $conn;
    
    public function __construct() {
        try {
            // Habilitar reporting de mysqli para que convierta warnings en excepciones
            if (function_exists('mysqli_report')) {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            }

            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

            if ($this->conn->connect_errno) {
                throw new Exception("Error de conexión ({" . DB_HOST . "," . DB_USER . "}): " . $this->conn->connect_error);
            }

            // Forzar charset utf8mb4 y collation si es posible
            if (method_exists($this->conn, 'set_charset')) {
                $this->conn->set_charset('utf8mb4');
            }
        } catch (Exception $e) {
            die("Error: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

// Función para escapar datos
function escape($data) {
    global $db;
    if ($db && $db->getConnection()) {
        return $db->getConnection()->real_escape_string($data);
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>