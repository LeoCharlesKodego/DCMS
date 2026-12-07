<?php

namespace App\Services;

use RuntimeException;

/**
 * Reads font families and sizes used in a DOCX from the file itself (styles,
 * runs, headers, footers, tables).
 *
 * This is read-only and is NOT the format authority. It is shown next to the
 * preview purely for information.
 */
class DocumentFontReader
{
    /**
     * Return a list of unique font strings for the document, e.g.
     * ['Arial 11', 'Arial 10 Bold'].
     */
    public function detectedFonts(string $docxPath): array
    {
        if (! file_exists($docxPath)) {
            throw new RuntimeException('The DOCX file could not be found.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($docxPath) !== true) {
            throw new RuntimeException('The DOCX package could not be opened.');
        }

        try {
            $fonts = [];
            $xmls = $this->docxFiles($zip);
            foreach ($xmls as $xmlPath) {
                $xml = $zip->getFromName($xmlPath);
                if ($xml === false) {
                    continue;
                }
                $fonts = array_merge($fonts, $this->fontsFromXml($xml));
            }
        } finally {
            $zip->close();
        }

        return array_values(array_unique($fonts));
    }

    private function docxFiles(\ZipArchive $zip): array
    {
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, 'word/')
                && (str_ends_with($name, '.xml') || str_ends_with($name, '.rels'))) {
                $files[] = $name;
            }
        }
        return $files;
    }

    private function fontsFromXml(string $xml): array
    {
        $doc = new \DOMDocument();
        if ($doc->loadXML($xml) === false) {
            return [];
        }

        $fonts = [];
        $this->collectRunFonts($doc, $fonts);
        $this->collectStyleFonts($doc, $fonts);

        return $fonts;
    }

    private function collectRunFonts(\DOMDocument $doc, array &$fonts): void
    {
        $ns = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

        $runs = $doc->getElementsByTagNameNS($ns, 'r');
        foreach ($runs as $run) {
            $rPr = $run->getElementsByTagNameNS($ns, 'rPr')->item(0);
            $fontsNode = $rPr?->getElementsByTagNameNS($ns, 'rFonts')->item(0);
            $szNode = $rPr?->getElementsByTagNameNS($ns, 'sz')->item(0);
            $bNode = $rPr?->getElementsByTagNameNS($ns, 'b')->item(0);

            $font = $fontsNode ? $this->fontNameFromRfonts($fontsNode) : 'Arial';
            $size = $szNode ? $this->sizeFromSz($szNode) : 11;
            $bold = $bNode && $bNode->getAttribute('w:val') === '1';

            $fonts[] = $font.' '.ceil($size).($bold ? ' Bold' : '');
        }
    }

    private function collectStyleFonts(\DOMDocument $doc, array &$fonts): void
    {
        $ns = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

        $stylesNode = $doc->getElementsByTagNameNS($ns, 'styles')->item(0);
        if (! $stylesNode) {
            return;
        }

        $styles = $stylesNode->getElementsByTagNameNS($ns, 'style');
        foreach ($styles as $style) {
            $styleId = $style->getAttribute('w:styleId');
            if ($styleId === null) {
                continue;
            }

            $rPr = $style->getElementsByTagNameNS($ns, 'rPr')->item(0);
            $fontsNode = $rPr?->getElementsByTagNameNS($ns, 'rFonts')->item(0);
            $szNode = $rPr?->getElementsByTagNameNS($ns, 'sz')->item(0);

            $font = $fontsNode ? $this->fontNameFromRfonts($fontsNode) : 'Arial';
            $size = $szNode ? $this->sizeFromSz($szNode) : 11;

            $fonts[] = $font.' '.ceil($size);
        }
    }

    private function fontNameFromRfonts(\DOMElement $rfonts): string
    {
        $ascii = $rfonts->getAttribute('w:ascii');
        $hAnsi = $rfonts->getAttribute('w:hAnsi');

        return $ascii !== '' ? $ascii : ($hAnsi !== '' ? $hAnsi : 'Arial');
    }

    private function sizeFromSz(\DOMElement $sz): int
    {
        $val = (int) $sz->getAttribute('w:val');
        return $val > 0 ? (int) ceil($val / 2) : 11;
    }
}
