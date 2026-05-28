<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generator Excel native (SpreadsheetML 2003 XML) — tanpa dependency tambahan.
 *
 * Output: file .xls yg dibuka langsung oleh Microsoft Excel, LibreOffice Calc,
 * Google Sheets. Format ini stabil, multi-sheet capable, support styling dasar
 * (header bold, number/date formatting, freeze panes, kolom auto-width).
 *
 * Streaming via StreamedResponse supaya dataset besar (ribuan baris) tidak
 * meledak memory — payload XML ditulis chunk demi chunk ke output buffer.
 *
 * Pemakaian:
 *   $writer = new SpreadsheetWriter('Riwayat Kehadiran');
 *   $writer->addSheet('Kehadiran', [
 *       'columns' => [
 *           ['header' => 'Tanggal', 'type' => 'date',   'width' => 18],
 *           ['header' => 'Nama',    'type' => 'string', 'width' => 30],
 *           ['header' => 'Total',   'type' => 'number', 'width' => 12],
 *       ],
 *       'rows' => $iterable, // each row: array sejajar columns
 *   ]);
 *   return $writer->download('kehadiran-2026-05.xls');
 */
class SpreadsheetWriter
{
    /** @var array<int, array{name: string, columns: array<int, array>, rows: iterable, freeze_header: bool}> */
    private array $sheets = [];

    public function __construct(private string $title = 'Export')
    {
    }

    /**
     * Tambah sheet ke workbook.
     *
     * Column spec keys:
     *   header (string, required) — label di baris 1
     *   type   (string|date|number|datetime|currency|percent) — default string
     *   width  (int)  — lebar kolom dalam point
     *   align  (left|center|right) — default mengikuti tipe
     *
     * Rows: array atau Generator yg yield array sejajar dgn columns.
     */
    public function addSheet(string $name, array $config): self
    {
        $this->sheets[] = [
            'name'          => $this->sanitizeSheetName($name),
            'columns'       => $config['columns'] ?? [],
            'rows'          => $config['rows'] ?? [],
            'freeze_header' => $config['freeze_header'] ?? true,
            'title_row'     => $config['title_row'] ?? null,
            'meta_rows'     => $config['meta_rows'] ?? [],
        ];
        return $this;
    }

    public function download(string $filename): StreamedResponse
    {
        $filename = $this->sanitizeFilename($filename);

        return new StreamedResponse(function () {
            $this->stream();
        }, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma'              => 'public',
            'Expires'             => '0',
            'X-Accel-Buffering'   => 'no',
        ]);
    }

    private function stream(): void
    {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' .
             ' xmlns:o="urn:schemas-microsoft-com:office:office"' .
             ' xmlns:x="urn:schemas-microsoft-com:office:excel"' .
             ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' .
             ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";

        echo '<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">' .
             '<Title>' . $this->xml($this->title) . '</Title>' .
             '<Created>' . now()->toIso8601String() . '</Created>' .
             '</DocumentProperties>' . "\n";

        echo $this->stylesXml();

        foreach ($this->sheets as $sheet) {
            $this->streamSheet($sheet);
            if (ob_get_level() > 0) {
                @ob_flush();
            }
            @flush();
        }

        echo '</Workbook>';
    }

    private function streamSheet(array $sheet): void
    {
        echo '<Worksheet ss:Name="' . $this->xml($sheet['name']) . '">' . "\n";

        if ($sheet['freeze_header']) {
            $offset = 1 + (! empty($sheet['title_row']) ? 1 : 0) + count($sheet['meta_rows']);
            echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">' .
                 '<FreezePanes/><FrozenNoSplit/>' .
                 '<SplitHorizontal>' . $offset . '</SplitHorizontal>' .
                 '<TopRowBottomPane>' . $offset . '</TopRowBottomPane>' .
                 '<ActivePane>2</ActivePane>' .
                 '</WorksheetOptions>' . "\n";
        }

        $colCount = count($sheet['columns']);
        echo '<Table ss:ExpandedColumnCount="' . $colCount . '">' . "\n";

        foreach ($sheet['columns'] as $i => $col) {
            $w = (int) ($col['width'] ?? 0);
            if ($w > 0) {
                echo '<Column ss:Index="' . ($i + 1) . '" ss:Width="' . $w . '" ss:AutoFitWidth="0"/>' . "\n";
            }
        }

        /* Title row (judul tabel — merged via banyak cell jadi header optical) */
        if (! empty($sheet['title_row'])) {
            echo '<Row ss:StyleID="sTitle" ss:Height="22">' .
                 '<Cell ss:MergeAcross="' . max(0, $colCount - 1) . '" ss:StyleID="sTitle">' .
                 '<Data ss:Type="String">' . $this->xml($sheet['title_row']) . '</Data></Cell>' .
                 '</Row>' . "\n";
        }
        /* Meta rows (Periode, Project, dll) — key:value, 2 kolom pertama */
        foreach ($sheet['meta_rows'] as $label => $value) {
            echo '<Row>' .
                 '<Cell ss:StyleID="sMetaLabel"><Data ss:Type="String">' . $this->xml($label) . '</Data></Cell>' .
                 '<Cell ss:MergeAcross="' . max(0, $colCount - 2) . '" ss:StyleID="sMetaValue"><Data ss:Type="String">' . $this->xml($value) . '</Data></Cell>' .
                 '</Row>' . "\n";
        }

        /* Header row */
        echo '<Row ss:StyleID="sHeader" ss:Height="20">';
        foreach ($sheet['columns'] as $col) {
            echo '<Cell ss:StyleID="sHeader"><Data ss:Type="String">' . $this->xml($col['header'] ?? '') . '</Data></Cell>';
        }
        echo '</Row>' . "\n";

        /* Data rows */
        foreach ($sheet['rows'] as $row) {
            echo '<Row>';
            foreach ($sheet['columns'] as $idx => $col) {
                $val   = $row[$idx] ?? null;
                $type  = $col['type'] ?? 'string';
                $style = $this->styleFor($type);

                if ($val === null || $val === '') {
                    echo '<Cell' . ($style ? ' ss:StyleID="' . $style . '"' : '') . '/>';
                    continue;
                }

                [$ssType, $rendered] = $this->renderValue($val, $type);

                echo '<Cell' . ($style ? ' ss:StyleID="' . $style . '"' : '') . '>' .
                     '<Data ss:Type="' . $ssType . '">' . $rendered . '</Data>' .
                     '</Cell>';
            }
            echo '</Row>' . "\n";
        }

        echo '</Table>' . "\n";
        echo '</Worksheet>' . "\n";
    }

    private function renderValue(mixed $val, string $type): array
    {
        switch ($type) {
            case 'number':
            case 'currency':
            case 'percent':
                $n = is_numeric($val) ? (float) $val : 0.0;
                /* SpreadsheetML Number tipe = Number; format styling utk display */
                return ['Number', rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') ?: '0'];

            case 'integer':
                return ['Number', (string) (int) $val];

            case 'date':
                $d = $val instanceof Carbon ? $val : Carbon::parse((string) $val);
                return ['DateTime', $d->format('Y-m-d\TH:i:s.000')];

            case 'datetime':
                $d = $val instanceof Carbon ? $val : Carbon::parse((string) $val);
                return ['DateTime', $d->format('Y-m-d\TH:i:s.000')];

            default:
                return ['String', $this->xml((string) $val)];
        }
    }

    private function styleFor(string $type): string
    {
        return match ($type) {
            'date'     => 'sDate',
            'datetime' => 'sDateTime',
            'number'   => 'sNumber',
            'integer'  => 'sInteger',
            'currency' => 'sCurrency',
            'percent'  => 'sPercent',
            default    => '',
        };
    }

    private function stylesXml(): string
    {
        return <<<'XML'
<Styles>
 <Style ss:ID="Default" ss:Name="Normal">
  <Alignment ss:Vertical="Center"/>
  <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11"/>
 </Style>
 <Style ss:ID="sTitle">
  <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  <Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#1f2937"/>
 </Style>
 <Style ss:ID="sMetaLabel">
  <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#475569"/>
 </Style>
 <Style ss:ID="sMetaValue">
  <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#334155"/>
 </Style>
 <Style ss:ID="sHeader">
  <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
  <Borders>
   <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94a3b8"/>
   <Border ss:Position="Top"    ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94a3b8"/>
   <Border ss:Position="Left"   ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#cbd5e1"/>
   <Border ss:Position="Right"  ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#cbd5e1"/>
  </Borders>
  <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
  <Interior ss:Color="#1f2966" ss:Pattern="Solid"/>
 </Style>
 <Style ss:ID="sDate">
  <NumberFormat ss:Format="yyyy-mm-dd"/>
  <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
 </Style>
 <Style ss:ID="sDateTime">
  <NumberFormat ss:Format="yyyy-mm-dd hh:mm"/>
  <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
 </Style>
 <Style ss:ID="sNumber">
  <NumberFormat ss:Format="#,##0.00"/>
  <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
 </Style>
 <Style ss:ID="sInteger">
  <NumberFormat ss:Format="#,##0"/>
  <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
 </Style>
 <Style ss:ID="sCurrency">
  <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
  <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
 </Style>
 <Style ss:ID="sPercent">
  <NumberFormat ss:Format="0.00&quot;%&quot;"/>
  <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
 </Style>
</Styles>
XML;
    }

    private function xml(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function sanitizeSheetName(string $name): string
    {
        $name = preg_replace('/[\\\\\\/\\*\\?\\[\\]:]/', ' ', $name) ?? 'Sheet';
        return mb_substr(trim($name), 0, 31) ?: 'Sheet';
    }

    private function sanitizeFilename(string $filename): string
    {
        $filename = preg_replace('/[\\x00-\\x1F\\\\\\/:*?"<>|]/', '_', $filename) ?? 'export.xls';
        return $filename ?: 'export.xls';
    }
}
