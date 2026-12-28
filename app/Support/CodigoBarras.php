<?php

namespace App\Support;

/**
 * Generador puro de códigos de barras Code 128B en formato SVG vectorial.
 *
 * No requiere extensiones externas ni librerías de terceros; produce barras
 * exactas con dígito de verificación módulo 103 y zonas mudas estándar,
 * legibles por pistolas láser/CCD USB-Bluetooth y cámaras móviles.
 */
class CodigoBarras
{
    /**
     * Patrones de ancho (módulos) para los 107 símbolos Code 128 (0..106).
     * Cada entrada alterna barra/espacio (6 dígitos; Stop = 7 dígitos).
     */
    private const PATRONES = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    private const START_B = 104;

    private const STOP = 106;

    /**
     * Limpia el texto dejando únicamente ASCII imprimible (32..126) soportado por Code 128B.
     */
    public static function normalizar(string $texto): string
    {
        $limpio = preg_replace('/[^\x20-\x7E]/', '', trim($texto)) ?? '';

        return mb_substr($limpio, 0, 64);
    }

    /**
     * Codifica una cadena en secuencia de valores de símbolo Code 128B (incluyendo Start B, checksum y Stop).
     *
     * @return array<int, int>
     */
    public static function codificar(string $texto): array
    {
        $normalizado = self::normalizar($texto);
        if ($normalizado === '') {
            throw new \InvalidArgumentException('El código de barras no contiene caracteres ASCII válidos.');
        }

        $simbolos = [self::START_B];
        $checksum = self::START_B;

        $longitud = strlen($normalizado);
        for ($i = 0; $i < $longitud; $i++) {
            $valor = ord($normalizado[$i]) - 32;
            $simbolos[] = $valor;
            $checksum += $valor * ($i + 1);
        }

        $simbolos[] = $checksum % 103;
        $simbolos[] = self::STOP;

        return $simbolos;
    }

    /**
     * Genera el SVG vectorial del código de barras Code 128B.
     */
    public static function svg(string $texto, int $alto = 52, int $escalaX = 2, int $zonaMuda = 10): string
    {
        $simbolos = self::codificar($texto);
        $x = $zonaMuda * $escalaX;
        $barras = [];

        foreach ($simbolos as $simbolo) {
            $patron = self::PATRONES[$simbolo];
            $len = strlen($patron);
            for ($i = 0; $i < $len; $i++) {
                $ancho = ((int) $patron[$i]) * $escalaX;
                if ($i % 2 === 0) {
                    $barras[] = '<rect x="'.$x.'" y="0" width="'.$ancho.'" height="'.$alto.'" fill="#000000"/>';
                }
                $x += $ancho;
            }
        }

        $anchoTotal = $x + ($zonaMuda * $escalaX);
        $textoEscapado = htmlspecialchars(self::normalizar($texto), ENT_QUOTES | ENT_XML1, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$anchoTotal.' '.$alto.'" width="100%" height="'.$alto.'" role="img" aria-label="Código de barras '.$textoEscapado.'" preserveAspectRatio="xMidYMid meet">'
            .'<rect width="'.$anchoTotal.'" height="'.$alto.'" fill="#ffffff"/>'
            .implode('', $barras)
            .'</svg>';
    }
}
