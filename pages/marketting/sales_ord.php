<?php 
if (empty($_SESSION['username'])) { header("location:../../index.php"); }

$user=$_SESSION['username'];
$sesi=$_SESSION['sesi'];
# CEK HAK AKSES KEMBALI
$akses = flookup("sales_order","userpassword","username='$user'");
if ($akses=="0") 
{ echo "<script>alert('Akses tidak dijinkan'); window.location.href='index.php?mod=1';</script>"; }
# END CEK HAK AKSES KEMBALI
$nm_company = flookup("company","mastercompany","company!=''");

$access_close_order = flookup("edit_close_order","userpassword","username='$user'");


$cprodgr="Product Group"; 
$cprodit="Product Item";
$cstyle="Style #";

$mod=$_GET['mod'];

if (isset($_GET['id'])) {$id_so = $_GET['id']; } else {$id_so = "";}
if (isset($_GET['pro'])) {$pro = $_GET['pro']; } else {$pro = "";}
$user_so=flookup("username","so","id='$id_so'");
$titlenya="Act-Costing";
$mode="";
$mod=$_GET['mod'];
$id_item=$id_so;
$st_num="style='text-align: right;'";
# COPAS EDIT
if ($id_item=="")
{	$id_cost = "";
	$txtprodgroup="";
	$txtproditem="";
	$txtstyleno="";
	$txtwsno="";
	$txtsupplier="";
	$txtdeldate="";
	$buyerno = "";
	$so_no = "";
	$so_date = date('d M Y');;
	$qty = "";
	$season = "";
	$terms = "";
	$jdays = "";
	$unit = "";
	$curr = "";
	$fob = "";
	$tax = "";
	$jns_so = "";
}
else
{	$query = mysql_query("SELECT * FROM so where id='$id_so' ");
	$data = mysql_fetch_array($query);
	$id_cost = $data['id_cost'];
	// Cek apakah SO ini sudah punya Surat Jalan (FG/OUT), approved atau belum,
	// buat kasih peringatan ke user sebelum dia edit currency/harga.
	$has_fgout_warn = mysql_result(mysql_query("
		SELECT COUNT(*) FROM bppb b
		INNER JOIN so_det c ON c.id = b.id_so_det
		WHERE c.id_so = '$id_so' AND b.bppbno_int LIKE 'FG/OUT%'
	"), 0);
	$sql="select d.supplier,f.product_group,f.product_item,styleno
		,g.kpno,g.deldate 
		from act_costing g 
		inner join mastersupplier d on g.id_buyer=d.id_supplier 
		inner join masterproduct f on g.id_product=f.id 
		where g.id='$id_cost'";
	$rs=mysql_fetch_array(mysql_query($sql));
	$txtprodgroup=$rs['product_group'];
	$txtproditem=$rs['product_item'];
	$txtstyleno=$rs['styleno'];
	$txtwsno=$rs['kpno'];
	$txtsupplier=$rs['supplier'];
	$txtdeldate=fd_view($rs['deldate']);
	if ($pro=="")
	{	$buyerno = $data['buyerno'];
		$so_no = $data['so_no'];
		$so_date = fd_view($data['so_date']);
		$qty = $data['qty'];
	}
	else
	{	$buyerno = "";
		$so_no = "";
		$so_date = date('d M Y');;
		$qty = "";
	}
	$season = $data['id_season'];
	$terms = $data['id_terms'];
	$jdays = $data['jml_pterms'];
	$unit = $data['unit'];
	$curr = $data['curr'];
	$fob = $data['fob'];
	$tax = $data['tax'];
	$jns_so = $data['jns_so'];

$sql_cost ="SELECT 
		idcostings,
		round(sum(tot_cost) + total_ga_cost,2) cost_act
		FROM
(
		SELECT 
		a.id id_cost,
		nama_group,
		price,
		cons,
		allowance,
		jenis_rate,
		curr,
		sum(round((price * cons) + (price * cons * allowance / 100),2)) tot_cost
		FROM act_costing a 
		INNER JOIN act_costing_mat s ON a.id=s.id_act_cost 
		INNER JOIN mastergroup d INNER JOIN mastersubgroup f ON d.id=f.id_group 
		INNER JOIN mastertype2 g ON f.id=g.id_sub_group
		INNER JOIN mastercontents h ON g.id=h.id_type AND s.id_item=h.id
		INNER JOIN mastersupplier i ON a.id_buyer=i.Id_Supplier
		WHERE a.id = '$id_cost'
		AND nama_group LIKE '%FABRIC%' and price > 0 
UNION
		SELECT 
		a.id id_cost,
		nama_group,
		price,
		cons,
		allowance,
		jenis_rate,
		curr,
		sum(round((price * cons) + (price * cons * allowance / 100),2)) tot_cost
		FROM act_costing a 
		INNER JOIN act_costing_mat s ON a.id=s.id_act_cost 
		INNER JOIN mastergroup d 
		INNER JOIN mastersubgroup f ON d.id=f.id_group 
		INNER JOIN mastertype2 g ON f.id=g.id_sub_group
		INNER JOIN mastercontents h ON g.id=h.id_type AND s.id_item=h.id
		INNER JOIN mastersupplier i ON a.id_buyer=i.Id_Supplier
		WHERE a.id = '$id_cost'
		AND nama_group LIKE '%ACCESORIES%' and price > 0 
UNION	
		SELECT 
		a.id id_cost,
		cfdesc,
		price,
		cons,
		allowance,
		jenis_rate,
		curr,
		sum(round((price * cons) + (price * cons * allowance / 100),2)) tot_cost
		FROM act_costing a 
		INNER JOIN act_costing_mfg s ON a.id=s.id_act_cost 
		INNER JOIN mastercf i ON s.id_item = i.id
		WHERE a.id = '$id_cost'
UNION	
		SELECT
		a.id id_cost,
		othersdesc,
		price,
		cons,
		allowance,
		jenis_rate,
		curr,
		round(sum(price),2) tot_cost
		FROM act_costing a 
		INNER JOIN act_costing_oth s ON a.id=s.id_act_cost 
		INNER JOIN masterothers i ON s.id_item = i.id
		INNER JOIN mastersupplier h ON a.id_buyer=h.Id_Supplier
		WHERE a.id = '$id_cost'		
) a
left join 
(
SELECT
				idCostings,
       round((total_cd + total_mf + total_ot) * ga_cost / 100,2) AS total_ga_cost
FROM (
    SELECT 
				idCostings,
        x.ga_cost,
        SUM(CASE WHEN category = '1' THEN valcs ELSE 0 END) AS total_cd,
        SUM(CASE WHEN category = '1' THEN valcs_idr ELSE 0 END) AS total_cd_idr,
        SUM(CASE WHEN category = '2' THEN valcs ELSE 0 END) AS total_mf,
        SUM(CASE WHEN category = '2' THEN valcs_idr ELSE 0 END) AS total_mf_idr,
        SUM(CASE WHEN category = '3' THEN valcs ELSE 0 END) AS total_ot,
        SUM(CASE WHEN category = '3' THEN valcs_idr ELSE 0 END) AS total_ot_idr
    FROM (
        SELECT 
            a.ga_cost,
            d.nama_group AS cod,
            CONCAT(d.nama_group, ' ', f.nama_sub_group, ' ', g.nama_type, ' ', h.nama_contents) AS it,
            s.price AS price,
            s.cons AS cons,
            s.unit AS unit,
            s.allowance AS allowance,
            s.material_source AS material_source,
            s.id AS id,
            s.jenis_rate AS jenis_rate,
            'Costing Detail' AS categorydescription,
            a.id AS idCostings,
            '1' AS category,
            COALESCE(m.rate_beli, 1) AS rate_beli,
            COALESCE(m.rate_jual, 1) AS rate_jual,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END AS px_usd,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END AS px_idr,
            (CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END * s.cons) + ((CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END * s.cons) * (s.allowance / 100)) AS valcs,
            (CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END * s.cons) + ((CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END * s.cons) * (s.allowance / 100)) AS valcs_idr
        FROM act_costing a
        INNER JOIN act_costing_mat s ON a.id = s.id_act_cost
        INNER JOIN mastergroup d 
        INNER JOIN mastersubgroup f ON d.id = f.id_group
        INNER JOIN mastertype2 g ON f.id = g.id_sub_group
        INNER JOIN mastercontents h ON g.id = h.id_type AND s.id_item = h.id
        LEFT JOIN masterrate m ON m.curr = 'USD' 
                               AND m.v_codecurr IN ('COSTING3', 'COSTING6', 'COSTING8', 'COSTING12') 
                               AND m.tanggal = a.deldate
        WHERE a.id = '$id_cost'
        UNION
        SELECT 
            a.ga_cost,
            d.cfcode AS cod,
            d.cfdesc AS it,
            s.price AS price,
            s.cons AS cons,
            s.unit AS unit,
            s.allowance AS allowance,
            s.material_source AS material_source,
            s.id AS id,
            s.jenis_rate AS jenis_rate,
            'Manufacturing-Complexity' AS categorydescription,
            a.id AS idCostings,
            '2' AS category,
            COALESCE(m.rate_beli, 1) AS rate_beli,
            COALESCE(m.rate_jual, 1) AS rate_jual,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END AS px_usd,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END AS px_idr,
            (CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END * s.cons) + ((CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END * s.cons) * (s.allowance / 100)) AS valcs,
            (CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END * s.cons) + ((CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END * s.cons) * (s.allowance / 100)) AS valcs_idr
        FROM act_costing a
        INNER JOIN act_costing_mfg s ON a.id = s.id_act_cost
        INNER JOIN mastercf d ON s.id_item = d.id
        LEFT JOIN masterrate m ON m.curr = 'USD' 
                               AND m.v_codecurr IN ('COSTING3', 'COSTING6', 'COSTING8', 'COSTING12') 
                               AND m.tanggal = a.deldate
        WHERE a.id = '$id_cost'
        UNION
        SELECT 
            a.ga_cost,
            d.otherscode AS cod,
            d.othersdesc AS it,
            s.price AS price,
            s.cons AS cons,
            s.unit AS unit,
            s.allowance AS allowance,
            s.material_source AS material_source,
            s.id AS id,
            s.jenis_rate AS jenis_rate,
            'Other Costing' AS categorydescription,
            a.id AS idCostings,
            '3' AS category,
            COALESCE(m.rate_beli, 1) AS rate_beli,
            COALESCE(m.rate_jual, 1) AS rate_jual,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END AS px_usd,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END AS px_idr,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price
                ELSE s.price / COALESCE(m.rate_beli, 1)
            END  AS valcs,
            CASE 
                WHEN s.jenis_rate = 'J' THEN s.price * COALESCE(m.rate_jual, 1)
                ELSE s.price
            END AS valcs_idr
        FROM act_costing a
        INNER JOIN act_costing_oth s ON a.id = s.id_act_cost
        INNER JOIN masterothers d ON s.id_item = d.id
        LEFT JOIN masterrate m ON m.curr = 'USD' 
                               AND m.v_codecurr IN ('COSTING3', 'COSTING6', 'COSTING8', 'COSTING12') 
                               AND m.tanggal = a.deldate
        WHERE a.id = '$id_cost'
    ) X
) Y
ORDER BY Y.total_cd DESC
) b on a.id_cost = b.idCostings";

	$rs_cost=mysql_fetch_array(mysql_query($sql_cost));
	$txtcost_act=$rs_cost['cost_act'];

$blc = 	$fob - $txtcost_act;

if ($fob > $txtcost_act){
	$stat_blc = 'readonly';
}
else
{
	$stat_blc = 'required';
}

}


$tglsoawal = date('Y-m-d');
$tglsoakhir = date('Y-m-d');
$statusClose = "";
$pilih_status = "";

if (isset($_POST['submitfilter']))
{
  $tglsoawal = $_POST['tglsoawal'];
  $tglsoakhir = $_POST['tglsoakhir'];
  $pilih_status = $_POST['status_close'];
  if ($pilih_status != "")
  {
    $statusClose = "AND close_order = '".$pilih_status."'";
  }
}
# END COPAS EDIT
# COPAS VALIDASI BUANG ELSE di IF pertama
$has_fgout_warn_js = ($id_so!="" && $pro!="Copy" && $has_fgout_warn > 0) ? 'true' : 'false';
echo "<script type='text/javascript'>
	var hasFgOutWarn = $has_fgout_warn_js;
	var fgOutConfirmed = false;
	function validasi()
	{	var id_cost = document.form.txtid_cost.value;
		var buyerno = document.form.txtbuyerno.value;
		var so_no = document.form.txtso_no.value;
		var so_date = document.form.txtso_date.value;
		var qty = document.form.txtqty.value;
		var unit = document.form.txtunit.value;
		var fob = document.form.txtfob.value;

 		if (id_cost == '') { document.form.txtid_cost.focus(); swal({ title: 'Costing # Tidak Boleh Kosong', $img_alert }); valid = false;}
		else if (buyerno == '') { document.form.txtbuyerno.focus(); swal({ title: 'PO Buyer # Tidak Boleh Kosong', $img_alert }); valid = false;}
		else if (so_date == '') { document.form.txtso_date.focus(); swal({ title: 'SO Date Tidak Boleh Kosong', $img_alert }); valid = false;}
		else if (qty == '') { document.form.txtqty.focus(); swal({ title: 'Qty Tidak Boleh Kosong', $img_alert }); valid = false;}
		else if (unit == '') { document.form.txtunit.focus(); swal({ title: 'Unit Tidak Boleh Kosong', $img_alert }); valid = false;}
		else if (fob == '') { document.form.txtfob.focus(); swal({ title: 'FOB Tidak Boleh Kosong', $img_alert }); valid = false;}
		else valid = true;

		if (valid && hasFgOutWarn && !fgOutConfirmed) {
			swal({
				title: 'Perhatian',
				text: 'SO ini sudah memiliki Surat Jalan (FG/OUT). Yakin mau menyimpan perubahan?',
				type: 'warning',
				showCancelButton: true,
				confirmButtonText: 'Ya, Simpan',
				cancelButtonText: 'Batal'
			}, function (isConfirm) {
				if (isConfirm) {
					fgOutConfirmed = true;
					HTMLFormElement.prototype.submit.call(document.form);
				}
			});
			return false;
		}

		return valid;
		exit;
	}
</script>";
# END COPAS VALIDASI
# COPAS ADD
?>
<style>
/* ============================================
   SOFT SLATE SKIN - Sales Order Page
   Eye-friendly: muted tones, low glare, calm
   ============================================ */
:root {
    --sl-primary: #5b7a9d;
    --sl-primary-light: #7fa3c4;
    --sl-primary-lighter: #e8f0f7;
    --sl-primary-dark: #3d5a7a;
    --sl-accent: #6b9fbe;
    --sl-bg: #f4f6f8;
    --sl-card-bg: #ffffff;
    --sl-border: #dde4ea;
    --sl-text: #3a4550;
    --sl-text-muted: #7a8a96;
    --sl-shadow: rgba(91, 122, 157, 0.1);
    --sl-shadow-strong: rgba(91, 122, 157, 0.18);
    --sl-gradient: linear-gradient(160deg, #f4f6f8 0%, #eef2f5 50%, #f0f4f7 100%);
    --sl-btn-gradient: linear-gradient(135deg, #5b7a9d 0%, #4a6b8a 100%);
    --sl-radius: 10px;
}

/* Page background - soft neutral */
.content-wrapper, .content {
    background: var(--sl-gradient) !important;
    min-height: 100vh;
}

/* Box / Card styling */
.box {
    background: var(--sl-card-bg);
    border: 1px solid var(--sl-border);
    border-radius: var(--sl-radius);
    box-shadow: 0 2px 12px var(--sl-shadow);
    animation: slFadeInUp 0.5s ease-out both;
    overflow: hidden;
    transition: box-shadow 0.3s ease;
}
.box:hover {
    box-shadow: 0 4px 20px var(--sl-shadow-strong);
}

/* Box header */
.box-header {
    background: linear-gradient(135deg, #eef3f7 0%, #f5f8fa 100%);
    border-bottom: 1px solid var(--sl-border);
    padding: 14px 20px;
    animation: slSlideInLeft 0.4s ease-out both;
}
.box-header .box-title {
    color: var(--sl-text);
    font-weight: 600;
    font-size: 17px;
    position: relative;
    padding-left: 14px;
}
.box-header .box-title::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 20px;
    background: var(--sl-btn-gradient);
    border-radius: 2px;
}

/* Box body */
.box-body {
    background: var(--sl-card-bg);
    padding: 20px;
}

/* Form controls */
.form-control {
    border: 1.5px solid var(--sl-border);
    border-radius: 7px;
    background: #fdfdfe;
    color: var(--sl-text);
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
}
.form-control:focus {
    border-color: var(--sl-primary-light);
    box-shadow: 0 0 0 3px var(--sl-shadow);
    background: #fff;
    outline: none;
}
.form-control[readonly] {
    background: #f2f5f7;
    border-color: #e0e6eb;
    color: var(--sl-text-muted);
}

/* Labels */
.form-group label {
    color: var(--sl-text);
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 5px;
    animation: slFadeIn 0.4s ease-out both;
}

/* Buttons */
.btn-primary {
    background: var(--sl-btn-gradient) !important;
    border: none !important;
    color: #fff !important;
    border-radius: 7px;
    font-weight: 600;
    padding: 8px 20px;
    box-shadow: 0 2px 8px var(--sl-shadow);
    transition: all 0.25s ease;
}
.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px var(--sl-shadow-strong);
    background: linear-gradient(135deg, #6b8aad 0%, #5a7b9a 100%) !important;
}
.btn-primary:active {
    transform: translateY(0) scale(0.98);
}

.btn-danger {
    background: linear-gradient(135deg, #c0564f 0%, #a8453e 100%) !important;
    border: none !important;
    border-radius: 7px;
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(192,86,79,0.15);
    transition: all 0.25s ease;
}
.btn-danger:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(192,86,79,0.25);
}

.btn-success {
    background: linear-gradient(135deg, #4a9a6a 0%, #3d8558 100%) !important;
    border: none !important;
    border-radius: 7px;
    font-weight: 600;
    padding: 8px 20px;
    box-shadow: 0 2px 8px rgba(74,154,106,0.15);
    transition: all 0.25s ease;
}
.btn-success:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(74,154,106,0.25);
}

/* Select2 styling */
.select2-container--default .select2-selection--single {
    border: 1.5px solid var(--sl-border) !important;
    border-radius: 7px !important;
    background: #fdfdfe !important;
    height: 34px !important;
    padding: 5px 12px !important;
    transition: border-color 0.25s ease;
}
.select2-container--default .select2-selection--single:focus,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: var(--sl-primary-light) !important;
    box-shadow: 0 0 0 3px var(--sl-shadow);
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: var(--sl-text) !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

/* Table styling */
table.dataTable, table.display {
    border-collapse: separate;
    border-spacing: 0;
}
table.dataTable thead th, table.display thead th {
    background: #eef3f7;
    color: var(--sl-text);
    font-weight: 600;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    border-bottom: 2px solid var(--sl-border) !important;
    padding: 11px 10px;
}
table.dataTable tbody tr, table.display tbody tr {
    transition: background 0.2s ease;
    animation: slFadeIn 0.35s ease-out both;
}
table.dataTable tbody tr:nth-child(even), table.display tbody tr:nth-child(even) {
    background: #f8fafb;
}
table.dataTable tbody tr:hover, table.display tbody tr:hover {
    background: var(--sl-primary-lighter) !important;
}
table.dataTable tbody td, table.display tbody td {
    padding: 9px 10px;
    border-bottom: 1px solid #edf1f4;
    color: var(--sl-text);
    font-size: 13px;
}

/* Icon links */
table a {
    color: var(--sl-primary);
    transition: color 0.2s ease;
    display: inline-block;
}
table a:hover {
    color: var(--sl-primary-dark);
}
table a i {
    transition: transform 0.2s ease;
}
table a:hover i {
    transform: scale(1.1);
}

/* Modal styling */
.modal-content {
    border-radius: var(--sl-radius);
    border: 1px solid var(--sl-border);
    box-shadow: 0 16px 48px rgba(0,0,0,0.1);
    animation: slModalIn 0.25s ease-out;
}
.modal-header {
    background: #f0f4f7;
    border-bottom: 1px solid var(--sl-border);
    border-radius: var(--sl-radius) var(--sl-radius) 0 0;
}
.modal-title {
    color: var(--sl-text);
    font-weight: 600;
}
.modal-title i {
    color: var(--sl-primary);
    margin-right: 8px;
}

/* Filter section labels */
.box-header .col-md-2 label,
.box-header .col-md-3 label {
    color: var(--sl-text);
    font-weight: 600;
    font-size: 12px;
}

/* Scrollbar styling */
::-webkit-scrollbar {
    width: 7px;
    height: 7px;
}
::-webkit-scrollbar-track {
    background: #f0f3f5;
    border-radius: 4px;
}
::-webkit-scrollbar-thumb {
    background: #c4d0da;
    border-radius: 4px;
}
::-webkit-scrollbar-thumb:hover {
    background: #a8b8c4;
}

/* DataTables wrapper */
.dataTables_wrapper .dataTables_filter input {
    border: 1.5px solid var(--sl-border);
    border-radius: 7px;
    padding: 6px 12px;
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
}
.dataTables_wrapper .dataTables_filter input:focus {
    border-color: var(--sl-primary-light);
    box-shadow: 0 0 0 3px var(--sl-shadow);
    outline: none;
}
.dataTables_wrapper .dataTables_paginate .paginate_button.current {
    background: var(--sl-btn-gradient) !important;
    color: #fff !important;
    border: none !important;
    border-radius: 6px;
}
.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
    background: var(--sl-primary-lighter) !important;
    color: var(--sl-text) !important;
    border-color: var(--sl-border) !important;
}

/* Staggered animation for form groups */
.form-group:nth-child(1) { animation-delay: 0.04s; }
.form-group:nth-child(2) { animation-delay: 0.08s; }
.form-group:nth-child(3) { animation-delay: 0.12s; }
.form-group:nth-child(4) { animation-delay: 0.16s; }
.form-group:nth-child(5) { animation-delay: 0.2s; }

/* Fix: Select2 & input alignment in same row */
.row > .col-md-6 > .form-group {
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    height: 100%;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .box { border-radius: 8px; }
    .box-header { padding: 12px 15px; }
}
</style>
<script type="text/javascript">
  function getActCost()
  { 
	
	var actcostid = document.form.txtid_cost.value;
		check_customer(actcostid,"N","MKT").then(function($responnya) {
			console.log($responnya);
			if($responnya == 'PASS'){
				jQuery.ajax
				({  
				url: "ajax_sales_ord.php?mdajax=get_act_cost",
				method: 'POST',
				data: {actcostid: actcostid},
				dataType: 'json',
				success: function(response)
				{
					$('#txtprodgroup').val(response[0]);
					$('#txtproditem').val(response[1]);
					$('#txtstyleno').val(response[2]);
					$('#txtwsno').val(response[3]);
					$('#txtsupplier').val(response[4]);
					$('#txtdeldate').val(response[5]);
					$('#txtfob').val(response[6]);
					var $newOption = $("<option selected='selected'></option>").val(response[7]).text(response[7])
					$("#txtcurr").append($newOption).trigger('change');
				},
				error: function (request, status, error) 
				{ alert(request.responseText); },
				});
			}else{
				{ swal({ title: 'No costing ini tidak dapat diproses karena customer di block', imageUrl: '../../images/error.jpg' });}
					$('#txtprodgroup').val('');
					$('#txtproditem').val('');
					$('#txtstyleno').val('');
					$('#txtwsno').val('');
					$('#txtsupplier').val('');
					$('#txtdeldate').val('');
					$('#txtfob').val('');
					$('#txtid_cost').val('').trigger('change');
				
				
				
			}
		})
  };
</script>
<!--COPAS ADD-->
<?php if ($mod=="7") { ?>
<div class='box'>
	<div class='box-body'>
		<div class='row'>
			<form method='post' name='form' enctype='multipart/form-data' action='s_sales_ord.php?mod=<?php echo $mod; ?>&id=<?php echo $id_so; ?>&pro=<?php echo $pro; ?>' onsubmit='return validasi()'>
				<div class='col-md-3'>								
					<div class='form-group'>
						<label>Costing # *</label>
						<select class='form-control select2' style='width: 100%;' name='txtid_cost' onchange='getActCost(this.value)'>
							<?php
								if ($id_so=="") {$sql_whe="a.status in ('CONFIRM','SAMPLE') and app1='A' and s.id is null ";} else {$sql_whe="a.id='$id_cost'";}
								$sql = "select a.id isi,concat(a.cost_no,'|',ms.supplier,'|',a.styleno) tampil from 
									act_costing a inner join mastersupplier ms on a.id_buyer=ms.id_supplier 
									left join so s on a.id=s.id_cost and 'N'=s.cancel_h 
									where $sql_whe ";
								IsiCombo($sql,$id_cost,'Pilih Costing #');
							?>
						</select>
					</div>				
					<div class='form-group'>
						<label><?php echo $cprodgr; ?></label>
						<input type='text' class='form-control' name='txtprodgroup' id='txtprodgroup' value='<?php echo $txtprodgroup; ?>' placeholder='Masukkan <?php echo $cprodgr; ?>' readonly >
					</div>				
					<div class='form-group'>
						<label><?php echo $cprodit; ?></label>
						<input type='text' class='form-control' name='txtproditem' id='txtproditem' value='<?php echo $txtproditem; ?>' placeholder='Masukkan <?php echo $cprodit; ?>' readonly >
					</div>				
					<div class='row'>
						<div class='col-md-6'>
							<div class='form-group'>
								<label><?php echo $cstyle; ?></label>
								<input type='text' class='form-control' name='txtstyleno' id='txtstyleno' value='<?php echo $txtstyleno; ?>' placeholder='Masukkan <?php echo $cstyle; ?>' readonly >
							</div>
						</div>				
						<div class='col-md-6'>
							<div class='form-group'>
								<label>WS Number</label>
								<input type='text' class='form-control' id='txtwsno' value='<?php echo $txtwsno; ?>' placeholder='Masukkan WS Number' readonly >
							</div>
						</div>
					</div>
				</div>
				<div class='col-md-3'>				
					<div class='form-group'>
						<label>Buyer</label>
						<input type='text' class='form-control' id='txtsupplier' value='<?php echo $txtsupplier; ?>' placeholder='Masukkan Buyer' readonly >
					</div>				
					<div class='form-group'>
						<label>Delivery Date</label>
						<input type='text' class='form-control' id='txtdeldate' value='<?php echo $txtdeldate; ?>' placeholder='Masukkan Delivery Date' readonly >
					</div>				
					<div class='form-group'>
						<label>PO Buyer # *</label>
						<input type='text' class='form-control' name='txtbuyerno' placeholder='Masukkan PO Buyer #' value='<?php echo $buyerno;?>' >
					</div>
					<div class='row'>
						<div class='col-md-6'>				
							<div class='form-group'>
								<label>SO # *</label>
								<input type='text' readonly class='form-control' name='txtso_no' placeholder='Masukkan SO #' value='<?php echo $so_no;?>' >
							</div>
						</div>
						<div class='col-md-6'>				
							<div class='form-group'>
								<label>SO Date *</label>
								<input type='text' readonly class='form-control' name='txtso_date' placeholder='Masukkan SO Date' value='<?php echo $so_date;?>' >
							</div>
						</div>
					</div>
				</div>
				<div class='col-md-3'>				
					<div class='form-group'>
			      <label>Season *</label>
			      <select class='form-control select2' style='width: 100%;' name='txtseason' required>
			       <?php 
			        $sql = "select id_season isi,season tampil from 
			          masterseason";
			        IsiCombo($sql,$season,'Pilih Season');
			       ?>
			      </select>
			    </div>
					<div class='row'>
						<div class='col-md-6'>
							<div class='form-group'>
								<label>Qty *</label>
								<input type='text' class='form-control' name='txtqty' placeholder='Masukkan Qty' value='<?php echo $qty;?>' >
							</div>
						</div>					
						<div class='col-md-6'>
							<div class='form-group'>
								<label>Unit *</label>
								<select class='form-control select2' style='width: 100%;' name='txtunit'>
									<?php 
										$sql = "select nama_pilihan isi,nama_pilihan tampil from 
											masterpilihan where kode_pilihan='Satuan'";
										IsiCombo($sql,$unit,'Pilih Unit');
									?>
								</select>
							</div>
						</div>
						<div class='col-md-6'>
							<div class='form-group'>
								<label>Currency</label>
								<select class='form-control select2' style='width: 100%;' name='txtcurr' id='txtcurr'>
									<?php 
										$sql = "select nama_pilihan isi,nama_pilihan tampil from 
											masterpilihan where kode_pilihan='Curr'";
										IsiCombo($sql,$curr,'Pilih Currency');
									?>
								</select>
							</div>
						</div>
						<div class='col-md-6'>				
							<div class='form-group'>
								<label>FOB *</label>
								<input type='text' class='form-control' name='txtfob' id='txtfob' placeholder='Masukkan FOB' value='<?php echo $fob;?>' readonly>
							</div>
						</div>
						<div class='col-md-6'>
							<div class='form-group'>
					      <label>Payment Terms *</label>
					      <select class='form-control select2' style='width: 100%;' name='txtterms'>
					       <?php 
					        $sql = "select id isi,concat(kode_pterms,'-',nama_pterms) tampil
		              	from masterpterms where aktif='Y' ";
		              IsiCombo($sql,$terms,'Pilih Pay Terms');
					       ?>
					      </select>
					    </div>
						</div>
						<div class='col-md-6'>				
							<div class='form-group'>
								<label>Days</label>
								<input type='text' class='form-control' name='txtdays' value='<?php echo $jdays;?>' >
							</div>
						</div>
					</div>
				</div>

				<div class='col-md-3'>
					<div class='form-group'>
						<label>Tax (%)</label>
						<input type='text' class='form-control' name='txttax' placeholder='Masukkan Tax' value='<?php echo $tax;?>' >
					</div>
					<div class='form-group'>
								<label>Jenis SO *</label>
								<select class='form-control select2' style='width: 100%;' name='txtjns_so' id='txtjns_so' value='<?php echo $jns_so;?>' required>
									<?php 
										$sql = "select nama_pilihan isi,nama_pilihan tampil from 
											masterpilihan where kode_pilihan='Sales_order' order by id asc";
										IsiCombo($sql,$jns_so,'Pilih Jenis');
									?>
								</select>
					</div>

    <div class='form-group row'>
        <div class='col-md-6'>
            <label>Cost Act</label>
            <input type='text' class='form-control' name='txtcost_act' id='txtcost_act' value='<?php echo $txtcost_act;?>' readonly>
        </div>
        <div class='col-md-6'>
            <label>Balance</label>
            <input type='text' class='form-control' name='txtblc' id='txtblc' value='<?php echo $blc;?>' readonly>
        </div>
    </div>
    				<div class='form-group'>
						<label>Keterangan Blc</label>
						<input type='text' class='form-control' name='txtket_blc' id='txtket_blc' <?php echo $stat_blc;?>>
					</div>

					<button type='submit' name='submit' class='btn btn-primary'>Simpan</button>
				</div>

			</form>
		</div>
	</div>
</div>
<?php } ?>
<!--END COPAS ADD-->
<?php if ($id_so!="") { ?>
<form method='post' action='d_so_mul.php?mod=7&id=<?php echo $id_so;?>'>
<div class="box">
  <div class="box-header">
    <h3 class="box-title">Sales Order Detail</h3>
  	<?php if ($mod=="8d") { ?>
  		<button type='submit' name='submit' class='btn btn-danger btn-s'>
  			<i class='fa fa-trash'></i>
  			Cancel Selected
  		</button>
  	<?php } ?>
	  	<a href='../marketting/?mod=8&id=<?php echo $id_so; ?>' class='btn btn-primary btn-s'>
	  		<i class='fa fa-plus'></i> Add Item
	  	</a> <a href='../marketting/?mod=8d&id=<?php echo $id_so; ?>' class='btn btn-danger btn-s'>
	  		<i class='fa fa-trash'></i> Multi Cancel
	  	</a> <a href='../marketting/?mod=8mu&id=<?php echo $id_so; ?>' class='btn btn-primary btn-s'>
	  		<i class='fa fa-pencil'></i> Multi Update
	  	</a> 
  </div>
  <div class="box-body">
    <table id="examplefix" class="display responsive" style="width:100%">
      <thead>
      <tr>
	    	<?php if ($mod!="8d") { ?>
	    		<th>No</th>
	    	<?php } else { ?>
	    		<th>..</th>
	    	<?php } ?>
        <th>Deliv. Date</th>
        <th>Destination</th>
				<th>Color</th>
				<th>Size</th>
				<th>Reff No</th>
				<th>Style No Production</th>
				<th>Qty</th>
				<th>Qty Add</th>
				<th>Unit</th>
				<th>Price</th>
				<th>SKU</th>
				<th>Barcode</th>
				<th>FOB</th>
				<th>Notes</th>
				<th>Status</th>
				<?php if ($mod!="8d") { ?>
					<th></th>
					<th></th>
				<?php } ?>
			</tr>
      </thead>
      <tbody>
        <?php
        $query = mysql_query("SELECT sod.*, so.username, sod.price px_det,
                             (SELECT COUNT(so_det_id) FROM laravel_nds.marker_input_detail WHERE so_det_id = sod.id) as cek_marker,
                             ( SELECT SUM(mid.ratio) FROM laravel_nds.marker_input_detail mid WHERE mid.so_det_id = sod.id ) AS ratio 
                             FROM so_det sod 
                             INNER JOIN so ON sod.id_so=so.id 
                             WHERE sod.id_so='$id_so'"); 
        $no = 1;
        $tot_qty=0; 
                while($data = mysql_fetch_array($query))
              { if($data['cancel']=="Y") { $bgcol=" style='color: red; font-weight:bold;'"; } else { $bgcol=""; }
          echo "<tr $bgcol>";
                    if ($mod!="8d") 
                        {    echo "<td>$no</td>"; } 
                        else 
                        { 
                        	echo "<td>";
                        
	                        if ($data['cek_marker'] == 0 || $data['ratio'] == 0) {
	                            echo "
	                                <input type='hidden' name='chkhide[$data[id]]' value='$data[id]'>
	                                <input type='checkbox' name='itemchk[$data[id]]' class='chkclass'>
	                            ";
	                        } else {
	                            echo "
	                                <input type='checkbox' disabled title='Data sudah ada di Marker'>
	                            ";
	                        }
	                        
	                        echo "</td>";
              			}
                    echo "
                    <td>".fd_view($data['deldate_det'])."</td>
                    <td>$data[dest]</td>
                    <td>$data[color]</td>
                    <td>$data[size]</td>
                    <td>$data[reff_no]</td>
                    <td>$data[styleno_prod]</td>
                    <td>".fn($data['qty'],0)."</td>
                    <td>".fn($data['qty_add'],0)."</td>
                    <td>$data[unit]</td>
                    <td>$data[px_det]</td>
                    <td>$data[sku]</td>
                    <td>$data[barcode]</td>
                    <td>$data[fob]</td>
                    <td>$data[notes]</td>";
                        if($data['cancel']=="Y")
                        {echo "<td>Cancelled</td>";}
                        else
                        {echo "<td></td>";}

                        if ($mod!="8d")
                        {    
                            if ($data['username']==$user and $data['cancel']=="N")
                            {    
                                // TOMBOL EDIT
                                echo "
                                <td>
                                    <a href='?mod=8&id=$id_so&idd=$data[id]'
                          data-toggle='tooltip' title='Ubah'><i class='fa fa-pencil'></i></a>
                  </td>";
                                
                                if ($data['cek_marker'] == 0) {
                                    echo "
                                    <td>
                                        <a href='d_so.php?mod=$mod&id=$id_so&idd=$data[id]&mod=$mod'
                                $tt_cancel";?> 
                                onclick="return confirm('Apakah anda yakin akan dicancel ?')">
                                <?php echo $tt_hapus2."</a>
                                  </td>";
                                } else {
                                    echo "<td></td>";
                                }
                           }
                           else
                           { 
                               echo "<td></td>"; 
                               echo "<td></td>";
                           }
                        }
                    echo "</tr>";
                  $tot_qty = $tot_qty + $data['qty'];
                  $no++; // menambah nilai nomor urut
                }
              ?>
      </tbody>
    </table>
    Total : <?php echo fn($tot_qty,0); ?> 
  </div>
</div>
</form>
<?php } else if ($mod=="7L") { ?>
<div class="box">
  <div class="box-header">
    <h3 class="box-title">List Sales Order</h3>
  	<a href='../marketting/?mod=7' class='btn btn-primary btn-s'>
  		<i class='fa fa-plus'></i> New
  	</a>
  </div>

<div class='row'>
    <form action="" method="post">

    <div class="box-header">
      <div class='col-md-2'>                            
        <label>Tgl So (Awal) : </label>
        <input type='date' class='form-control' id='tglsoawal' name='tglsoawal' placeholder='Masukkan Tgl SO' value='<?php echo $tglsoawal;?>' >             
      </div>
      <div class='col-md-2'>                            
        <label>Tgl So (Akhir) : </label>
        <input type='date' class='form-control' id='tglsoakhir' name='tglsoakhir' placeholder='Masukkan Tgl SO' value='<?php echo $tglsoakhir;?>' >             
      </div>
      <div class="col-md-2">
      	<label>Status Close : </label>
      	<select id="status_close" class="form-control" name="status_close">
		    <option value="" <?php if($pilih_status=="") echo "selected"; ?>>Semua</option>
		    <option value="Y" <?php if($pilih_status=="Y") echo "selected"; ?>>Close</option>
		    <option value="N" <?php if($pilih_status=="N") echo "selected"; ?>>Open</option>
		</select>
      </div>      
      <div class='col-md-6'>
          <div>
          <br>
              <button type='submit' name='submitfilter' class='btn btn-primary'>Tampilkan</button>
              <?php
				echo "<a href='export_list_so.php?from=$tglsoawal&to=$tglsoakhir&status=$pilih_status&dest=excel' class='btn btn-success'>
				<i class='fa fa-file-excel-o'></i> Export Excel</a>";
				?>
	            <?php if ($access_close_order == 1) { ?>
				<button type="button" id="btn_bulk_close" class="btn btn-warning" disabled>
				<i class="fa fa-lock"></i> Close Selected (<span id="count_selected">0</span>)
				</button>
				<?php } ?>
				<?php if ($access_close_order == 1) { ?>
				<button type="button" id="btn_bulk_open" class="btn btn-info" disabled>
				<i class="fa fa-unlock"></i> Open Selected (<span id="count_open_selected">0</span>)
				</button>
				<?php } ?>
          </div>         
      </div>

   </div>
    </form>
  </div> 




  <div class="box-body">
    <table id="examplefix3" class="display responsive" style="width:100%;font-size:12px;">
      <thead>
      <tr>
        <?php if ($mod=="12v") { ?>
          <th>..</th>
        <?php } ?>
		<th><input type="checkbox" id="check_all_so"></th>
        <th>SO #</th>
        <th>Buyer PO</th>
        <th>WS #</th>
        <th>Cost #</th>
        <th>Buyer</th>
        <th>Product</th>
        <th>Item Name</th>
        <th><?php echo $cstyle; ?></th>
        <th>Qty</th>
        <th>Price FOB</th>
        <th>Delv Date</th>
        <th>P.Terms</th>
        <th>Created By</th>
        <th>Created Date</th>
        <th>Jenis SO</th>
        <th>Season</th>
        <th>Status</th>
        <th>Close Order</th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
      </tr>
      </thead>
      <tbody>
        <?php
        # QUERY TABLE
        $query = mysql_query("select a.id_cost,cancel_h,a.username,a.id,so_no,buyerno,kpno,cost_no,
          supplier,product_group,product_item,styleno,a.qty,a.unit, s.close_order,
          deldate,fullname,a.so_date, a.jns_so, round(a.fob,4) fob, ms.season, concat(nama_pterms, ' (' ,a.jml_pterms, ' days - After',' ', mp.kode_pterms,')') ket_terms, s.id as id_costing
          from so a inner join act_costing s on 
          a.id_cost=s.id inner join mastersupplier g on 
          s.id_buyer=g.id_supplier inner join masterproduct h 
          on s.id_product=h.id left join jo_det j on a.id=j.id_so and 'N'=j.cancel 
          inner join userpassword up on a.username=up.username
          left join masterseason ms on a.id_season = ms.id_season 
          left join masterpterms mp on a.id_terms = mp.id
          where so_type='B' and a.so_date >= '$tglsoawal' and a.so_date <= '$tglsoakhir' $statusClose order by a.so_date desc"); 
        if (!$query) {die(mysql_error());}
        $no = 1; 
        while($data = mysql_fetch_array($query))
        { $id=$data['id'];
    		$id_costing = $data['id_costing'];
    			$cekjo = flookup("id_jo","jo_det","id_so='$id'");
          if($data['cancel_h']=="Y") { $bgcol=" style='color: red; font-weight:bold;'"; } else { $bgcol=""; }
          echo "<tr $bgcol>";
            if ($mod=="12v")
            {echo "<td><input type ='checkbox' name ='itemchk[$id]' id='chkajax$id' class='chkclass' ></td>";}
		echo "<td>";
		if ($access_close_order == 1 && $data['cancel_h'] != "Y") {
		if ($data['close_order'] == "Y") {
        echo "<input type='checkbox' class='chk_open_so' value='" . htmlspecialchars($id_costing, ENT_QUOTES) . "'>";
		} else {
        echo "<input type='checkbox' class='chk_close_so' value='" . htmlspecialchars($id_costing, ENT_QUOTES) . "'>";
			}
		}
		echo "</td>";
            echo "<td>$data[so_no]</td>";
            echo "<td>$data[buyerno]</td>";
            echo "<td>$data[kpno]</td>";
            echo "<td>$data[cost_no]</td>";
            echo "<td>$data[supplier]</td>";
            echo "<td>$data[product_group]</td>";
            echo "<td>$data[product_item]</td>";
            echo "<td>$data[styleno]</td>";
            echo "<td>".fn($data['qty'],0)." $data[unit]</td>";
            echo "<td>$data[fob]</td>";
            echo "<td>".fd_view($data['deldate'])."</td>";
            echo "<td>$data[ket_terms]</td>";
            echo "<td>$data[fullname]</td>";
            echo "<td>".fd_view($data['so_date'])."</td>";
            echo "<td>$data[jns_so]</td>";
            echo "<td>$data[season]</td>";
            if($data['cancel_h']=="Y")
            {echo "<td>Cancelled</td>";}
          	else
          	{echo "<td></td>";}
          	if($data['close_order']=="Y")
			{ echo "<td><span style='background-color:#dc3545; color:#fff; padding:4px 10px; border-radius:12px; font-size:11px; font-weight:bold;'>Close</span></td>"; }
			else
			{ echo "<td><span style='background-color:#155724; color:#fff; padding:4px 10px; border-radius:12px; font-size:11px; font-weight:bold;'>Open</span></td>"; }
          	echo "<td>";
            	if ($data['username']==$user)
            	{	echo "<a href='?mod=7&id=$data[id]'
              	$tt_ubah</a> "; 
              }
            echo "</td>";
            echo "<td>"; 
            	echo "<a href='pdfSO.php?id=$data[id]'
              	data-toggle='tooltip' title='Preview'><i class='fa fa-print'></i></a>";
            echo "</td>";
            echo "
            <td>
            	<a href='pdfCost.php?id=$data[id_cost]'
      					data-toggle='tooltip' title='Preview Costing' target='_blank'><i class='fa fa-calculator'></i>
    					</a>
  					</td>";
            if($cekjo=="")
            {
            	echo "<td>";
	           		echo "<a href='?mod=7&id=$data[id]&pro=Copy'
	              	data-toggle='tooltip' title='Copy SO'><i class='fa fa-copy'></i></a>";
	            echo "</td>";
            }
            else
            {
            	echo "<td>";
	           	echo "</td>";
            }
            echo "<td>";

            if($access_close_order == 1 && $data['cancel_h']!="Y"){
            	if ($data['close_order']=="Y")
		        {   echo "<a href='d_open_order.php?mod=$mod&id=$id_costing'
		                data-toggle='tooltip' title='Open Order'
		                onclick=\"return confirm('Apakah Kamu Yakin Open Order SO ini ?')\">
		                <i class='fa fa-unlock'></i></a>";
		        }
		        else
		        {   echo "<a href='d_close_order.php?mod=$mod&id=$id_costing'
		                data-toggle='tooltip' title='Close Order'
		                onclick=\"return confirm('Apakah Anda Yakin Close Order SO ini ?')\">
		                <i class='fa fa-lock'></i></a>";
		        }
            }
		        
			echo "</td>";
            echo "<td>";
            	if ($data['username']==$user)
            	{	echo "
	              <a href='d_soh.php?mod=$mod&id=$data[id]'
	                $tt_hapus";?> 
	                onclick="return confirm('Are You Sure Want To Cancel ?')">
	                <?php echo $tt_hapus2."</a>";
              }
            echo "</td>";
             echo "<td>";
            
	           echo "<a href='javascript:void(0)' 
				        data-toggle='tooltip' 
				        title='History Close Order'
				        onclick='show_modal_history($id_costing)'>
				        <i class='fa fa-history'></i>
				      </a>";
		       
		        
			echo "</td>";
          echo "</tr>";
          $no++; // menambah nilai nomor urut
        }
        ?>
      </tbody>
    </table>
  </div>

	<div class="modal fade" id="modal_history" tabindex="-1" role="dialog" aria-labelledby="modal_history_label" aria-hidden="true">
	    <div class="modal-dialog modal-lg" role="document">
	        <div class="modal-content">
	            <div class="modal-header">
	                <h5 class="modal-title" id="modal_history_label"><i class="fa fa-history"></i> History Close Order</h5>
	                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
	                    <span aria-hidden="true">&times;</span>
	                </button>
	            </div>
	            <div class="modal-body" id="list_history">
	            </div>
	            <div class="modal-footer">
	                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
	            </div>
	        </div>
	    </div>
	</div>
</div>
<?php } ?>
<script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>
<script src="js/SalesOrder.js"></script>
<script>
// Global flag to prevent double submission
window.isBulkSubmitting = false;

function updateBulkButtons() {
    var totalClose   = $('.chk_close_so:checked').length;
    var totalOpen    = $('.chk_open_so:checked').length;

    var countClose   = $('.chk_close_so').length;
    var countOpen    = $('.chk_open_so').length;
    var totalAll     = countClose + countOpen;
    var totalChecked = totalClose + totalOpen;

    $('#count_selected').text(totalClose);
    $('#btn_bulk_close').prop('disabled', totalClose === 0);

    $('#count_open_selected').text(totalOpen);
    $('#btn_bulk_open').prop('disabled', totalOpen === 0);

    $('#check_all_so').prop('checked', totalAll > 0 && totalAll === totalChecked);
}

// Select / Unselect semua baris di halaman aktif
$(document).on('change', '#check_all_so', function() {
    var checked = $(this).is(':checked');
    $('.chk_close_so, .chk_open_so').prop('checked', checked);
    updateBulkButtons();
});

// Update hitungan saat checkbox baris (close atau open) diklik
$(document).on('change', '.chk_close_so, .chk_open_so', function() {
    updateBulkButtons();
});

// Reset centang setiap DataTables reload / ganti halaman
$('#id_tabel_so').on('draw.dt', function() {
    $('#check_all_so').prop('checked', false);
    updateBulkButtons();
});

// Eksekusi Multi Close
$('#btn_bulk_close').off('click').on('click', function() {
    // Prevent double submission
    if (window.isBulkSubmitting === true) {
        console.log('Bulk close already in progress, ignoring click');
        return;
    }
    window.isBulkSubmitting = true;

	var bulkToken = Date.now() + '_' + Math.random().toString(36).substring(2, 8);
    var ids = [];
    $('.chk_close_so:checked').each(function() {
        ids.push($(this).val());
    });

    if (ids.length === 0) {
        window.isBulkSubmitting = false;
        return;
    }

    if (!confirm('Apakah Anda Yakin Close Order ' + ids.length + ' SO terpilih ?')) {
        window.isBulkSubmitting = false;
        return;
    }

    $.ajax({
        url: 'd_bulk_close_order.php',
        type: 'POST',
        dataType: 'json',
        data: {
            mod: '<?php echo htmlspecialchars($mod, ENT_QUOTES); ?>',
            ids: ids,
			bulk_token: bulkToken
        },
        beforeSend: function() {
            $('#btn_bulk_close').prop('disabled', true);
        },
        success: function(res) {
            alert(res.message);
            if (res.status === 'success') {
                location.reload();
            } else {
                updateBulkButtons();
                window.isBulkSubmitting = false;
            }
        },
        error: function() {
            alert('Terjadi kesalahan saat memproses bulk close order.');
            updateBulkButtons();
            window.isBulkSubmitting = false;
        }
    });
});

// Eksekusi Multi Open
$('#btn_bulk_open').off('click').on('click', function() {
    // Prevent double submission
    if (window.isBulkSubmitting === true) {
        console.log('Bulk open already in progress, ignoring click');
        return;
    }
    window.isBulkSubmitting = true;

	var bulkToken = Date.now() + '_' + Math.random().toString(36).substring(2, 8);
    var ids = [];
    $('.chk_open_so:checked').each(function() {
        ids.push($(this).val());
    });

    if (ids.length === 0) {
        window.isBulkSubmitting = false;
        return;
    }

    if (!confirm('Apakah Anda Yakin Open Order ' + ids.length + ' SO terpilih ?')) {
        window.isBulkSubmitting = false;
        return;
    }

    $.ajax({
        url: 'd_bulk_open_order.php',
        type: 'POST',
        dataType: 'json',
        data: {
            mod: '<?php echo htmlspecialchars($mod, ENT_QUOTES); ?>',
            ids: ids,
			bulk_token: bulkToken
        },
        beforeSend: function() {
            $('#btn_bulk_open').prop('disabled', true);
        },
        success: function(res) {
            alert(res.message);
            if (res.status === 'success') {
                location.reload();
            } else {
                updateBulkButtons();
                window.isBulkSubmitting = false;
            }
        },
        error: function() {
            alert('Terjadi kesalahan saat memproses bulk open order.');
            updateBulkButtons();
            window.isBulkSubmitting = false;
        }
    });
});

	function show_modal_history(id_costing) {
	    $('#modal_history').modal('show');
	    
	    $('#list_history').html(`
	        <div class="text-center py-4">
	            <i class="fa fa-spinner fa-spin fa-2x"></i>
	            <p class="mt-2 mb-0">Memuat data histori...</p>
	        </div>
	    `);

	    $.ajax({
	        url: 'get_history_close.php',
	        type: 'GET',
	        data: { id: id_costing },
	        success: function(response) {
	            $('#list_history').html(response);
	            
	            $('#table_history').DataTable({
	                "pageLength": 10,          
	                "lengthChange": true,      
	                "searching": true,         
	                "ordering": false,          
	                "info": true,               
	                "language": {
	                    "paginate": {
	                        "previous": "&laquo;",
	                        "next": "&raquo;"
	                    },
	                    "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data"
	                }
	            });
	        },
	        error: function() {
	            $('#list_history').html('<div class="alert alert-danger">Gagal mengambil data riwayat.</div>');
	        }
	    });
	}
</script>