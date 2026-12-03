<?php
if (empty($_SESSION['username'])) {
  header("location:../../index.php");
}
if (isset($_SESSION['username'])) {
  $user = $_SESSION['username'];
} else {
  header("location:../../index.php");
}


if (isset($_GET['from'])) {
  $from = date('d M Y', strtotime($_GET['from']));
} else {
  $from = "";
}
if (isset($_GET['to'])) {
  $to = date('d M Y', strtotime($_GET['to']));
} else {
  $to = "";
}
$tipe_data = $_GET['tipe_data'];
$cbotipe = $_GET['cbotipe'];
$cbojenis = $_GET['cbojenis'];

if ($tipe_data == 'PENERIMAAN DETAIL') {
  $tipe_data_xls = 'Penerimaan_det_';
} else if ($tipe_data == 'PENGELUARAN DETAIL') {
  $tipe_data_xls = 'Pengeluaran_det_';
} else if ($tipe_data == 'MUTASI') {
  $tipe_data_xls = 'Mutasi_';
}

if ($cbotipe == 'A') {
  $cbotipefix = 'ACCESSORIES';
  $cbotipefix_xls = 'Accs';
} else {
  $cbotipefix = $cbotipe;
}

// header("Content-type: application/octet-stream");
// header("Content-Disposition: attachment; filename=Lap_$tipe_data_xls$cbojenis_xls$cbotipefix_xls.xls"); //ganti nama sesuai keperluan 
// header("Pragma: no-cache");
// header("Expires: 0");

header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=Lap_{$tipe_data_xls}{$cbojenis_xls}{$cbotipefix_xls}.xlsx");
header("Cache-Control: max-age=0");


?>
<?php
# END COPAS ADD
?>
<div class="box">
  <div class="box-header">
    <h3 class="box-title">LIST <?php echo $tipe_data; ?> - <?php echo $cbotipefix; ?> - <?php echo $cbojenis; ?></h3>
  </div>
  <div>
    Periode : <?php echo $from; ?> - <?php echo $to; ?>
  </div>
  <?php if ($tipe_data == 'PENERIMAAN DETAIL') { ?>
    <div class="box-body">
      <table border="1" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th>No</th>
            <th>Nomor BPB</th>
            <th>Tgl BPB</th>
            <th>Supplier</th>
            <th>No PO</th>
            <th>No SJ</th>
            <th>No WS</th>
            <th>Buyer</th>
            <th>Style</th>
            <th>ID Item</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Qty Rak</th>
            <th>Unit</th>
            <th>Rak</th>
          </tr>
        </thead>
        <tbody>
          <?php
          # QUERY TABLE
          $fromcri = date('Y-m-d', strtotime($from));
          $tocri = date('Y-m-d', strtotime($to));

          $sql = "(select bd.*,
          bpb.bpbdate tgl_bpb, 
          jd.kpno, 
          mi.itemdesc, 
          mi.goods_code, 
          concat(mr.kode_rak, ' ', mr.nama_rak)rak, 
          supplier,
          pono,
          invno,
          buyer,
          styleno,
          bd.bpbno_int nomor_dok
          from bpb_det bd
         inner join (select bpbno, pono, id_supplier,bpbno_int, bpbdate,invno from bpb where bpbdate >= '$fromcri' and bpbdate <= '$tocri' 
         group by bpbno) bpb on bd.bpbno = bpb.bpbno
         inner join masteritem mi on bd.id_item = mi.id_item
				 inner join (select ac.id_buyer, supplier buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
         inner join so on jd.id_so = so.id
         inner join act_costing ac on so.id_cost = ac.id
				 inner join mastersupplier mb on ac.id_buyer = mb.id_supplier
         where jd.cancel = 'N'
         group by id_cost order by id_jo asc) jd on bd.id_jo = jd.id_jo
         inner join master_rak mr on bd.id_rak_loc = mr.id
         inner join mastersupplier ms on bpb.id_supplier = ms.id_supplier 
         where bpb.bpbdate >= '$fromcri' and bpb.bpbdate <= '$tocri' and bd.tgl_mut is null)
         union all
         -- mutasi lokasi rak aksesoris = pemasukan ke rak tujuan (supplier Mutasi Lokasi), sama dengan laporan mutasi detail
         (select bd.*, bd.tgl_mut tgl_bpb, jd.kpno, mi.itemdesc, mi.goods_code, concat(mr.kode_rak, ' ', mr.nama_rak) rak, 'Mutasi Lokasi' supplier, '' pono, '' invno, jd.buyer, jd.styleno, bd.no_mut nomor_dok
         from bpb_det bd
         inner join masteritem mi on bd.id_item = mi.id_item
         inner join (select ac.id_buyer, supplier buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
         inner join so on jd.id_so = so.id
         inner join act_costing ac on so.id_cost = ac.id
         inner join mastersupplier mb on ac.id_buyer = mb.id_supplier
         where jd.cancel = 'N'
         group by id_cost order by id_jo asc) jd on bd.id_jo = jd.id_jo
         inner join master_rak mr on bd.id_rak_loc = mr.id
         where bd.cancel = 'N' and bd.tgl_mut >= '$fromcri' and bd.tgl_mut <= '$tocri')
         order by tgl_bpb asc
";

          #echo $sql;
          $query = mysql_query($sql);
          $no = 1;
          while ($data = mysql_fetch_array($query)) {
            $tgl_bpb = date('d M Y', strtotime($data[tgl_bpb]));
            echo "<tr>";
            echo "<td>$no</td>";
            echo "<td>$data[nomor_dok]</td>";
            echo "<td>$tgl_bpb</td>";
            echo "<td>$data[supplier]</td>";
            echo "<td>$data[pono]</td>";
            echo "<td>$data[invno]</td>";
            echo "<td>$data[kpno]</td>";
            echo "<td>$data[buyer]</td>";
            echo "<td>$data[styleno]</td>";
            echo "<td>$data[id_item]</td>";
            echo "<td>$data[goods_code]</td>";
            echo "<td>$data[itemdesc]</td>";
            echo "<td>$data[roll_qty]</td>";
            echo "<td>$data[unit]</td>";
            echo "<td>$data[rak]</td>";
            echo "</tr>";
            $no++; // menambah nilai nomor urut
          }
          // echo "<td>$data[tgl_input]</td>";
          ?>
        </tbody>
      </table>
    </div>
  <?php } else if ($tipe_data == 'PENGELUARAN DETAIL') { ?>

    <div class="box-body">
      <table border="1" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th>No</th>
            <th>Nomor BPB</th>
            <th>Nomor Request</th>
            <th>Tgl BPB</th>
            <th>No Inv</th>
            <th>Jenis Dok</th>
            <th>No Aju</th>
            <th>Tgl Aju</th>
            <th>No Daftar</th>
            <th>Tgl Daftar</th>
            <th>Supplier</th>
            <th>Buyer</th>
            <th>No WS</th>
            <th>No WS Aktual</th>
            <th>ID Item</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Qty Rak</th>
            <th>Unit</th>
            <th>Rak</th>
            <th>Ket</th>
            <th>Nama User</th>
            <th>Approve By</th>
            <th>Style #</th>
            <th>Jenis Trans</th>
          </tr>
        </thead>
        <tbody>
          <?php
          # QUERY TABLE
          $fromcri = date('Y-m-d', strtotime($from));
          $tocri = date('Y-m-d', strtotime($to));

          $sql = "(select bd.bppbno_int, bd.id_item, bd.roll_qty, bd.unit, bd.user,
          bppb.bppbdate tgl_bppb,
          invno,
          jenis_dok,
          no_aju,
          tanggal_aju,
          bcno,
          bcdate, 
          jd.kpno, 
          mi.itemdesc,
          mi.goods_code,
          concat(mr.kode_rak, ' ', mr.nama_rak)rak, 
          supplier, 
          idws_act,
          remark,
          bppb.bppbno_req,
          bppb.confirm_by,
          jd.styleno,
          bppb.jenis_trans,
          jd.buyer
          from bppb_det bd
          inner join (select bppbno,bppbno_int,bppbno_req, id_supplier, bppbdate, remark,invno,jenis_dok,right(nomor_aju,6) no_aju,tanggal_aju, lpad(bcno,6,'0') bcno,bcdate,if(confirm_by = '','-',confirm_by) confirm_by,jenis_trans from bppb where bppbdate >= '$fromcri' and bppbdate <= '$tocri' 
          group by bppbno) bppb on bd.bppbno = bppb.bppbno
          left join (select bppbno, idws_act from bppb_req group by bppbno) br on bppb.bppbno_req = br.bppbno
          inner join masteritem mi on bd.id_item = mi.id_item
          inner join (select mb.Supplier buyer,ac.id_buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
          inner join so on jd.id_so = so.id
          inner join act_costing ac on so.id_cost = ac.id
          inner join mastersupplier mb on ac.id_buyer = mb.id_supplier
          where jd.cancel = 'N'
          group by id_cost order by id_jo asc) jd on bd.id_jo = jd.id_jo
          inner join master_rak mr on bd.id_rak_loc = mr.id
          inner join mastersupplier ms on bppb.id_supplier = ms.id_supplier 
          where bppb.bppbdate >= '$fromcri' and bppb.bppbdate <= '$tocri')
          union all
          -- mutasi lokasi rak aksesoris = pengeluaran dari rak asal (INHOUSE, supplier Mutasi Lokasi), sama dengan laporan mutasi detail
          (select d.no_mut, d.id_item, d.roll_qty, d.unit, d.user, d.tgl_mut, '', 'INHOUSE', '', '0000-00-00', '', '0000-00-00',
          jd.kpno, mi.itemdesc, mi.goods_code, concat(ra.kode_rak, ' ', ra.nama_rak), 'Mutasi Lokasi', '', concat('Mutasi ke ', rt.kode_rak, ' ', rt.nama_rak), '', '-', jd.styleno, 'MUTASI LOKASI', jd.buyer
          from bpb_det d
          inner join bpb_det src on src.id = d.id_bpbdet and src.id_item = d.id_item and src.id_jo = d.id_jo and src.qty_mutasi > 0
          inner join masteritem mi on d.id_item = mi.id_item
         inner join (select ac.id_buyer, supplier buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
         inner join so on jd.id_so = so.id
         inner join act_costing ac on so.id_cost = ac.id
         inner join mastersupplier mb on ac.id_buyer = mb.id_supplier
         where jd.cancel = 'N'
         group by id_cost order by id_jo asc) jd on d.id_jo = jd.id_jo
          inner join master_rak ra on src.id_rak_loc = ra.id
          left join master_rak rt on d.id_rak_loc = rt.id
          where d.cancel = 'N' and d.tgl_mut >= '$fromcri' and d.tgl_mut <= '$tocri')
          order by tgl_bppb asc";


          // $sql = "select bd.*,
          // bppb.bppbdate tgl_bppb, 
          // jd.kpno, 
          // mi.itemdesc,
          // mi.goods_code,
          // concat(mr.kode_rak, ' ', mr.nama_rak)rak, 
          // supplier, 
          // idws_act,
          // remark,
          // bppb.bppbno_req 
          // from bppb_det bd
          // inner join (select bppbno,bppbno_int,bppbno_req, id_supplier, bppbdate, remark from bppb where bppbdate >= '$fromcri' and bppbdate <= '$tocri' 
          // group by bppbno) bppb on bd.bppbno = bppb.bppbno
          // left join (select bppbno, idws_act from bppb_req group by bppbno) br on bppb.bppbno_req = br.bppbno
          // inner join masteritem mi on bd.id_item = mi.id_item
          // inner join (select ac.id_buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
          // inner join so on jd.id_so = so.id
          // inner join act_costing ac on so.id_cost = ac.id
          // where jd.cancel = 'N'
          // group by id_cost order by id_jo asc) jd on bd.id_jo = jd.id_jo
          // inner join master_rak mr on bd.id_rak_loc = mr.id
          // inner join mastersupplier ms on bppb.id_supplier = ms.id_supplier 
          // where bppb.bppbdate >= '$fromcri' and bppb.bppbdate <= '$tocri'
          // order by bppb.bppbdate asc";

          # echo $sql;
          $query = mysql_query($sql);
          $no = 1;
          while ($data = mysql_fetch_array($query)) {
            $tgl_bppb = date('d M Y', strtotime($data[tgl_bppb]));
            if ($data[tanggal_aju] == '0000-00-00') {
              $tgl_aju = '-';
            }else{
              $tgl_aju = date('d M Y', strtotime($data[tanggal_aju]));
            }

            if ($data[bcdate] == '0000-00-00') {
              $tgl_daftar = '-';
            }else{
              $tgl_daftar = date('d M Y', strtotime($data[bcdate]));
            }

            
            echo "<tr>";
            echo "<td>$no</td>";
            echo "<td>$data[bppbno_int]</td>";
            echo "<td>$data[bppbno_req]</td>";
            echo "<td>$tgl_bppb</td>";
            echo "<td>$data[invno]</td>";
            echo "<td>$data[jenis_dok]</td>";
            echo "<td>$data[no_aju]</td>";
            echo "<td>$tgl_aju</td>";
            echo "<td>$data[bcno]</td>";
            echo "<td>$tgl_daftar</td>";
            echo "<td>$data[supplier]</td>";
            echo "<td>$data[buyer]</td>";
            echo "<td>$data[kpno]</td>";
            echo "<td>$data[idws_act]</td>";
            echo "<td>$data[id_item]</td>";
            echo "<td>$data[goods_code]</td>";
            echo "<td>$data[itemdesc]</td>";
            echo "<td>$data[roll_qty]</td>";
            echo "<td>$data[unit]</td>";
            echo "<td>$data[rak]</td>";
            echo "<td>$data[remark]</td>";
            echo "<td>$data[user]</td>";
            echo "<td>$data[confirm_by]</td>";
            echo "<td>$data[styleno]</td>";
            echo "<td>$data[jenis_trans]</td>";
            echo "</tr>";
            $no++; // menambah nilai nomor urut
          }
          // echo "<td>$data[tgl_input]</td>";
          ?>
        </tbody>
      </table>
    </div>
  <?php } else if ($tipe_data == 'MUTASI DETAIL') { ?>

    <div class="box-body">
      <table border="1" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th>No</th>
            <th>Lokasi</th>
            <th>ID Jo</th>
            <th>WS</th>
            <th>Style</th>
            <th>Buyer</th>
            <th>ID Item</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Unit</th>
            <th>Saldo Awal</th>
            <th>Pemasukan</th>
            <th>Pengeluaran</th>
            <th>Saldo Akhir</th>
          </tr>
        </thead>
        <tbody>
          <?php
          # QUERY TABLE
          $fromcri = date('Y-m-d', strtotime($from));
          $tocri = date('Y-m-d', strtotime($to));

          $sql = "select * from (select concat(kode_rak ,' ', nama_rak) lokasi,
          jd.id_jo,
          jd.kpno,
          jd.styleno,
          mb.supplier buyer,
          a.id_item,
          mi.goods_code,
          mi.itemdesc,
          a.unit,
          round(coalesce(sum(a.qty_awal),0),2) qty_awal,
          round(coalesce(sum(a.qty_in),0),2) qty_in,
          round(coalesce(sum(a.qty_out),0),2) qty_out,
          round(coalesce(sum(a.qty_awal),0),2) + round(coalesce(sum(a.qty_in),0),2) - round(coalesce(sum(a.qty_out),0),2) sisa from 
          (
            select sa.id_rak_loc, sa.id_item,sa.id_jo, sa.unit,
            round(coalesce(sum(sa.qty_awal),0),2) + round(coalesce(sum(sa.qty_in_awal),0),2) - round(coalesce(sum(sa.qty_out_awal),0),2) qty_awal, '0' qty_in, '0' qty_out
             from 
            (
            select bd.id_rak_loc, id_item, id_jo,unit,sum(roll_qty) qty_awal, '0' qty_in_awal, '0' qty_out_awal from bpb_det bd
            where bpbdate = '2023-02-01' and bpbno = 'saldoawal' and tgl_mut is null
            group by id_rak_loc, id_item, id_jo, unit
            union all         
            select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, sum(roll_qty) qty_in_awal, '0' qty_out_awal 
            from bpb_det bd
            inner join (select bpbno, pono, id_supplier,bpbno_int, bpbdate,invno from bpb where bpbdate >= '2023-02-01' and bpbdate < '$fromcri' 
            group by bpbno) bpb on bd.bpbno = bpb.bpbno
            where bpb.bpbdate >= '2023-02-01' and bpb.bpbdate <'$fromcri' and bd.bpbno <> 'saldoawal' and tgl_mut is null
            group by id_rak_loc, id_item, id_jo, unit 
            union all
            select id_rak_loc,id_item,id_jo,unit,sum(roll_qty) qty_awal,'0' qty_in, '0' qty_out from bpb_det where tgl_mut >= '2023-02-01' and tgl_mut <'$fromcri' group by id_rak_loc, id_item, id_jo, unit
            union all 
            select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, '0' qty_in_awal, sum(roll_qty) qty_out_awal 
            from bppb_det bd
            inner join (select bppbno,bppbdate from bppb 
            where bppbdate >= '2023-02-01' and bppbdate < '$fromcri' 
            group by bppbno) bppb on bd.bppbno = bppb.bppbno
            where bppb.bppbdate >= '2023-02-01' and bppb.bppbdate < '$fromcri' 
            group by id_rak_loc, id_item, id_jo, unit
            UNION ALL
            select id_rak_loc,id_item,id_jo,unit,qty_awal,qty_in,sum(qty_out) qty_out from (select id_rak id_rak_loc,id_item,id_jo,unit,qty_awal,qty_in,qty_out from (select id_bpbdet,id_rak_loc,id_item,id_jo,unit,'0' qty_awal,'0' qty_in, roll_qty qty_out from bpb_det where tgl_mut >= '2023-02-01' and tgl_mut < '$fromcri') a inner join 
(select id,id_rak_loc id_rak,id_item itemid, id_jo joid from bpb_det where qty_mutasi > 0) b on b.id = a.id_bpbdet and a.id_item = b.itemid and a.id_jo = b.joid) a group by id_rak_loc, id_item, id_jo, unit
            ) sa
            group by sa.id_rak_loc, sa.id_item, sa.id_jo, sa.unit
          union all
          select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, sum(roll_qty) qty_in, '0' qty_out 
          from bpb_det bd
          inner join (select bpbno, pono, id_supplier,bpbno_int, bpbdate,invno from bpb where bpbdate >= '$fromcri' and bpbdate <= '$tocri' 
          group by bpbno) bpb on bd.bpbno = bpb.bpbno
          where bpb.bpbdate >= '$fromcri' and bpb.bpbdate <= '$tocri' and bd.bpbno <> 'saldoawal' and bd.tgl_mut is null
          group by id_rak_loc, id_item, id_jo, unit
          UNION ALL
          select id_rak_loc,id_item,id_jo,unit,'0' qty_awal,sum(roll_qty) qty_in, '0' qty_out from bpb_det where tgl_mut >= '$fromcri' and tgl_mut <= '$tocri' group by id_rak_loc, id_item, id_jo, unit  
          union all
          select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, '0' qty_in, sum(roll_qty) qty_out 
          from bppb_det bd
          inner join (select bppbno,bppbdate from bppb 
          where bppbdate >= '$fromcri' and bppbdate <= '$tocri' 
          group by bppbno) bppb on bd.bppbno = bppb.bppbno
          where bppb.bppbdate >= '$fromcri' and bppb.bppbdate <= '$tocri' 
          group by id_rak_loc, id_item, id_jo, unit      
          UNION ALL
          select id_rak_loc,id_item,id_jo,unit,qty_awal,qty_in,sum(qty_out) qty_out from (select id_rak id_rak_loc,id_item,id_jo,unit,qty_awal,qty_in,qty_out from (select id_bpbdet,id_rak_loc,id_item,id_jo,unit,'0' qty_awal,'0' qty_in, roll_qty qty_out from bpb_det where tgl_mut >= '$fromcri' and tgl_mut <= '$tocri') a inner join 
(select id,id_rak_loc id_rak,id_item itemid, id_jo joid from bpb_det where qty_mutasi > 0) b on b.id = a.id_bpbdet and a.id_item = b.itemid and a.id_jo = b.joid) a group by id_rak_loc, id_item, id_jo, unit
          ) a
          inner join master_rak mr on a.id_rak_loc = mr.id
          inner join (
          select ac.id_buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
         inner join so on jd.id_so = so.id
         inner join act_costing ac on so.id_cost = ac.id
         where jd.cancel = 'N'
         group by id_cost order by id_jo asc) jd on a.id_jo = jd.id_jo
          inner join mastersupplier mb on jd.id_buyer = mb.id_supplier
          inner join masteritem mi on a.id_item = mi.id_item
          group by a.id_rak_loc, a.id_item, a.id_jo, a.unit) a where (qty_awal + qty_in) > 0 ";


// $sql = "select concat(kode_rak ,' ', nama_rak) lokasi,
//           jd.id_jo,
//           jd.kpno,
//           jd.styleno,
//           mb.supplier buyer,
//           a.id_item,
//           mi.goods_code,
//           mi.itemdesc,
//           a.unit,
//           round(coalesce(sum(a.qty_awal),0),2) qty_awal,
//           round(coalesce(sum(a.qty_in),0),2) qty_in,
//           round(coalesce(sum(a.qty_out),0),2) qty_out,
//           round(coalesce(sum(a.qty_awal),0),2) + round(coalesce(sum(a.qty_in),0),2) - round(coalesce(sum(a.qty_out),0),2) sisa from 
//           (
//             select sa.id_rak_loc, sa.id_item,sa.id_jo, sa.unit,
//             round(coalesce(sum(sa.qty_awal),0),2) + round(coalesce(sum(sa.qty_in_awal),0),2) - round(coalesce(sum(sa.qty_out_awal),0),2) qty_awal, '0' qty_in, '0' qty_out
//              from 
//             (
//             select bd.id_rak_loc, id_item, id_jo,unit,sum(roll_qty) qty_awal, '0' qty_in_awal, sum(qty_mutasi) qty_out_awal from bpb_det bd
//             where bpbdate = '2023-02-01' and bpbno = 'saldoawal'
//             group by id_rak_loc, id_item, id_jo, unit
//             union         
//             select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, sum(roll_qty) qty_in_awal, sum(qty_mutasi) qty_out_awal 
//             from bpb_det bd
//             inner join (select bpbno, pono, id_supplier,bpbno_int, bpbdate,invno from bpb where bpbdate >= '2023-02-01' and bpbdate < '$fromcri' 
//             group by bpbno) bpb on bd.bpbno = bpb.bpbno
//             where bpb.bpbdate >= '2023-02-01' and bpb.bpbdate <'$fromcri' and bd.bpbno <> 'saldoawal'
//             group by id_rak_loc, id_item, id_jo, unit 
//             union
//             select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, '0' qty_in_awal, sum(roll_qty) qty_out_awal 
//             from bppb_det bd
//             inner join (select bppbno,bppbdate from bppb 
//             where bppbdate >= '2023-02-01' and bppbdate < '$fromcri' 
//             group by bppbno) bppb on bd.bppbno = bppb.bppbno
//             where bppb.bppbdate >= '2023-02-01' and bppb.bppbdate < '$fromcri' 
//             group by id_rak_loc, id_item, id_jo, unit
//             ) sa
//             group by sa.id_rak_loc, sa.id_item, sa.id_jo, sa.unit
//           union
//           select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, sum(roll_qty) qty_in, sum(qty_mutasi) qty_out 
//           from bpb_det bd
//           inner join (select bpbno, pono, id_supplier,bpbno_int, bpbdate,invno from bpb where bpbdate >= '$fromcri' and bpbdate <= '$tocri' 
//           group by bpbno) bpb on bd.bpbno = bpb.bpbno
//           where bpb.bpbdate >= '$fromcri' and bpb.bpbdate <= '$tocri' and bd.bpbno <> 'saldoawal'
//           group by id_rak_loc, id_item, id_jo, unit
//           union
//           select bd.id_rak_loc, id_item, id_jo,unit,'0' qty_awal, '0' qty_in, sum(roll_qty) qty_out 
//           from bppb_det bd
//           inner join (select bppbno,bppbdate from bppb 
//           where bppbdate >= '$fromcri' and bppbdate <= '$tocri' 
//           group by bppbno) bppb on bd.bppbno = bppb.bppbno
//           where bppb.bppbdate >= '$fromcri' and bppb.bppbdate <= '$tocri' 
//           group by id_rak_loc, id_item, id_jo, unit           
//           ) a
//           inner join master_rak mr on a.id_rak_loc = mr.id
//           inner join (
//           select ac.id_buyer,ac.styleno,jd.id_jo, ac.kpno from jo_det jd
//          inner join so on jd.id_so = so.id
//          inner join act_costing ac on so.id_cost = ac.id
//          where jd.cancel = 'N'
//          group by id_cost order by id_jo asc) jd on a.id_jo = jd.id_jo
//           inner join mastersupplier mb on jd.id_buyer = mb.id_supplier
//           inner join masteritem mi on a.id_item = mi.id_item
//           group by a.id_rak_loc, a.id_item, a.id_jo, a.unit";

          // echo $sql;
          $query = mysql_query($sql);
          $no = 1;
          while ($data = mysql_fetch_array($query)) {
            $tgl_bppb = date('d M Y', strtotime($data[tgl_bppb]));
            echo "<tr>";
            echo "<td>$no</td>";
            echo "<td>$data[lokasi]</td>";
            echo "<td>$data[id_jo]</td>";
            echo "<td>$data[kpno]</td>";
            echo "<td>$data[styleno]</td>";
            echo "<td>$data[buyer]</td>";
            echo "<td>$data[id_item]</td>";
            echo "<td>$data[goods_code]</td>";
            echo "<td>$data[itemdesc]</td>";
            echo "<td>$data[unit]</td>";
            echo "<td>$data[qty_awal]</td>";
            echo "<td>$data[qty_in]</td>";
            echo "<td>$data[qty_out]</td>";
            echo "<td>$data[sisa]</td>";
            echo "</tr>";
            $no++; // menambah nilai nomor urut
          }
          // echo "<td>$data[tgl_input]</td>";
          ?>
        </tbody>
      </table>
    </div>
  <?php } ?>
</div>