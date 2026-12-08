<?php
// Query Laporan Mutasi Sparepart (mod=7778): saldo awal dari saldoawal_gd periode 2022-01-01 ditambah transaksi
// bpb N% / bppb SJ-N% sebelum $fromcri, lalu penerimaan & pengeluaran $fromcri s/d $tocri, item kategori
// 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES'. Dipakai lap_mut_sparepart_new.php (tabel di layar) dan
// export_mutasi_sparepart_xlsx.php (Export excel) supaya isi keduanya selalu sama. Tanggal format Y-m-d.
if (!function_exists('sql_mutasi_sparepart'))
{
	function sql_mutasi_sparepart($fromcri, $tocri)
	{
		return "
SELECT 
id_item,
goods_code kode_brg,
itemdesc nama_brg,
sum(qty_sa)  saldo_awal,
sum(qty_in) qtyrcv,
sum(qty_out) qtyout,
sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_akhir,
unit 
FROM (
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
select id_item, kd_barang goods_code, mi.itemdesc, qty qty_sa, '0' qty_in, '0' qty_out, unit   from saldoawal_gd a
inner join masteritem mi on a.kd_barang = mi.goods_code
inner join mapping_category mc on mi.n_code_category = mc.n_id
where periode = '2022-01-01' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N'
union 
select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
inner join masteritem mi on bpb.id_item = mi.id_item
inner join mapping_category mc on mi.n_code_category = mc.n_id
where bpbdate >= '2022-01-01' and bpbdate < '$fromcri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bpb.bpbno like 'N%'
group by mi.id_item, bpb.unit 
union 
select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
inner join masteritem mi on bppb.id_item = mi.id_item
inner join mapping_category mc on mi.n_code_category = mc.n_id
where bppbdate >= '2022-01-01' and bppbdate < '$fromcri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
group by mi.id_item, bppb.unit
) trx
group by id_item, unit
UNION
select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,sum(bpb.qty) qty_in,'0' qty_out, bpb.unit from bpb 
inner join masteritem mi on bpb.id_item = mi.id_item
inner join mapping_category mc on mi.n_code_category = mc.n_id
where bpbdate >= '$fromcri' and bpbdate <= '$tocri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bpb.bpbno like 'N%'
group by mi.id_item, bpb.unit 
UNION
select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa,'0' qty_in,sum(bppb.qty) qty_out, bppb.unit from bppb 
inner join masteritem mi on bppb.id_item = mi.id_item
inner join mapping_category mc on mi.n_code_category = mc.n_id
where bppbdate >= '$fromcri' and bppbdate <= '$tocri' and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
group by mi.id_item, bppb.unit
) mutasi
group by id_item, unit
having sum(qty_sa) != '0' or sum(qty_in) != '0' or sum(qty_out) != '0' or sum(qty_sa) + sum(qty_in) - sum(qty_out) != '0'
order by kode_brg asc
";
	}

	// Qty kolom double: hasil SUM bisa 10.399999999999999, dibulatkan 4 desimal (data asli maks 3 desimal)
	function angka_mutasi_sparepart($v)
	{
		$s = sprintf('%.4F', round((float) $v, 4));
		$s = rtrim(rtrim($s, '0'), '.');
		return ($s === '-0' || $s === '') ? '0' : $s;
	}
}
