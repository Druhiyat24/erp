<?php 
if (empty($_SESSION['username'])) { header("location:../../index.php"); }
if (isset($_SESSION['username'])) { $user=$_SESSION['username']; } else { header("location:../../index.php"); }

$mod = $_GET['mod'];

if (isset($_GET['from'])) {$from = date('d M Y',strtotime($_GET['from'])); } else {$from = "";}
if (isset($_GET['to'])) {$to = date('d M Y',strtotime($_GET['to'])); } else {$to = "";}

if(isset($_POST['submit'])) //KLIK SUBMIT
{ $from=date('d M Y',strtotime($_POST['txtfrom']));
  $to=date('d M Y',strtotime($_POST['txtto']));
  echo "<script>
    window.location.href='index.php?mod=$mod&from=$from&to=$to';
    </script>";
}

if(isset($_POST['submitexc'])) //KLIK SUBMIT
{ $fromexc=date('d M Y',strtotime($_POST['txtfrom']));
  $toexc=date('d M Y',strtotime($_POST['txtto']));
  echo "<script>
  window.open ('index.php?mod=7779_exc&from=$fromexc&to=$toexc&mode=exc&dest=xls', '_blank');
    </script>";
     // window.location.href='index.php?mod=777&from=$from&to=$to&jenis_trans=$jenis_trans&mode=exc&dest=xls';   
}


echo "<script type='text/javascript'>";


echo "</script>";

# COPAS EDIT
# END COPAS EDIT
# COPAS VALIDASI BUANG ELSE di IF pertama
/*
echo "<script type='text/javascript'>";
  echo "function validasi()";
  echo "{";

echo "var tipe = document.form.txttipe.value;";
echo "var from = document.form.txtfrom.value;";
echo "var to = document.form.txtto.value;";

echo "if (tipe == '') { alert('Tipe tidak boleh kosong'); document.form.txttipe.focus();valid = false;}";
echo "else if (from == '') { alert('Dari Tanggal tidak boleh kosong'); document.form.txtfrom.style.backgroundColor='yellow'; document.form.txtfrom.focus();valid = false;}";
echo "else if (to == '') { alert('Sampai Tanggal tidak boleh kosong'); document.form.txtto.style.backgroundColor='yellow'; document.form.txtto.focus();valid = false;}";
echo "else valid = true;";
echo "return valid;";
echo "exit;";
  echo "}";
echo "</script>";
*/
# END COPAS VALIDASI
# COPAS ADD
// $from=date('d M Y');
// $to=date('d M Y');
 ?>
  <div class='box'>
    <div class='box-body'>  
      <div class='row'>
        <?php 
         echo "<form method='post' name='form'>";
        ?>
        <div class='col-md-2'>
          <div class='form-group'>
            <label>Tanggal Awal *</label>
            <input type='text' class='form-control' autocomplete='off' id='datepickerbrgjadi_awal' name='txtfrom' 
              placeholder='Masukkan Dari Tanggal' value='<?php echo $from;?>'>
          </div>
        </div>
        <div class='col-md-2'>
          <div class='form-group'>
            <label>Tanggal Akhir *</label>
            <input type='text' class='form-control' autocomplete='off' id='datepickerbrgjadi_akhir' name='txtto' 
              placeholder='Masukkan Sampai Tanggal' value='<?php echo $to; ?>'>
          </div>
        </div>
    </div>
    <button type='submit' name='submit' class='btn btn-primary'>Tampilkan</button>
    <button type='submit' name='submitexc' class='btn btn-success'>Export excel</button>
  </div>
        </form>
</div>
<?php
  # END COPAS ADD
?>
<div class="box">
  <div class="box-header">
    <h3 class="box-title">List Laporan Mutasi Mesin & Peralatan kantor</h3>
  </div>
  <div class="box-body"> 
    <table id="tbl_mut_brgjadi" border="1" class="table table-bordered table-striped">
      <thead>
        <tr>
            <th>No</th>
            <th>Id Item</th>
            <th>Kode Barang</th>
            <th>Kategori</th>
            <th>Nama Barang</th>
            <th>Saldo Awal</th>
            <th>Penerimaan</th>
            <th>Pengeluaran</th>
            <th>Saldo Akhir</th>
            <th>Unit</th>
        </tr>
      </thead>
      <tbody>
        <?php
        # QUERY TABLE
        $fromcri=date('Y-m-d',strtotime($from));
        $tocri=date('Y-m-d',strtotime($to));

        if($from == '' && $to == '')

        {
          $sql="";
        }

        else
        {            
/* BACKUP query lama, sebelum mesin sewa ditambahkan (18 Nov 2026)
         $sql="
WITH cek_dok as (
    select 
    id_item, 
    jenis_dok
    from bpb where bpbdate >= '2023-12-31' and bpbno not like '%FG%' 
    AND jenis_dok IS NOT NULL
    AND jenis_dok NOT IN ('INHOUSE', '')
    group by id_item, jenis_dok
union all
    select
    id_item,
    'saldo_awal' AS jenis_dok 
    from whs_sa_asset
    where tgl_periode = '2023-12-31'
), 
saldo_awal as (
select 
id_item,
goods_code,
itemdesc,
sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa,
'0' qty_in,
'0' qty_out,
unit 
from
  (
  select a.id_item,mi.goods_code,mi.itemdesc, qty as qty_sa, '0' qty_in, '0' qty_out, unit from whs_sa_asset a 
  inner join masteritem mi on a.id_item = mi.id_item
  left join mapping_category mc on mi.n_code_category = mc.n_id
  where tgl_periode = '2023-12-31'  and tipe_item = 'ASSET'
  union all
  select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
  inner join masteritem mi on bpb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bpbdate > '2023-12-31' and bpbdate < '$fromcri' and tipe_item = 'ASSET' and non_aktif = 'N' and bpb.bpbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit
  union all
  select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
  inner join masteritem mi on bppb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bppbdate > '2023-12-31' and bppbdate < '$fromcri' and tipe_item = 'ASSET' and non_aktif = 'N' and bppb.bppbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit
  ) sa
group by id_item, unit
),
trx as (
select
id_item,
goods_code,
itemdesc,
'0' qty_sa,
sum(qty_in) qty_in,
sum(qty_out) qty_out,
unit
from
(
  select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
  inner join masteritem mi on bpb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bpbdate >= '$fromcri' and bpbdate <= '$tocri' and tipe_item = 'ASSET' and non_aktif = 'N' and bpb.bpbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit
union all
  select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
  inner join masteritem mi on bppb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bppbdate >= '$fromcri' and bppbdate <= '$tocri' and tipe_item = 'ASSET' and non_aktif = 'N' and bppb.bppbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit 
) a
group by id_item, unit
  ),
mutasi as ( 
select
id_item,
goods_code as kode_brg,
itemdesc as nama_brg,
sum(qty_sa) saldo_awal,
sum(qty_in) qtyrcv,
sum(qty_out) qtyout,
sum(qty_sa) + sum(qty_in) - sum(qty_out) as qty_akhir,
unit
from 
    ( 
    select * from saldo_awal
    union all
    select * from trx
    ) a
group by id_item, unit
)

select m.*, jenis_dok_list from mutasi m
left join 
(select id_item, GROUP_CONCAT(DISTINCT jenis_dok ORDER BY jenis_dok SEPARATOR ', ') as jenis_dok_list from cek_dok group by id_item) c on m.id_item = c.id_item
having jenis_dok_list is not null
order by kode_brg asc
";
*/
         // mesin sewa (kategori 6 = SEWA MESIN, umumnya tipe_item JASA) ikut dihitung
         // mesin lama (mattype M) yang kategorinya kosong di master item tampil sebagai ASET TETAP - MESIN
         // (hanya nama kategori di saldo awal, qty tidak berubah)
         $sql="
WITH cek_dok as (
    select 
    id_item, 
    jenis_dok
    from bpb where bpbdate >= '2023-12-31' and bpbno not like '%FG%' 
    AND jenis_dok IS NOT NULL
    AND jenis_dok NOT IN ('INHOUSE', '')
    group by id_item, jenis_dok
union all
    select
    id_item,
    'saldo_awal' AS jenis_dok 
    from whs_sa_asset
    where tgl_periode = '2023-12-31'
), 
saldo_awal as (
select
id_item,
goods_code,
description,
itemdesc,
sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa,
'0' qty_in,
'0' qty_out,
unit 
from
  (
  select a.id_item,mi.goods_code, IFNULL(mc.description, IF(mi.mattype = 'M', 'ASET TETAP - MESIN', NULL)) description, mi.itemdesc, qty as qty_sa, '0' qty_in, '0' qty_out, unit from whs_sa_asset a
  inner join masteritem mi on a.id_item = mi.id_item
  left join mapping_category mc on mi.n_code_category = mc.n_id
  where tgl_periode = '2023-12-31'  and (tipe_item = 'ASSET' or mi.n_code_category = '6')
  union all
  select mi.id_item, mi.goods_code, mc.description, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
  inner join masteritem mi on bpb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bpbdate > '2023-12-31' and bpbdate < '$fromcri' and (tipe_item = 'ASSET' or mi.n_code_category = '6') and non_aktif = 'N' and bpb.bpbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit
  union all
  select mi.id_item, mi.goods_code, mc.description, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
  inner join masteritem mi on bppb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bppbdate > '2023-12-31' and bppbdate < '$fromcri' and (tipe_item = 'ASSET' or mi.n_code_category = '6') and non_aktif = 'N' and bppb.bppbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit
  ) sa
group by id_item, unit
),
trx as (
select
id_item,
goods_code,
description,
itemdesc,
'0' qty_sa,
sum(qty_in) qty_in,
sum(qty_out) qty_out,
unit
from
(
  select mi.id_item, mi.goods_code, mc.description, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
  inner join masteritem mi on bpb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bpbdate >= '$fromcri' and bpbdate <= '$tocri' and (tipe_item = 'ASSET' or mi.n_code_category = '6') and non_aktif = 'N' and bpb.bpbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit
union all
  select mi.id_item, mi.goods_code, mc.description, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
  inner join masteritem mi on bppb.id_item = mi.id_item
  inner join mapping_category mc on mi.n_code_category = mc.n_id
  where bppbdate >= '$fromcri' and bppbdate <= '$tocri' and (tipe_item = 'ASSET' or mi.n_code_category = '6') and non_aktif = 'N' and bppb.bppbno  not like '%FG%' and jenis_dok <> 'INHOUSE'
  group by mi.id_item, unit 
) a
group by id_item, unit
  ),
mutasi as ( 
select
id_item,
goods_code as kode_brg,
description as kategori,
itemdesc as nama_brg,
sum(qty_sa) saldo_awal,
sum(qty_in) qtyrcv,
sum(qty_out) qtyout,
sum(qty_sa) + sum(qty_in) - sum(qty_out) as qty_akhir,
unit
from 
    ( 
    select * from saldo_awal
    union all
    select * from trx
    ) a
group by id_item, unit
)

select m.*, jenis_dok_list from mutasi m
left join 
(select id_item, GROUP_CONCAT(DISTINCT jenis_dok ORDER BY jenis_dok SEPARATOR ', ') as jenis_dok_list from cek_dok group by id_item) c on m.id_item = c.id_item
-- sementara tidak ditampilkan karena saldonya minus, masih dalam perbaikan data:
-- 20581 BAHBAG329 MANNEQUIN, 58817 SEWMAC47 SEWA MESIN OVERDECK
where m.id_item not in (20581, 58817)
having jenis_dok_list is not null
order by kode_brg asc
";
 }
 #echo $sql;

// SELECT 
// id_item,
// goods_code kode_brg,
// itemdesc nama_brg,
// sum(qty_sa)  saldo_awal,
// sum(qty_in) qtyrcv,
// sum(qty_out) qtyout,
// sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_akhir,
// unit 
// FROM (
// select 
// id_item,
// goods_code,
// itemdesc,
// sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa,
// '0' qty_in,
// '0' qty_out,
// unit 
// from 
// (
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
// inner join masteritem mi on bpb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bpbdate < '$fromcri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN ATK' and non_aktif = 'N' and bpb.bpbno like 'N%'
// group by mi.id_item
// union 
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
// inner join masteritem mi on bppb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bppbdate < '$fromcri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN ATK' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
// group by mi.id_item
// ) trx
// group by id_item
// UNION
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
// inner join masteritem mi on bpb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bpbdate >= '$fromcri' and bpbdate <= '$tocri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN ATK' and non_aktif = 'N' and bpb.bpbno like 'N%'
// group by mi.id_item
// UNION
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
// inner join masteritem mi on bppb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bppbdate >= '$fromcri' and bppbdate <= '$tocri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN ATK' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
// group by mi.id_item
// ) mutasi
// group by id_item
// having sum(qty_sa) != '0' or sum(qty_in) != '0' or sum(qty_out) != '0' or sum(qty_sa) + sum(qty_in) - sum(qty_out) != '0'
// UNION
// SELECT 
// id_item,
// goods_code kode_brg,
// itemdesc nama_brg,
// sum(qty_sa)  saldo_awal,
// sum(qty_in) qtyrcv,
// sum(qty_out) qtyout,
// sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_akhir,
// unit 
// FROM (
// select 
// id_item,
// goods_code,
// itemdesc,
// sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa,
// '0' qty_in,
// '0' qty_out,
// unit 
// from 
// (
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
// inner join masteritem mi on bpb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bpbdate < '$fromcri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN MESIN' and non_aktif = 'N' and bpb.bpbno like 'N%'
// group by mi.id_item, bpb.unit
// union 
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
// inner join masteritem mi on bppb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bppbdate < '$fromcri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN MESIN' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
// group by mi.id_item, bppb.unit
// ) trx
// group by id_item
// UNION
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
// inner join masteritem mi on bpb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bpbdate >= '$fromcri' and bpbdate <= '$tocri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN MESIN' and non_aktif = 'N' and bpb.bpbno like 'N%'
// group by mi.id_item, bpb.unit
// UNION
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
// inner join masteritem mi on bppb.id_item = mi.id_item
// inner join mapping_category mc on mi.n_code_category = mc.n_id
// where bppbdate >= '$fromcri' and bppbdate <= '$tocri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN MESIN' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
// group by mi.id_item, bppb.unit
// ) mutasi
// group by id_item
// having sum(qty_sa) != '0' or sum(qty_in) != '0' or sum(qty_out) != '0' or sum(qty_sa) + sum(qty_in) - sum(qty_out) != '0'
// UNION
// SELECT 
// id_item,
// goods_code kode_brg,
// itemdesc nama_brg,
// sum(qty_sa)  saldo_awal,
// sum(qty_in) qtyrcv,
// sum(qty_out) qtyout,
// sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_akhir,
// unit 
// FROM (
// select 
// id_item,
// goods_code,
// itemdesc,
// sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa,
// '0' qty_in,
// '0' qty_out,
// unit 
// from 
// (
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
// inner join masteritem mi on bpb.id_item = mi.id_item
// where bpbdate < '$fromcri' and mi.mattype = 'M' and non_aktif = 'N' and bpb.bpbno like 'M%' 
// or bpbdate < '$fromcri' and mi.mattype = 'M' and non_aktif = 'N' and bpb.bpbno like 'N%'
// group by mi.id_item, bpb.unit
// union 
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
// inner join masteritem mi on bppb.id_item = mi.id_item
// where bppbdate < '$fromcri' and mi.mattype = 'M' and non_aktif = 'N' and bppb.bppbno like 'SJ-M%'
// group by mi.id_item, bppb.unit
// ) trx
// group by id_item
// UNION
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
// inner join masteritem mi on bpb.id_item = mi.id_item
// where bpbdate >= '$fromcri' and bpbdate <= '$tocri' and mi.mattype = 'M' and non_aktif = 'N' and bpb.bpbno like 'M%'
// or 
// bpbdate >= '$fromcri' and bpbdate <= '$tocri' and mi.mattype = 'M' and non_aktif = 'N' and bpb.bpbno like 'N%'
// group by mi.id_item, bpb.unit
// UNION
// select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
// inner join masteritem mi on bppb.id_item = mi.id_item
// where bppbdate >= '$fromcri' and bppbdate <= '$tocri' and mi.mattype = 'N' and non_aktif = 'N' and bppb.bppbno like 'SJ-M%'
// group by mi.id_item, bppb.unit
// ) mutasi
// group by id_item
// having sum(qty_sa) != '0' or sum(qty_in) != '0' or sum(qty_out) != '0' or sum(qty_sa) + sum(qty_in) - sum(qty_out) != '0'
// order by kode_brg asc







//          select ms.goods_code,ms.itemname,ms.styleno,ms.kpno,ms.color,ms.size,ms.country,mutasi.id_item, mutasi.id_so_det, sum(saldo_awal) as saldo_awal, sum(penerimaan) as penerimaan, sum(pengeluaran) as pengeluaran, sum(saldo_awal) + sum(penerimaan) - sum(pengeluaran) as saldo_akhir from
// (
// select id_item , id_so_det, saldo as saldo_awal, '0' as penerimaan, '0' as pengeluaran from saldoawal_fg sa 
// where sa.periode = '$fromcri'
// union
// select id_item, id_so_det, '0' as saldo_awal, sum(qty) as penerimaan, '0' as pengeluaran from bpb where 
// bpbdate >= '$fromcri' and bpbdate <= '$tocri'
// and bpbno like 'FG%'
// group by id_item, id_so_det
// union
// select id_item, id_so_det, '0' as saldo_awal, '0' as penerimaan, sum(qty) as pengeluaran from bppb where 
// bppbdate >= '$fromcri' and bppbdate <= '$tocri'
// and bppbno like 'SJ-FG%'
// group by id_item, id_so_det
// ) 
// mutasi
// inner join masterstyle ms on mutasi.id_item = ms.id_item and mutasi.id_so_det = ms.id_so_det
// group by mutasi.id_item, mutasi.id_so_det




               
 // having sum(saldo_awal) + sum(penerimaan) - sum(pengeluaran) != '0'
        #echo $sql;
        $query = mysql_query($sql);
        $no = 1; 
        while($data = mysql_fetch_array($query))
        {
        echo "<tr>"; 
        echo "<td>$no</td>";
        echo "<td>$data[id_item]</td>";
        echo "<td>$data[kode_brg]</td>";
        echo "<td>$data[kategori]</td>";
        echo "<td>$data[nama_brg]</td>";
        echo "<td>$data[saldo_awal]</td>";
        echo "<td>$data[qtyrcv]</td>";
        echo "<td>$data[qtyout]</td>";
        echo "<td>$data[qty_akhir]</td>";
        echo "<td>$data[unit]</td>";
        echo "</tr>";    
        $no++; // menambah nilai nomor urut
        }
                // echo "<td>$data[tgl_input]</td>";
        ?>
      </tbody>
    </table>
  </div>
</div>