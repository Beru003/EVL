<?php

namespace App\Services;

use DOMDocument;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Process;
use ZipArchive;

class DocumentTextExtractor
{
    /** Return text indexed by one-based page or slide number. */
    public function extract(string $bytes, string $extension): array
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'evl-'.bin2hex(random_bytes(16));
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Direktori sementara tidak tersedia.');
        }

        try {
            $file = $directory.'/document.'.$extension;
            if (file_put_contents($file, $bytes) === false) {
                throw new RuntimeException('Dokumen tidak dapat disiapkan.');
            }
            if ($extension === 'pdf') {
                $pdf = (new Parser)->parseFile($file);
                $pages = [];
                foreach ($pdf->getPages() as $index => $page) {
                    $pages[$index + 1] = $page->getText();
                }

                return $pages;
            }
            if ($extension === 'ppt') {
                // LibreOffice is needed for the legacy binary PPT format.
                $profilePath = str_replace('\\', '/', $directory.'/profile');
                $profile = 'file://'.(str_starts_with($profilePath, '/') ? '' : '/').$profilePath;
                $profile = str_replace(' ', '%20', $profile);
                $process = new Process([
                    config('evaluasi.soffice_binary', 'soffice'),
                    '-env:UserInstallation='.$profile, '--headless', '--norestore',
                    '--convert-to', 'pptx', '--outdir', $directory, $file,
                ]);
                $process->setTimeout(60);
                $process->mustRun();
                $file = $directory.'/document.pptx';
                if (! is_file($file)) {
                    throw new RuntimeException('Konversi PPT gagal.');
                }
            } elseif ($extension !== 'pptx') {
                throw new RuntimeException('Format dokumen tidak didukung.');
            }

            return $this->extractPptx($file);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private function extractPptx(string $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            throw new RuntimeException('PPTX tidak dapat dibaca.');
        }
        try {
            $readXml = function (string $path) use ($zip): DOMDocument {
                $stat = $zip->statName($path);
                if (! $stat || $stat['size'] > 8 * 1024 * 1024) {
                    throw new RuntimeException('Struktur PPTX tidak valid atau terlalu besar.');
                }
                $xml = $zip->getFromName($path);
                $dom = new DOMDocument;
                if ($xml === false || str_contains($xml, '<!DOCTYPE') || ! @$dom->loadXML($xml, LIBXML_NONET)) {
                    throw new RuntimeException('XML PPTX tidak valid.');
                }

                return $dom;
            };
            $presentation = $readXml('ppt/presentation.xml');
            $relations = $readXml('ppt/_rels/presentation.xml.rels');
            $targets = [];
            foreach ($relations->getElementsByTagName('Relationship') as $relation) {
                if ($relation->getAttribute('TargetMode') !== 'External') {
                    $targets[$relation->getAttribute('Id')] = $relation->getAttribute('Target');
                }
            }
            $pages = [];
            foreach ($presentation->getElementsByTagName('sldId') as $slide) {
                if (count($pages) >= 500) {
                    throw new RuntimeException('Jumlah salindia melebihi batas pemrosesan.');
                }
                $target = $targets[$slide->getAttribute('r:id')] ?? '';
                $path = str_starts_with($target, '/') ? ltrim($target, '/') : 'ppt/'.$target;
                if (! preg_match('~^ppt/slides/slide[0-9]+\.xml$~', $path)) {
                    throw new RuntimeException('Referensi salindia tidak valid.');
                }
                $dom = $readXml($path);
                $paragraphs = [];
                foreach ($dom->getElementsByTagName('p') as $paragraph) {
                    if ($paragraph->namespaceURI !== 'http://schemas.openxmlformats.org/drawingml/2006/main') {
                        continue;
                    }
                    $line = '';
                    foreach ($paragraph->getElementsByTagName('t') as $node) {
                        $line .= $node->textContent;
                    }
                    $paragraphs[] = $line;
                }
                $pages[count($pages) + 1] = implode("\n", $paragraphs);
            }

            return $pages;
        } finally {
            $zip->close();
        }
    }
}
