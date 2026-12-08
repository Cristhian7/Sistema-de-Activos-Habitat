<?php

namespace App\Support\Importacion;

use DOMDocument;
use DOMElement;
use RuntimeException;

/**
 * Lector mínimo de archivos Excel (.xlsx) que solo lee los valores de la primera hoja.
 *
 * No necesita librerías externas ni la extensión zip de PHP: si ZipArchive está disponible la usa,
 * si no, lee el archivo comprimido por su cuenta (un .xlsx es un .zip con archivos XML adentro).
 *
 * Devuelve: [numeroDeFila => [indiceDeColumna (0 = A) => texto]]
 */
class LectorXlsx
{
    // Límites para no procesar archivos maliciosos o desproporcionados
    private const MAX_ARCHIVO = 15 * 1024 * 1024;        // 15 MB comprimido
    private const MAX_PARTE_DESCOMPRIMIDA = 80 * 1024 * 1024; // 80 MB por cada XML interno

    /** @var array<string, string> nombre interno => contenido descomprimido */
    private array $partes = [];

    public static function leer(string $ruta): array
    {
        return (new self())->leerPrimeraHoja($ruta);
    }

    private function leerPrimeraHoja(string $ruta): array
    {
        if (!is_file($ruta) || filesize($ruta) === 0) {
            throw new RuntimeException('No se encontró el archivo o está vacío.');
        }

        if (filesize($ruta) > self::MAX_ARCHIVO) {
            throw new RuntimeException('El archivo es demasiado grande (máximo 15 MB).');
        }

        $binario = file_get_contents($ruta);

        if (substr($binario, 0, 4) !== "PK\x03\x04") {
            throw new RuntimeException('El archivo no es un Excel válido (.xlsx). Si es un .xls antiguo o un .csv, ábrelo en Excel y guárdalo como "Libro de Excel (.xlsx)".');
        }

        $this->partes = $this->descomprimir($binario, $ruta);

        $hoja = $this->rutaPrimeraHoja();
        $compartidos = $this->textosCompartidos();

        if (!isset($this->partes[$hoja])) {
            throw new RuntimeException('No se encontró la hoja de datos dentro del Excel.');
        }

        return $this->filasDeHoja($this->partes[$hoja], $compartidos);
    }

    // ------------------------------------------------------------------
    // Descompresión
    // ------------------------------------------------------------------

    /** Solo se extraen los XML que hacen falta (libro, relaciones, textos y hojas). */
    private function necesaria(string $nombre): bool
    {
        return $nombre === 'xl/workbook.xml'
            || $nombre === 'xl/_rels/workbook.xml.rels'
            || $nombre === 'xl/sharedStrings.xml'
            || str_starts_with($nombre, 'xl/worksheets/sheet');
    }

    private function descomprimir(string $binario, string $ruta): array
    {
        if (class_exists(\ZipArchive::class)) {
            return $this->descomprimirConZipArchive($ruta);
        }

        return $this->descomprimirManual($binario);
    }

    private function descomprimirConZipArchive(string $ruta): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el Excel: el archivo está dañado.');
        }

        $partes = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $info = $zip->statIndex($i);
            $nombre = ltrim(str_replace('\\', '/', $info['name']), '/');

            if (!$this->necesaria($nombre)) {
                continue;
            }

            if ($info['size'] > self::MAX_PARTE_DESCOMPRIMIDA) {
                $zip->close();
                throw new RuntimeException('El Excel tiene una hoja demasiado grande para procesarse.');
            }

            $partes[$nombre] = (string) $zip->getFromIndex($i);
        }

        $zip->close();

        return $partes;
    }

    /**
     * Lee el índice del .zip (directorio central) y extrae las partes necesarias.
     * Soporta archivos guardados sin comprimir (método 0) y comprimidos con deflate (método 8),
     * que son los que genera Excel.
     */
    private function descomprimirManual(string $binario): array
    {
        $fin = strrpos($binario, "PK\x05\x06");

        if ($fin === false || strlen($binario) - $fin < 22) {
            throw new RuntimeException('No se pudo abrir el Excel: el archivo está dañado o incompleto.');
        }

        $eocd = unpack('Vfirma/vdisco/vdiscoInicio/vEntradasDisco/ventradas/Vtamano/Vinicio/vcomentario', substr($binario, $fin, 22));
        $posicion = $eocd['inicio'];
        $partes = [];

        for ($i = 0; $i < $eocd['entradas']; $i++) {
            if (substr($binario, $posicion, 4) !== "PK\x01\x02") {
                throw new RuntimeException('No se pudo abrir el Excel: el índice del archivo está dañado.');
            }

            $c = unpack(
                'Vfirma/vversion/vnecesaria/vbandera/vmetodo/vhora/vfecha/Vcrc/Vcomprimido/Vdescomprimido/vlargoNombre/vlargoExtra/vlargoComentario/vdisco/vatribInt/VatribExt/Vlocal',
                substr($binario, $posicion, 46)
            );

            $nombre = ltrim(str_replace('\\', '/', substr($binario, $posicion + 46, $c['largoNombre'])), '/');
            $posicion += 46 + $c['largoNombre'] + $c['largoExtra'] + $c['largoComentario'];

            if (!$this->necesaria($nombre)) {
                continue;
            }

            if ($c['descomprimido'] > self::MAX_PARTE_DESCOMPRIMIDA) {
                throw new RuntimeException('El Excel tiene una hoja demasiado grande para procesarse.');
            }

            // Encabezado local: el contenido empieza después de su nombre y su campo extra
            if (substr($binario, $c['local'], 4) !== "PK\x03\x04") {
                throw new RuntimeException('No se pudo abrir el Excel: el archivo está dañado.');
            }

            $local = unpack('Vfirma/vversion/vbandera/vmetodo/vhora/vfecha/Vcrc/Vcomprimido/Vdescomprimido/vlargoNombre/vlargoExtra', substr($binario, $c['local'], 30));
            $datos = substr($binario, $c['local'] + 30 + $local['largoNombre'] + $local['largoExtra'], $c['comprimido']);

            $contenido = match ((int) $c['metodo']) {
                0 => $datos,
                8 => @gzinflate($datos, self::MAX_PARTE_DESCOMPRIMIDA),
                default => false,
            };

            if ($contenido === false) {
                throw new RuntimeException('No se pudo leer el Excel: usa un formato de compresión no soportado. Ábrelo en Excel y vuelve a guardarlo como .xlsx.');
            }

            $partes[$nombre] = $contenido;
        }

        return $partes;
    }

    // ------------------------------------------------------------------
    // Lectura del contenido
    // ------------------------------------------------------------------

    private function xml(string $contenido): DOMDocument
    {
        $doc = new DOMDocument();
        // Sin acceso a red ni expansión de entidades externas
        $ok = @$doc->loadXML($contenido, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);

        if (!$ok) {
            throw new RuntimeException('No se pudo leer el contenido del Excel: el archivo está dañado.');
        }

        return $doc;
    }

    // La primera hoja del libro (según el orden de las pestañas)
    private function rutaPrimeraHoja(): string
    {
        $porDefecto = 'xl/worksheets/sheet1.xml';

        if (!isset($this->partes['xl/workbook.xml'], $this->partes['xl/_rels/workbook.xml.rels'])) {
            return $porDefecto;
        }

        $hoja = $this->xml($this->partes['xl/workbook.xml'])->getElementsByTagName('sheet')->item(0);

        if (!$hoja instanceof DOMElement) {
            return $porDefecto;
        }

        $idRelacion = $hoja->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')
            ?: $hoja->getAttribute('r:id');

        foreach ($this->xml($this->partes['xl/_rels/workbook.xml.rels'])->getElementsByTagName('Relationship') as $rel) {
            if ($rel->getAttribute('Id') === $idRelacion) {
                $destino = $rel->getAttribute('Target');

                return str_starts_with($destino, '/') ? ltrim($destino, '/') : 'xl/' . ltrim($destino, './');
            }
        }

        return $porDefecto;
    }

    // Textos que Excel guarda una sola vez y las celdas referencian por número
    private function textosCompartidos(): array
    {
        if (!isset($this->partes['xl/sharedStrings.xml'])) {
            return [];
        }

        $textos = [];

        foreach ($this->xml($this->partes['xl/sharedStrings.xml'])->getElementsByTagName('si') as $si) {
            $textos[] = $this->textoDe($si);
        }

        return $textos;
    }

    // Concatena los <t> de un texto (con formato o sin él), sin las guías fonéticas (<rPh>)
    private function textoDe(DOMElement $nodo): string
    {
        $texto = '';

        foreach ($nodo->getElementsByTagName('t') as $t) {
            if ($t->parentNode instanceof DOMElement && $t->parentNode->localName === 'rPh') {
                continue;
            }
            $texto .= $t->textContent;
        }

        return $texto;
    }

    private function filasDeHoja(string $contenido, array $compartidos): array
    {
        $filas = [];
        $numeroAnterior = 0;

        foreach ($this->xml($contenido)->getElementsByTagName('row') as $row) {
            $numero = (int) $row->getAttribute('r') ?: $numeroAnterior + 1;
            $numeroAnterior = $numero;
            $celdas = [];
            $columnaAnterior = -1;

            foreach ($row->getElementsByTagName('c') as $c) {
                $referencia = $c->getAttribute('r');
                $columna = $referencia !== '' ? $this->indiceColumna($referencia) : $columnaAnterior + 1;
                $columnaAnterior = $columna;

                $tipo = $c->getAttribute('t');
                $v = $c->getElementsByTagName('v')->item(0);
                $valor = $v ? $v->textContent : '';

                $texto = match ($tipo) {
                    's'         => $compartidos[(int) $valor] ?? '',
                    'inlineStr' => ($is = $c->getElementsByTagName('is')->item(0)) instanceof DOMElement ? $this->textoDe($is) : '',
                    'b'         => $valor === '1' ? 'VERDADERO' : 'FALSO',
                    default     => $valor,   // números, fechas (como número de serie) y fórmulas ya calculadas
                };

                $texto = trim(str_replace("\u{00A0}", ' ', $texto));

                if ($texto !== '') {
                    $celdas[$columna] = $texto;
                }
            }

            if ($celdas) {
                $filas[$numero] = $celdas;
            }
        }

        return $filas;
    }

    // "A1" -> 0, "B7" -> 1, "AA3" -> 26
    private function indiceColumna(string $referencia): int
    {
        $letras = preg_replace('/[^A-Z]/', '', strtoupper($referencia));
        $indice = 0;

        foreach (str_split($letras) as $letra) {
            $indice = $indice * 26 + (ord($letra) - 64);
        }

        return $indice - 1;
    }
}
