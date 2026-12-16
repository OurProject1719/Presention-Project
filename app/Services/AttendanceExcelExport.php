<?php

namespace App\Services;

use App\Models\OfficeSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class AttendanceExcelExport
{
    public function generate(Collection $attendances, string $startDate, string $endDate, string $type = 'all'): string
    {
        $office = OfficeSetting::first();
        $officeName = $office?->office_name ?? 'Kantor Pusat';

        $periodLabel = $startDate === $endDate
            ? Carbon::parse($startDate)->translatedFormat('d F Y')
            : Carbon::parse($startDate)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($endDate)->translatedFormat('d M Y');

        $modeLabel = match ($type) {
            'wfo' => 'WFO (Kantor)',
            'dinas_luar' => 'Dinas Luar Kota',
            default => 'Semua Mode (WFO & Dinas Luar)',
        };

        $totalHadir = $attendances->count();
        $tepatWaktu = $attendances->where('status', 'tepat_waktu')->count();
        $terlambat = $attendances->where('status', 'terlambat')->count();
        $totalWfo = $attendances->where('attendance_type', 'wfo')->count();
        $totalDinasLuar = $attendances->where('attendance_type', 'dinas_luar')->count();

        $rowsXml = '';

        // Kop Laporan
        $rowsXml .= '<row r="1" ht="30" customHeight="1">'
            . $this->strCell('A1', 'LAPORAN REKAPITULASI ABSENSI KARYAWAN', 1)
            . '</row>';

        $rowsXml .= '<row r="2" ht="20" customHeight="1">'
            . $this->strCell('A2', "Unit Kerja: {$officeName}   |   Periode: {$periodLabel}   |   Filter: {$modeLabel}", 2)
            . '</row>';

        $rowsXml .= '<row r="3" ht="18" customHeight="1">'
            . $this->strCell('A3', 'Dicetak pada: ' . now()->translatedFormat('d F Y, H:i') . ' WIB', 2)
            . '</row>';

        // Ringkasan Statistik
        $rowsXml .= '<row r="5" ht="22" customHeight="1">'
            . $this->strCell('B5', 'Total Kehadiran', 3)
            . $this->strCell('C5', 'Tepat Waktu', 3)
            . $this->strCell('D5', 'Terlambat', 3)
            . $this->strCell('E5', 'Mode WFO', 3)
            . $this->strCell('F5', 'Dinas Luar Kota', 3)
            . '</row>';

        $rowsXml .= '<row r="6" ht="24" customHeight="1">'
            . $this->numCell('B6', $totalHadir, 4)
            . $this->numCell('C6', $tepatWaktu, 4)
            . $this->numCell('D6', $terlambat, 4)
            . $this->numCell('E6', $totalWfo, 4)
            . $this->numCell('F6', $totalDinasLuar, 4)
            . '</row>';

        // Header Tabel Utama
        $headers = [
            'A' => 'No',
            'B' => 'Tanggal',
            'C' => 'NIP',
            'D' => 'Nama Karyawan',
            'E' => 'Jabatan',
            'F' => 'Mode Kehadiran',
            'G' => 'Status',
            'H' => 'Jam Masuk',
            'I' => 'Jam Pulang',
            'J' => 'Durasi Kerja',
            'K' => 'Jarak (m)',
            'L' => 'Titik GPS Masuk',
            'M' => 'Catatan Dinas Luar',
        ];

        $rowsXml .= '<row r="8" ht="26" customHeight="1">';
        foreach ($headers as $col => $label) {
            $rowsXml .= $this->strCell("{$col}8", $label, 5);
        }
        $rowsXml .= '</row>';

        // Baris Data
        $rowNum = 9;
        foreach ($attendances as $index => $item) {
            $isEven = ($index % 2) === 1;
            $centerStyle = $isEven ? 9 : 8;
            $leftStyle = $isEven ? 7 : 6;
            $linkStyle = $isEven ? 15 : 14;

            $isDinasLuar = $item->attendance_type === 'dinas_luar';
            $modeText = $isDinasLuar ? 'Dinas Luar' : 'WFO';
            $modeStyle = $isDinasLuar ? 11 : 10;

            $isLate = $item->status === 'terlambat';
            $statusText = $isLate ? 'Terlambat' : 'Tepat Waktu';
            $statusStyle = $isLate ? 13 : 12;

            $durationText = '-';
            if ($item->clock_in_at && $item->clock_out_at) {
                $totalMinutes = (int) $item->clock_in_at->diffInMinutes($item->clock_out_at);
                $durationText = intdiv($totalMinutes, 60) . ' jam ' . ($totalMinutes % 60) . ' mnt';
            }

            $mapCell = $this->strCell("L{$rowNum}", '-', $centerStyle);
            if ($item->clock_in_lat && $item->clock_in_lng) {
                $url = "https://www.google.com/maps?q={$item->clock_in_lat},{$item->clock_in_lng}";
                $mapCell = $this->formulaCell("L{$rowNum}", "HYPERLINK(\"{$url}\",\"Buka Maps\")", 'Buka Maps', $linkStyle);
            }

            $cleanNotes = $item->notes
                ? trim(preg_replace('/\s+/', ' ', $item->notes))
                : '-';

            $rowsXml .= "<row r=\"{$rowNum}\" ht=\"22\" customHeight=\"1\">"
                . $this->numCell("A{$rowNum}", $index + 1, $centerStyle)
                . $this->strCell("B{$rowNum}", $item->date->format('d/m/Y'), $centerStyle)
                . $this->strCell("C{$rowNum}", $item->user->nip ?? '-', $centerStyle)
                . $this->strCell("D{$rowNum}", $item->user->name ?? '-', $leftStyle)
                . $this->strCell("E{$rowNum}", $item->user->position ?? '-', $leftStyle)
                . $this->strCell("F{$rowNum}", $modeText, $modeStyle)
                . $this->strCell("G{$rowNum}", $statusText, $statusStyle)
                . $this->strCell("H{$rowNum}", $item->clock_in_at?->format('H:i:s') ?? '-', $centerStyle)
                . $this->strCell("I{$rowNum}", $item->clock_out_at?->format('H:i:s') ?? 'Belum pulang', $centerStyle)
                . $this->strCell("J{$rowNum}", $durationText, $centerStyle)
                . $this->numCell("K{$rowNum}", (int) ($item->clock_in_distance ?? 0), $centerStyle)
                . $mapCell
                . $this->strCell("M{$rowNum}", $cleanNotes, $leftStyle)
                . '</row>';

            $rowNum++;
        }

        if ($attendances->isEmpty()) {
            $rowsXml .= '<row r="9" ht="24" customHeight="1">'
                . $this->strCell('A9', 'Tidak ada data absensi pada rentang tanggal yang dipilih.', 8)
                . '</row>';
        }

        $mergeXml = $attendances->isEmpty()
            ? '<mergeCells count="4"><mergeCell ref="A1:M1"/><mergeCell ref="A2:M2"/><mergeCell ref="A3:M3"/><mergeCell ref="A9:M9"/></mergeCells>'
            : '<mergeCells count="3"><mergeCell ref="A1:M1"/><mergeCell ref="A2:M2"/><mergeCell ref="A3:M3"/></mergeCells>';

        $sheetXml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <cols>
        <col min="1" max="1" width="6" customWidth="1"/>
        <col min="2" max="2" width="17" customWidth="1"/>
        <col min="3" max="3" width="15" customWidth="1"/>
        <col min="4" max="4" width="25" customWidth="1"/>
        <col min="5" max="5" width="20" customWidth="1"/>
        <col min="6" max="6" width="17" customWidth="1"/>
        <col min="7" max="7" width="16" customWidth="1"/>
        <col min="8" max="8" width="14" customWidth="1"/>
        <col min="9" max="9" width="16" customWidth="1"/>
        <col min="10" max="10" width="18" customWidth="1"/>
        <col min="11" max="11" width="13" customWidth="1"/>
        <col min="12" max="12" width="16" customWidth="1"/>
        <col min="13" max="13" width="35" customWidth="1"/>
    </cols>
    <sheetData>{$rowsXml}</sheetData>
    {$mergeXml}
</worksheet>
XML;

        $tempFile = tempnam(sys_get_temp_dir(), 'absensi_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip file Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tempFile;
    }

    private function strCell(string $ref, string $value, int $styleIndex): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        $escaped = htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$styleIndex}\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
    }

    private function numCell(string $ref, int|float $value, int $styleIndex): string
    {
        return "<c r=\"{$ref}\" t=\"n\" s=\"{$styleIndex}\"><v>{$value}</v></c>";
    }

    private function formulaCell(string $ref, string $formula, string $displayText, int $styleIndex): string
    {
        $escapedFormula = htmlspecialchars($formula, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $escapedDisplay = htmlspecialchars($displayText, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return "<c r=\"{$ref}\" t=\"str\" s=\"{$styleIndex}\"><f>{$escapedFormula}</f><v>{$escapedDisplay}</v></c>";
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    private function relsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="Rekap Absensi" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML;
    }

    private function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="9">
        <font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>
        <font><b/><sz val="15"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
        <font><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FF1D4ED8"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FF047857"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FFB45309"/><name val="Calibri"/></font>
    </fonts>
    <fills count="8">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFFEF2F2"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFFFFBEB"/></patternFill></fill>
    </fills>
    <borders count="2">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FFCBD5E1"/></left>
            <right style="thin"><color rgb="FFCBD5E1"/></right>
            <top style="thin"><color rgb="FFCBD5E1"/></top>
            <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
            <diagonal/>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="16">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="5" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="8" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="6" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="5" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    </cellXfs>
    <cellStyles count="1">
        <cellStyle name="Normal" xfId="0" builtinId="0"/>
    </cellStyles>
</styleSheet>
XML;
    }
}