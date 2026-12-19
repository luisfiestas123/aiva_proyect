<?php

namespace App\Modules\Business\Services;

/**
 * Extracción best-effort de productos desde un .docx (Word), usando ZipArchive + regex
 * sobre word/document.xml (sin dependencias externas). Genérico para cualquier rubro.
 *
 * Heurística: cada párrafo/renglón que termina (o contiene) un monto se interpreta como
 * "nombre ... precio". Las líneas cortas sin números se tratan como categoría/encabezado.
 * La confianza es moderada (0.6): el dueño revisa antes de publicar. Para datos exactos,
 * se recomienda la plantilla Excel.
 */
class DocxProductParserService
{
    public function parseFile(string $filePath): array
    {
        if (!class_exists('\ZipArchive') || !is_file($filePath)) {
            return [];
        }
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false || $xml === '') {
            return [];
        }

        $lines = $this->extractLines($xml);
        $items = [];
        $currentCategory = 'General';

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $price = $this->findPrice($line);
            if ($price === null) {
                // Línea corta sin dígitos => probable encabezado/categoría.
                if (mb_strlen($line) <= 40 && !preg_match('/\d/', $line)) {
                    $currentCategory = $line;
                }
                continue;
            }
            $name = $this->nameBeforePrice($line);
            if ($name === '' || mb_strlen($name) < 2) {
                continue;
            }
            $items[] = [
                'name' => $name,
                'category' => $currentCategory,
                'price' => $price,
                'description' => null,
                'confidence' => 0.6,
            ];
        }
        return $items;
    }

    /** Devuelve una línea de texto por párrafo del documento. */
    protected function extractLines(string $xml): array
    {
        // Marcar fin de párrafo y saltos como separadores de línea.
        $xml = str_replace(['</w:p>', '<w:br/>', '<w:br />', '</w:tr>'], "\n", $xml);
        $segments = explode("\n", $xml);
        $lines = [];
        foreach ($segments as $seg) {
            if (!preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $seg, $m)) {
                continue;
            }
            $text = '';
            foreach ($m[1] as $t) {
                $text .= html_entity_decode($t, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
            // En tablas, separar celdas con espacio (ya unidas por w:t consecutivos).
            $lines[] = $text;
        }
        return $lines;
    }

    /** Detecta un monto en la línea (S/ 12.50, 12.50, 12,50). */
    protected function findPrice(string $line): ?float
    {
        if (preg_match('/s\/\.?\s*(\d{1,6}(?:[.,]\d{1,2})?)/i', $line, $m)) {
            $n = (float)str_replace(',', '.', $m[1]);
            if ($n > 0) return $n;
        }
        // Monto al final de la línea sin símbolo.
        if (preg_match('/(\d{1,6}(?:[.,]\d{1,2}))\s*$/', trim($line), $m)) {
            $n = (float)str_replace(',', '.', $m[1]);
            if ($n > 0) return $n;
        }
        return null;
    }

    /** Nombre = texto antes del precio, sin símbolos sobrantes. */
    protected function nameBeforePrice(string $line): string
    {
        $name = preg_replace('/s\/\.?\s*\d{1,6}(?:[.,]\d{1,2})?/i', '', $line);
        $name = preg_replace('/\d{1,6}(?:[.,]\d{1,2})?\s*$/', '', (string)$name);
        $name = trim((string)$name, " \t.-:·•\u{00A0}");
        return trim((string)$name);
    }
}
