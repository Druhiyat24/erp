<?php
// Penulis file Excel .xlsx sederhana tanpa library, untuk export laporan.
// Kenapa bukan .xls (tabel HTML yang diberi nama .xls): di file seperti itu angka tersimpan sebagai teks dan
// Excel membacanya menurut region PC. Di region Indonesia (desimal koma) 10.4 dibaca sebagai ribuan, dan .xls
// berhenti di 65.536 baris. Di .xlsx angka disimpan sebagai angka asli, Excel menampilkannya sesuai region
// masing-masing PC (10,4 atau 10.4) tanpa perlu ubah region. Teks tetap teks, nol di depan tidak hilang.
// Baris ditulis satu per satu ke file sementara lalu di-zip (ZipArchive), jadi memori tetap kecil.
//
// Pemakaian:
//   ob_start();                                  // paling atas, supaya output nyasar tidak merusak file
//   include __DIR__ . "/xlsx_sederhana.php";
//   $xl = new XlsxSederhana('Nama Sheet',
//       array(array('NO', 'n', 6), array('KODE', 's', 15), array('QTY', 'n', 12)),  // judul, jenis (n angka / s teks), lebar
//       array('LAPORAN ...', 'Periode : ...'));                                     // baris judul di atas tabel (boleh kosong)
//   while ($d = mysql_fetch_assoc($rs)) { $xl->baris(array($no++, $d['kode'], $d['qty'])); }
//   $xl->kirim('nama_file.xlsx');                // kirim ke browser lalu exit
// Kolom jenis 'n' yang isinya bukan angka tetap ditulis sebagai teks. Angka dibulatkan ke $desimal (default 4)
// supaya sisa hitungan float seperti 10.399999999999999 menjadi 10.4.
if (!class_exists('XlsxSederhana'))
{
class XlsxSederhana
{
	var $kolom;
	var $nama_sheet;
	var $desimal;
	var $huruf = array();
	var $f_sheet = '';
	var $f_zip = '';
	var $fh = null;
	var $r = 0;
	var $baris_header = 0;

	function __construct($nama_sheet, $kolom, $judul = array(), $desimal = 4)
	{
		if (!class_exists('ZipArchive')) { XlsxSederhana::gagal('Ekstensi PHP zip belum aktif di server.'); }
		// nama sheet Excel: maks 31 karakter, tanpa \ / ? * [ ] : dan tanpa kutip
		$nama = trim(preg_replace('/[\\\\\/\?\*\[\]:\']/', ' ', $nama_sheet));
		$this->nama_sheet = substr($nama == '' ? 'Sheet1' : $nama, 0, 31);
		$this->kolom = array_values($kolom);
		$this->desimal = $desimal;
		foreach ($this->kolom as $i => $k) { $this->huruf[$i] = XlsxSederhana::huruf_kolom($i); }

		$this->f_sheet = tempnam(sys_get_temp_dir(), 'xls');
		$this->f_zip = tempnam(sys_get_temp_dir(), 'xls');
		$this->fh = $this->f_sheet ? fopen($this->f_sheet, 'wb') : false;
		if (!$this->fh) { XlsxSederhana::gagal('Tidak bisa membuat file sementara.'); }
		register_shutdown_function(array($this, 'bersihkan'));

		$this->baris_header = count($judul) > 0 ? count($judul) + 2 : 1;
		$cols = '<cols>';
		foreach ($this->kolom as $i => $k)
		{	$cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (isset($k[2]) ? $k[2] : 12) . '" customWidth="1"/>'; }
		$cols .= '</cols>';
		$this->tulis('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $this->baris_header . '" topLeftCell="A' . ($this->baris_header + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
			. $cols . '<sheetData>' . "\n");

		foreach ($judul as $j) { $this->r++; $this->tulis_baris(array(array($j, 's', 1))); }
		$this->r = $this->baris_header;
		$sel = array();
		foreach ($this->kolom as $k) { $sel[] = array($k[0], 's', 2); }
		$this->tulis_baris($sel);
	}

	// Satu baris data, nilai berurutan sesuai kolom
	function baris($nilai)
	{
		$this->r++;
		$nilai = array_values($nilai);
		$sel = array();
		foreach ($this->kolom as $i => $k) { $sel[] = array(isset($nilai[$i]) ? $nilai[$i] : null, $k[1], 0); }
		$this->tulis_baris($sel);
	}

	// Tutup file, susun xlsx, kirim ke browser lalu exit
	function kirim($nama_file)
	{
		$kol_akhir = $this->huruf[count($this->kolom) - 1];
		$baris_akhir = max($this->r, $this->baris_header);
		$this->tulis('</sheetData><autoFilter ref="A' . $this->baris_header . ':' . $kol_akhir . $baris_akhir . '"/>'
			. '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/></worksheet>');
		fclose($this->fh);
		$this->fh = null;

		$zip = new ZipArchive();
		if ($zip->open($this->f_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { XlsxSederhana::gagal('Tidak bisa membuat file xlsx.'); }
		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
		$ns = 'http://schemas.openxmlformats.org/';
		$zip->addFromString('[Content_Types].xml', $xml . '<Types xmlns="' . $ns . 'package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>');
		$zip->addFromString('_rels/.rels', $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships">'
			. '<Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>');
		$sheet = XlsxSederhana::teks($this->nama_sheet);
		$zip->addFromString('xl/workbook.xml', $xml . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships">'
			. '<sheets><sheet name="' . $sheet . '" sheetId="1" r:id="rId1"/></sheets>'
			. '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . $sheet . '\'!$A$' . $this->baris_header
			. ':$' . $kol_akhir . '$' . $baris_akhir . '</definedName></definedNames>'
			. '</workbook>');
		$zip->addFromString('xl/_rels/workbook.xml.rels', $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships">'
			. '<Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>');
		// style 0 biasa, 1 judul tebal, 2 header tebal + abu-abu + garis
		$zip->addFromString('xl/styles.xml', $xml . '<styleSheet xmlns="' . $ns . 'spreadsheetml/2006/main">'
			. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><name val="Calibri"/><family val="2"/></font></fonts>'
			. '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
			. '<fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill></fills>'
			. '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
			. '<border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right><top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
			. '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
			. '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs>'
			. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
		$zip->addFile($this->f_sheet, 'xl/worksheets/sheet1.xml');
		if (!$zip->close()) { XlsxSederhana::gagal('Gagal menyusun file xlsx.'); }
		@unlink($this->f_sheet);

		while (ob_get_level()) { ob_end_clean(); }
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="' . str_replace(array('"', "\r", "\n"), '', $nama_file) . '"');
		header('Content-Length: ' . filesize($this->f_zip));
		header('Cache-Control: max-age=0');
		header('Pragma: no-cache');
		header('Expires: 0');
		readfile($this->f_zip);
		exit; // file sementara dihapus oleh bersihkan()
	}

	// Hapus file sementara (dipanggil otomatis saat script selesai / berhenti di tengah jalan)
	function bersihkan()
	{
		if ($this->fh) { @fclose($this->fh); $this->fh = null; }
		if ($this->f_sheet != '' && file_exists($this->f_sheet)) { @unlink($this->f_sheet); }
		if ($this->f_zip != '' && file_exists($this->f_zip)) { @unlink($this->f_zip); }
	}

	// Pesan gagal sebagai halaman biasa (bukan file xlsx rusak)
	static function gagal($pesan)
	{
		while (ob_get_level()) { ob_end_clean(); }
		header('Content-Type: text/html; charset=utf-8');
		echo "<p>Export Excel gagal: " . htmlspecialchars($pesan) . "</p><p><a href='javascript:history.back()'>Kembali</a></p>";
		exit;
	}

	// 0 = A, 25 = Z, 26 = AA
	static function huruf_kolom($i)
	{
		$s = '';
		for ($n = $i + 1; $n > 0; $n = intval(($n - 1) / 26)) { $s = chr(65 + ($n - 1) % 26) . $s; }
		return $s;
	}

	// Teks untuk sel: wajib UTF-8 yang valid dan tanpa karakter kontrol, kalau tidak Excel menganggap file rusak
	static function teks($v)
	{
		$v = (string) $v;
		if (!mb_check_encoding($v, 'UTF-8')) { $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252'); }
		$v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);
		return htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
	}

	// Angka dengan titik desimal apa pun locale server-nya (sprintf %F tidak ikut locale)
	function angka($v)
	{
		$s = sprintf('%.' . $this->desimal . 'F', round((float) $v, $this->desimal));
		if (strpos($s, '.') !== false) { $s = rtrim(rtrim($s, '0'), '.'); }
		return ($s === '-0' || $s === '') ? '0' : $s;
	}

	function tulis($s)
	{
		if (fwrite($this->fh, $s) === false) { XlsxSederhana::gagal('Gagal menulis file sementara (disk penuh?).'); }
	}

	// $sel = array of array(nilai, jenis 'n'/'s', style)
	function tulis_baris($sel)
	{
		$xml = '<row r="' . $this->r . '">';
		foreach ($sel as $i => $c)
		{
			list($nilai, $jenis, $style) = $c;
			if ($nilai === null || $nilai === '') { continue; }
			$ref = $this->huruf[$i] . $this->r;
			$s = $style ? ' s="' . $style . '"' : '';
			if ($jenis == 'n' && preg_match('/^\s*-?(\d+\.?\d*|\.\d+)([eE][-+]?\d+)?\s*$/', (string) $nilai))
			{	$xml .= '<c r="' . $ref . '"' . $s . '><v>' . $this->angka($nilai) . '</v></c>'; }
			else
			{	$xml .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . XlsxSederhana::teks($nilai) . '</t></is></c>'; }
		}
		$this->tulis($xml . "</row>\n");
	}
}
}
