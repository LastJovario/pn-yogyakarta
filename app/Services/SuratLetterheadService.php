<?php

namespace App\Services;

use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\SimpleType\Jc;
use RuntimeException;

class SuratLetterheadService
{
    public const RELATIVE_PATH = 'assets/images/KOPSURAT.jpg';

    private static ?string $cachedDataUri = null;

    /**
     * Ambil path absolut file kop surat utama dan pastikan tersedia serta dapat dibaca.
     */
    public function getAbsolutePath(): string
    {
        $path = public_path(self::RELATIVE_PATH);

        if (!file_exists($path) || !is_file($path)) {
            throw new RuntimeException(
                'Aset kop surat tidak ditemukan pada: ' . $path . '. Pastikan public/assets/images/KOPSURAT.jpg tersedia.'
            );
        }

        return $path;
    }

    /**
     * Ambil dimensi asli gambar kop surat (px) dan rasio aspeknya.
     *
     * @return array{width: int, height: int, ratio: float}
     */
    public function getDimensions(): array
    {
        $path = $this->getAbsolutePath();
        $info = @getimagesize($path);

        if ($info === false || empty($info[0]) || empty($info[1])) {
            throw new RuntimeException(
                'Gagal membaca dimensi gambar kop surat pada: ' . $path . '. Pastikan file JPEG valid dan tidak rusak.'
            );
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        return [
            'width' => $width,
            'height' => $height,
            'ratio' => $width / $height,
        ];
    }

    /**
     * Kembalikan data URI base64 JPEG untuk DomPDF dan preview HTML.
     */
    public function toBase64DataUri(): string
    {
        if (self::$cachedDataUri !== null) {
            return self::$cachedDataUri;
        }

        $path = $this->getAbsolutePath();
        $contents = @file_get_contents($path);

        if ($contents === false || $contents === '') {
            throw new RuntimeException(
                'Gagal membaca isi file kop surat pada: ' . $path . '.'
            );
        }

        self::$cachedDataUri = 'data:image/jpeg;base64,' . base64_encode($contents);

        return self::$cachedDataUri;
    }

    /**
     * Sisipkan KOPSURAT.jpg sebagai gambar penuh proporsional ke dalam PhpWord Section.
     */
    public function addTo(Section $section, ?float $widthPt = null, int $spaceAfterTwips = 180): void
    {
        $path = $this->getAbsolutePath();
        $dimensions = $this->getDimensions();

        if ($widthPt === null) {
            $style = $section->getStyle();
            $pageWidthTwips = (float) ($style->getPageSizeW() ?: 11906);
            $marginLeftTwips = (float) ($style->getMarginLeft() ?: 1134);
            $marginRightTwips = (float) ($style->getMarginRight() ?: 1134);
            $contentWidthTwips = max(4000, $pageWidthTwips - $marginLeftTwips - $marginRightTwips);
            // 1 pt = 20 twips
            $widthPt = round($contentWidthTwips / 20, 1);
        }

        $heightPt = round($widthPt / $dimensions['ratio'], 1);

        $textRun = $section->addTextRun([
            'alignment' => Jc::CENTER,
            'spaceBefore' => 0,
            'spaceAfter' => $spaceAfterTwips,
            'lineHeight' => 1.0,
        ]);

        $textRun->addImage($path, [
            'width' => $widthPt,
            'height' => $heightPt,
        ]);
    }
}
