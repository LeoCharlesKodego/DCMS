<?php

namespace Tests\Feature;

use App\Services\DocumentFontReader;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentFontReaderTest extends TestCase
{
    public function test_detected_fonts_read_from_sample_docx(): void
    {
        $docxPath = sys_get_temp_dir().'/sample.docx';
        $zip = new \ZipArchive();
        $zip->open($docxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/><w:sz w:val="22"/></w:rPr><w:t>Arial 11 sample text</w:t></w:r></w:p></w:body></w:document>');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->close();

        $reader = new DocumentFontReader();
        $fonts = $reader->detectedFonts($docxPath);
        $this->assertContains('Arial 11', $fonts);
    }
}
