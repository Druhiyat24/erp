<?php
// Query Laporan Mutasi Barang Jadi Stok (mod=788, rptid=brgjadistok), sama dengan laporan Mutasi Detail di NDS
// (laporan-fg-stock, FGStokLaporanController::repMutasiBaseQuery), dibaca langsung dari database laravel_nds.
// Sumber: fg_stok_bpb, fg_stok_bpb_scan, fg_stok_bppb dan fg_stok_penerimaan_packing. Dijumlah per
// id_so_det + grade + lokasi + no carton seperti di NDS, baru digabung ke master_sb_ws untuk kolom WS, style,
// product, color dan size. Dipakai tampil_mutasi_brgjadistok.php (Save To Excel) dan ajax_mutasi_brgjadistok.php (tabel).
// $tglf dan $tglt harus sudah berformat Y-m-d.
if (!function_exists('sql_mutasi_brgjadistok'))
{
	function sql_mutasi_brgjadistok($tglf, $tglt)
	{
		return "select r.id_so_det, m.ws, m.styleno, m.product_group, m.product_item, m.color, m.size,
				r.qty_awal, r.qty_in, r.qty_out, r.qty_awal + r.qty_in - r.qty_out saldo_akhir,
				m.buyer, ms.urutan, m.dest
			from (
				select id_so_det,
					sum(qty_awal) qty_awal, sum(qty_in) qty_in, sum(qty_out) qty_out
				from (
					select id_so_det, sum(qty) qty_awal, 0 qty_in, 0 qty_out
					from laravel_nds.fg_stok_bpb
					where tgl_terima < '$tglf' AND sumber_pemasukan != 'MUTASI INTERNAL'
					group by id_so_det
					union all
					select id_so_det, sum(qty), 0, 0
					from laravel_nds.fg_stok_bpb_scan
					where tgl_terima < '$tglf' AND sumber_pemasukan != 'MUTASI INTERNAL'
					group by id_so_det
					union all
					select id_so_det, -sum(qty_out), 0, 0
					from laravel_nds.fg_stok_bppb
					where tgl_pengeluaran < '$tglf' AND tujuan != 'MUTASI INTERNAL'
					group by id_so_det
					union all
					select fg.so_det_id, sum(fg.qty), 0, 0
					from laravel_nds.fg_stok_penerimaan_packing fg
					left join laravel_nds.packing_out_gudang_stok po on po.id = fg.packing_out_gudang_stok_id
					where fg.created_at < '$tglf 00:00:00' AND fg.sumber_pemasukan != 'MUTASI INTERNAL'
					group by fg.so_det_id
					union all
					select id_so_det, 0, sum(qty), 0
					from laravel_nds.fg_stok_bpb
					where tgl_terima between '$tglf' and '$tglt' AND sumber_pemasukan != 'MUTASI INTERNAL'
					group by id_so_det
					union all
					select id_so_det, 0, sum(qty), 0
					from laravel_nds.fg_stok_bpb_scan
					where tgl_terima between '$tglf' and '$tglt' AND sumber_pemasukan != 'MUTASI INTERNAL'
					group by id_so_det
					union all
					select id_so_det, 0, 0, sum(qty_out)
					from laravel_nds.fg_stok_bppb
					where tgl_pengeluaran between '$tglf' and '$tglt' AND tujuan != 'MUTASI INTERNAL'
					group by id_so_det
					union all
					select fg.so_det_id, 0, sum(fg.qty), 0
					from laravel_nds.fg_stok_penerimaan_packing fg
					left join laravel_nds.packing_out_gudang_stok po on po.id = fg.packing_out_gudang_stok_id
					where fg.created_at between '$tglf 00:00:00' and '$tglt 23:59:59' AND fg.sumber_pemasukan != 'MUTASI INTERNAL'
					group by fg.so_det_id
				) mt
				group by id_so_det
			) r
			left join laravel_nds.master_sb_ws m on m.id_so_det = r.id_so_det
			left join laravel_nds.master_size_new ms on ms.size = m.size";
	}

	// Urutan sama dengan NDS (buyer, color, urutan size). Kunci baris ditaruh di belakang supaya urutannya tetap,
	// kalau tidak baris dengan buyer/color/size sama bisa dobel atau hilang saat pindah halaman.
	function order_mutasi_brgjadistok()
	{
		return "order by a.buyer, a.color, a.urutan, a.id_so_det";
	}
}
