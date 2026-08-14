<?php

namespace App\Libraries;

/**
 * Numeracion de apartamentos por piso. Fuente unica usada por el generador del
 * panel (ClienteConfiguracionController) y por cualquier comando de regeneracion,
 * para que la logica no se duplique ni derive.
 *
 * El identificador se arma como {numero de piso}{apartamento con relleno}, y el
 * piso puede arrancar en cualquier valor real (p. ej. 3 cuando los pisos 1-2 son
 * recepcion/parqueaderos). Ejemplo: plan(3, 8, 8, 1) => 301..308, 401.., 1008.
 */
final class ApartmentGenerator
{
    /**
     * @return list<array{piso: int, identificador: string}>
     */
    public static function plan(int $pisoInicial, int $pisos, int $aptosPorPiso, int $aptoDesde): array
    {
        $digits = max(2, strlen((string) ($aptoDesde + $aptosPorPiso - 1)));
        $units  = [];

        for ($pisoOffset = 0; $pisoOffset < $pisos; $pisoOffset++) {
            $piso = $pisoInicial + $pisoOffset;
            for ($offset = 0; $offset < $aptosPorPiso; $offset++) {
                $aptoNumber = $aptoDesde + $offset;
                $units[]    = [
                    'piso'          => $piso,
                    'identificador' => $piso . str_pad((string) $aptoNumber, $digits, '0', STR_PAD_LEFT),
                ];
            }
        }

        return $units;
    }
}
