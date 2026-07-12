<?php
/**
 * Minimal spreadsheet reader — no external dependencies.
 *
 * Supports .xlsx (Office Open XML, a zip of XML) and .csv natively. The legacy
 * binary .xls format needs a heavy library, so it is not supported here — save
 * the file as .xlsx or .csv instead.
 *
 * Returns a list of rows, each row a 0-indexed array of cell strings
 * (column A = index 0, column B = index 1, …).
 */

declare(strict_types=1);

/**
 * @return array<int,array<int,string>>
 * @throws RuntimeException on unsupported/unreadable files
 */
function excel_read(string $path, string $ext): array
{
    $ext = strtolower($ext);
    return match ($ext) {
        'csv'         => excel_read_csv($path),
        'xlsx'        => excel_read_xlsx($path),
        'xls'         => throw new RuntimeException('The legacy .xls format is not supported. Please save the file as .xlsx or .csv.'),
        default       => throw new RuntimeException('Unsupported file type. Please upload an .xlsx or .csv file.'),
    };
}

/** @return array<int,array<int,string>> */
function excel_read_csv(string $path): array
{
    $rows = [];
    if (($h = fopen($path, 'r')) === false) {
        throw new RuntimeException('Could not open the uploaded file.');
    }
    // Strip a UTF-8 BOM if present.
    $bom = fread($h, 3);
    if ($bom !== "\xEF\xBB\xBF") { rewind($h); }
    while (($data = fgetcsv($h, 0, ',')) !== false) {
        $rows[] = array_map(static fn($c) => trim((string) $c), $data);
        if (count($rows) > 10000) { break; }
    }
    fclose($h);
    return $rows;
}

/** @return array<int,array<int,string>> */
function excel_read_xlsx(string $path): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('The PHP Zip extension is required to read .xlsx files.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('The .xlsx file could not be opened (is it a valid Excel file?).');
    }

    // Shared strings table.
    $shared = [];
    if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $xml = @simplexml_load_string($ss);
        if ($xml !== false) {
            foreach ($xml->si as $si) {
                $shared[] = xlsx_si_text($si);
            }
        }
    }

    // First worksheet (sheet1.xml, or the first xl/worksheets/*.xml).
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheetXml === false) {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with((string) $name, 'xl/worksheets/') && str_ends_with((string) $name, '.xml')) {
                $sheetXml = $zip->getFromName($name);
                break;
            }
        }
    }
    $zip->close();
    if ($sheetXml === false) {
        throw new RuntimeException('No worksheet found in the .xlsx file.');
    }

    $xml = @simplexml_load_string($sheetXml);
    if ($xml === false) {
        throw new RuntimeException('The worksheet XML could not be parsed.');
    }

    $rows = [];
    foreach ($xml->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $c) {
            $col = xlsx_col_index((string) $c['r']);
            $type = (string) $c['t'];
            if ($type === 's') {
                $idx = (int) $c->v;
                $val = $shared[$idx] ?? '';
            } elseif ($type === 'inlineStr') {
                $val = xlsx_si_text($c->is);
            } else {
                $val = (string) $c->v;
            }
            $cells[$col] = trim($val);
        }
        // Normalise to a dense 0..max array.
        $max = $cells ? max(array_keys($cells)) : -1;
        $dense = [];
        for ($i = 0; $i <= $max; $i++) { $dense[$i] = $cells[$i] ?? ''; }
        $rows[] = $dense;
        if (count($rows) > 10000) { break; }
    }
    return $rows;
}

/** Concatenate all <t> runs inside a shared-string / inline-string element. */
function xlsx_si_text(SimpleXMLElement $si): string
{
    if (isset($si->t)) {
        return (string) $si->t;
    }
    $text = '';
    foreach ($si->r as $r) {
        $text .= (string) $r->t;
    }
    return $text;
}

/** Convert a cell reference like "B7" to a 0-based column index (B => 1). */
function xlsx_col_index(string $ref): int
{
    if (!preg_match('/^([A-Za-z]+)/', $ref, $m)) {
        return 0;
    }
    $letters = strtoupper($m[1]);
    $n = 0;
    for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
        $n = $n * 26 + (ord($letters[$i]) - 64);
    }
    return $n - 1;
}
