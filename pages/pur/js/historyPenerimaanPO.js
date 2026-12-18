// History Penerimaan Barang per PO (popup di List PO)
var hpData = null;

function hpEsc(s) {
  return String(s === null || s === undefined ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function hpNum(n) {
  var v = Math.round((parseFloat(n) || 0) * 100) / 100;
  var parts = v.toFixed(2).split('.');
  parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  return parts[1] == '00' ? parts[0] : parts.join('.');
}

function historyPenerimaan(id, is_po) {
  hpData = null;
  $('#hpTitlePo').html('');
  $('#bodyHistoryPenerimaan').html('<div class="hp-loading"><i class="fa fa-spinner fa-spin fa-2x"></i><div>Memuat history penerimaan...</div></div>');
  $('#modalHistoryPenerimaan').modal('show');
  $.ajax({
    url: 'webservices/getHistoryPenerimaanPO.php',
    type: 'GET',
    dataType: 'json',
    data: { id: id, is_po: is_po },
    success: function (res) {
      if (!res || res.status != 'ok') {
        var cls = res && res.status == 'error' ? 'alert-danger' : 'alert-info';
        var msg = res && res.message ? res.message : 'Data tidak ditemukan.';
        $('#bodyHistoryPenerimaan').html('<div class="alert ' + cls + '" style="margin:0"><i class="fa fa-info-circle"></i> ' + hpEsc(msg) + '</div>');
        return;
      }
      hpData = res;
      hpRender();
    },
    error: function () {
      $('#bodyHistoryPenerimaan').html('<div class="alert alert-danger" style="margin:0"><i class="fa fa-warning"></i> Gagal mengambil data history penerimaan.</div>');
    }
  });
}

function hpUniq(rows, key) {
  var seen = {}, out = [];
  for (var i = 0; i < rows.length; i++) {
    var v = rows[i][key];
    if (v !== '' && !seen[v]) { seen[v] = 1; out.push(v); }
  }
  return out.sort();
}

function hpOptions(list, label) {
  var h = '<option value="">' + label + '</option>';
  for (var i = 0; i < list.length; i++) { h += '<option value="' + hpEsc(list[i]) + '">' + hpEsc(list[i]) + '</option>'; }
  return h;
}

function hpRender() {
  var d = hpData;

  // Judul: no PO, supplier, tgl PO
  var t = '';
  for (var i = 0; i < d.po.length; i++) {
    t += '<span class="label label-primary hp-po">' + hpEsc(d.po[i].pono) + '</span> ';
  }
  if (d.po.length) {
    t += '<small class="hp-sub"><i class="fa fa-building-o"></i> ' + hpEsc(d.po[0].supplier) +
         ' &nbsp; <i class="fa fa-calendar"></i> ' + hpEsc(d.po[0].podate) + '</small>';
  }
  $('#hpTitlePo').html(t);

  // Ringkasan per satuan
  var s = '';
  for (var j = 0; j < d.summary.length; j++) {
    var r = d.summary[j];
    var sisa = r.qty_po - r.qty_good;
    var pct = r.qty_po > 0 ? Math.min(100, r.qty_good / r.qty_po * 100) : 0;
    var pctRej = r.qty_po > 0 ? Math.min(100 - pct, r.qty_reject / r.qty_po * 100) : 0;
    s += '<div class="hp-sum">' +
      '<div class="hp-sum-unit">' + hpEsc(r.unit || '-') + '</div>' +
      '<div class="hp-cards">' +
        '<div class="hp-card"><span>Qty PO</span><b>' + hpNum(r.qty_po) + '</b></div>' +
        '<div class="hp-card hp-blue"><span>Qty Diterima</span><b>' + hpNum(r.qty_bpb) + '</b></div>' +
        '<div class="hp-card hp-green"><span>Good</span><b>' + hpNum(r.qty_good) + '</b></div>' +
        '<div class="hp-card hp-red"><span>Reject</span><b>' + hpNum(r.qty_reject) + '</b></div>' +
        '<div class="hp-card ' + (sisa > 0 ? 'hp-orange' : 'hp-green') + '"><span>Saldo Akhir (PO - Good)</span><b>' + hpNum(sisa) + '</b></div>' +
      '</div>' +
      '<div class="progress hp-progress" title="Good ' + pct.toFixed(1) + '% dari Qty PO">' +
        '<div class="progress-bar hp-bar-good" style="width:' + pct + '%"></div>' +
        '<div class="progress-bar hp-bar-reject" style="width:' + pctRej + '%"></div>' +
      '</div>' +
      '<div class="hp-pct">' + pct.toFixed(1) + '% good dari Qty PO</div>' +
    '</div>';
  }

  // Filter
  var f =
    '<div class="hp-filter">' +
      '<div class="input-group input-group-sm hp-f-search"><span class="input-group-addon"><i class="fa fa-search"></i></span>' +
        '<input type="text" id="hpSearch" class="form-control" placeholder="Cari No BPB / item / kode / SJ / lot / BC..."></div>' +
      '<input type="date" id="hpFrom" class="form-control input-sm" title="Tgl BPB dari">' +
      '<span class="hp-sep">s/d</span>' +
      '<input type="date" id="hpTo" class="form-control input-sm" title="Tgl BPB sampai">' +
      '<select id="hpWs" class="form-control input-sm">' + hpOptions(hpUniq(d.rows, 'kpno'), 'Semua WS') + '</select>' +
      '<select id="hpItem" class="form-control input-sm">' + hpOptions(hpUniq(d.rows, 'itemdesc'), 'Semua Item') + '</select>' +
      '<select id="hpStatus" class="form-control input-sm">' +
        '<option value="">Semua (Good &amp; Reject)</option><option value="R">Ada Reject</option><option value="G">Tanpa Reject</option>' +
      '</select>' +
      '<button type="button" class="btn btn-default btn-sm" onclick="hpReset()"><i class="fa fa-refresh"></i> Reset</button>' +
      '<button type="button" class="btn btn-success btn-sm" onclick="hpExportExcel()" title="Export baris yang tampil (sesuai filter)"><i class="fa fa-file-excel-o"></i> Export Excel</button>' +
    '</div>';

  var tbl =
    '<div class="hp-table-wrap"><table class="table table-condensed table-hover hp-table">' +
      '<thead><tr>' +
        '<th>No</th><th>No BPB</th><th>Tgl BPB</th><th>WS #</th><th>Kode</th><th>Item</th>' +
        '<th class="text-right">Qty</th><th class="text-right">Good</th><th class="text-right">Reject</th>' +
        '<th>Sat</th><th>No SJ / Inv</th><th>Lot</th><th>Dok BC</th><th>Input By</th>' +
      '</tr></thead>' +
      '<tbody id="hpBody"></tbody>' +
      '<tfoot id="hpFoot"></tfoot>' +
    '</table></div>';

  // Rekap per item (visual)
  var rk =
    '<div class="hp-filter">' +
      '<div class="btn-group btn-group-sm" id="hpRkMode">' +
        '<button type="button" class="btn btn-primary" data-mode="item">Per Item</button>' +
        '<button type="button" class="btn btn-default" data-mode="ws">Per WS + Item</button>' +
      '</div>' +
      '<div class="input-group input-group-sm hp-f-search"><span class="input-group-addon"><i class="fa fa-search"></i></span>' +
        '<input type="text" id="hpRkSearch" class="form-control" placeholder="Cari item / kode / WS..."></div>' +
      '<select id="hpRkSort" class="form-control input-sm">' +
        '<option value="saldo">Urut: Saldo akhir terbesar</option>' +
        '<option value="pct">Urut: % terpenuhi terkecil</option>' +
        '<option value="reject">Urut: Reject terbesar</option>' +
        '<option value="name">Urut: Nama item</option>' +
      '</select>' +
      '<button type="button" class="btn btn-success btn-sm" onclick="hpExportExcel()" title="Export rekap + detail ke Excel"><i class="fa fa-file-excel-o"></i> Export Excel</button>' +
      '<span class="hp-legend">' +
        '<span><i class="hp-sw hp-sw-good"></i>Good</span>' +
        '<span><i class="hp-sw hp-sw-reject"></i>Reject</span>' +
        '<span><i class="hp-sw hp-sw-saldo"></i>Saldo akhir</span>' +
      '</span>' +
    '</div>' +
    '<div class="hp-table-wrap"><table class="table table-condensed hp-table hp-rk">' +
      '<thead id="hpRkHead"></thead><tbody id="hpRkBody"></tbody><tfoot id="hpRkFoot"></tfoot>' +
    '</table></div>';

  var tabs =
    '<ul class="nav nav-tabs hp-tabs">' +
      '<li class="active"><a href="javascript:void(0)" data-pane="hpPaneRk"><i class="fa fa-bar-chart"></i> Rekap per Item</a></li>' +
      '<li><a href="javascript:void(0)" data-pane="hpPaneDt"><i class="fa fa-list"></i> Detail BPB</a></li>' +
    '</ul>' +
    '<div class="hp-pane" id="hpPaneRk">' + rk + '</div>' +
    '<div class="hp-pane" id="hpPaneDt" style="display:none">' + f + '<div class="hp-count" id="hpCount"></div>' + tbl + '</div>';

  $('#bodyHistoryPenerimaan').html(s + tabs);
  $('#hpSearch').on('keyup', hpFilter);
  $('#hpFrom, #hpTo, #hpWs, #hpItem, #hpStatus').on('change', hpFilter);
  $('.hp-tabs a').on('click', function () {
    $('.hp-tabs li').removeClass('active');
    $(this).parent().addClass('active');
    $('.hp-pane').hide();
    $('#' + $(this).attr('data-pane')).show();
  });
  $('#hpRkMode button').on('click', function () {
    $('#hpRkMode button').removeClass('btn-primary').addClass('btn-default');
    $(this).removeClass('btn-default').addClass('btn-primary');
    hpRekap();
  });
  $('#hpRkSearch').on('keyup', hpRekap);
  $('#hpRkSort').on('change', hpRekap);
  hpFilter();
  hpRekap();
}

function hpRekapMode() {
  return $('#hpRkMode .btn-primary').attr('data-mode') || 'item';
}

// Gabung baris PO per item (atau per WS + item), lalu filter & urut
function hpRekapRows() {
  var mode = hpRekapMode();
  var q = $.trim($('#hpRkSearch').val() || '').toLowerCase();
  var map = {}, out = [];
  for (var i = 0; i < hpData.items.length; i++) {
    var it = hpData.items[i];
    var k = (mode == 'ws' ? it.kpno + '#' : '') + it.key;
    if (!map[k]) {
      map[k] = { kpno: mode == 'ws' ? it.kpno : '', ws_list: {}, goods_code: it.goods_code, itemdesc: it.itemdesc, unit: it.unit,
                 qty_po: 0, qty_bpb: 0, qty_good: 0, qty_reject: 0 };
      out.push(map[k]);
    }
    var g = map[k];
    if (it.kpno) { g.ws_list[it.kpno] = 1; }
    g.qty_po += it.qty_po; g.qty_bpb += it.qty_bpb; g.qty_good += it.qty_good; g.qty_reject += it.qty_reject;
  }
  var res = [];
  for (var j = 0; j < out.length; j++) {
    var r = out[j];
    r.saldo = r.qty_po - r.qty_good;
    r.pct = r.qty_po > 0 ? r.qty_good / r.qty_po * 100 : (r.qty_good > 0 ? 100 : 0);
    r.ws_names = [];
    for (var w in r.ws_list) { if (r.ws_list.hasOwnProperty(w)) { r.ws_names.push(w); } }
    if (q) {
      var hay = (r.itemdesc + ' ' + r.goods_code + ' ' + r.kpno + ' ' + r.ws_names.join(' ')).toLowerCase();
      if (hay.indexOf(q) < 0) { continue; }
    }
    res.push(r);
  }
  var sort = $('#hpRkSort').val() || 'saldo';
  res.sort(function (a, b) {
    if (sort == 'pct') { return a.pct - b.pct; }
    if (sort == 'reject') { return b.qty_reject - a.qty_reject; }
    if (sort == 'name') { return (a.itemdesc + a.kpno) < (b.itemdesc + b.kpno) ? -1 : 1; }
    return b.saldo - a.saldo;
  });
  return res;
}

function hpRekap() {
  if (!hpData) { return; }
  var mode = hpRekapMode();
  var list = hpRekapRows();

  $('#hpRkHead').html('<tr>' + (mode == 'ws' ? '<th>WS #</th>' : '') +
    '<th>Item</th><th style="width:26%">Pemenuhan PO (good)</th>' +
    '<th class="text-right">Qty PO</th><th class="text-right">Total Terima</th><th class="text-right">Total Good</th>' +
    '<th class="text-right">Total Reject</th><th class="text-right">Saldo Akhir</th><th>Sat</th></tr>');

  var html = '', tot = {};
  for (var i = 0; i < list.length; i++) {
    var r = list[i];
    if (!tot[r.unit]) { tot[r.unit] = { po: 0, bpb: 0, good: 0, reject: 0 }; }
    tot[r.unit].po += r.qty_po; tot[r.unit].bpb += r.qty_bpb; tot[r.unit].good += r.qty_good; tot[r.unit].reject += r.qty_reject;

    // Skala per baris: panjang penuh = qty PO (atau qty terima kalau lebih besar)
    var scale = Math.max(r.qty_po, r.qty_bpb) || 1;
    var wGood = r.qty_good / scale * 100, wRej = r.qty_reject / scale * 100;
    var over = r.qty_bpb > r.qty_po && r.qty_po > 0;
    var tip = r.itemdesc + (r.kpno ? ' (' + r.kpno + ')' : '') +
      '\nQty PO: ' + hpNum(r.qty_po) + '\nTotal terima: ' + hpNum(r.qty_bpb) + '\nTotal good: ' + hpNum(r.qty_good) +
      '\nTotal reject: ' + hpNum(r.qty_reject) + '\nSaldo akhir: ' + hpNum(r.saldo) + '\nTerpenuhi (good): ' + r.pct.toFixed(1) + '%' +
      (mode == 'item' && r.ws_names.length ? '\nWS: ' + r.ws_names.join(', ') : '');
    var wsInfo = mode == 'item' && r.ws_names.length > 1 ? '<div class="hp-mini">' + r.ws_names.length + ' WS</div>' : '';

    html += '<tr title="' + hpEsc(tip) + '">' +
      (mode == 'ws' ? '<td class="hp-nowrap">' + (hpEsc(r.kpno) || '<span class="text-muted">-</span>') + '</td>' : '') +
      '<td><div class="hp-item">' + hpEsc(r.itemdesc || '-') + '</div>' +
        (r.goods_code ? '<div class="hp-mini">' + hpEsc(r.goods_code) + '</div>' : '') + wsInfo + '</td>' +
      '<td><div class="hp-bar">' +
          (wGood > 0 ? '<i class="hp-seg hp-seg-good" style="width:' + wGood + '%"></i>' : '') +
          (wRej > 0 ? '<i class="hp-seg hp-seg-reject" style="width:' + wRej + '%"></i>' : '') +
        '</div>' +
        '<div class="hp-mini">' + r.pct.toFixed(1) + '% good' + (over ? ' &middot; <b>lebih ' + hpNum(r.qty_bpb - r.qty_po) + '</b>' : '') + '</div></td>' +
      '<td class="text-right">' + hpNum(r.qty_po) + '</td>' +
      '<td class="text-right">' + hpNum(r.qty_bpb) + '</td>' +
      '<td class="text-right hp-good">' + hpNum(r.qty_good) + '</td>' +
      '<td class="text-right ' + (r.qty_reject > 0 ? 'hp-reject' : 'text-muted') + '">' + hpNum(r.qty_reject) + '</td>' +
      '<td class="text-right ' + (r.saldo > 0 ? 'hp-saldo' : 'hp-good') + '">' + hpNum(r.saldo) + '</td>' +
      '<td>' + hpEsc(r.unit) + '</td>' +
    '</tr>';
  }
  if (!list.length) {
    html = '<tr><td colspan="' + (mode == 'ws' ? 9 : 8) + '" class="text-center text-muted hp-empty">' +
      (hpData.items.length ? 'Tidak ada item yang cocok.' : 'Tidak ada item PO.') + '</td></tr>';
  }
  $('#hpRkBody').html(html);

  var foot = '';
  for (var u in tot) {
    if (!tot.hasOwnProperty(u)) { continue; }
    var t = tot[u];
    foot += '<tr><td colspan="' + (mode == 'ws' ? 3 : 2) + '" class="text-right">Total' + (u ? ' (' + hpEsc(u) + ')' : '') + '</td>' +
      '<td class="text-right">' + hpNum(t.po) + '</td><td class="text-right">' + hpNum(t.bpb) + '</td>' +
      '<td class="text-right hp-good">' + hpNum(t.good) + '</td>' +
      '<td class="text-right ' + (t.reject > 0 ? 'hp-reject' : '') + '">' + hpNum(t.reject) + '</td>' +
      '<td class="text-right">' + hpNum(t.po - t.good) + '</td><td>' + hpEsc(u) + '</td></tr>';
  }
  $('#hpRkFoot').html(foot);
}

function hpReset() {
  $('#hpSearch, #hpFrom, #hpTo, #hpWs, #hpItem, #hpStatus').val('');
  hpFilter();
}

// Baris yang lolos filter (dipakai tabel dan export Excel)
function hpFilteredRows() {
  var q = $.trim($('#hpSearch').val() || '').toLowerCase();
  var from = $('#hpFrom').val(), to = $('#hpTo').val();
  var ws = $('#hpWs').val(), item = $('#hpItem').val(), st = $('#hpStatus').val();
  var out = [];
  for (var i = 0; i < hpData.rows.length; i++) {
    var r = hpData.rows[i];
    if (from && r.bpbdate < from) { continue; }
    if (to && r.bpbdate > to) { continue; }
    if (ws && r.kpno != ws) { continue; }
    if (item && r.itemdesc != item) { continue; }
    if (st == 'R' && !(r.qty_reject > 0)) { continue; }
    if (st == 'G' && r.qty_reject > 0) { continue; }
    if (q) {
      var hay = (r.bpbno + ' ' + r.itemdesc + ' ' + r.goods_code + ' ' + r.invno + ' ' + r.lotno + ' ' + r.dok_bc + ' ' + r.kpno + ' ' + r.username).toLowerCase();
      if (hay.indexOf(q) < 0) { continue; }
    }
    out.push(r);
  }
  return out;
}

function hpFilter() {
  if (!hpData) { return; }
  var list = hpFilteredRows();
  var html = '', no = 0, tot = {}, lastBpb = null;
  for (var i = 0; i < list.length; i++) {
    var r = list[i];
    no++;
    if (!tot[r.unit]) { tot[r.unit] = { qty: 0, good: 0, reject: 0 }; }
    tot[r.unit].qty += r.qty; tot[r.unit].good += r.qty_good; tot[r.unit].reject += r.qty_reject;
    var newBpb = r.bpbno != lastBpb;
    lastBpb = r.bpbno;
    html += '<tr class="' + (newBpb && no > 1 ? 'hp-newbpb' : '') + '">' +
      '<td class="text-muted">' + no + '</td>' +
      '<td class="hp-nowrap">' + (newBpb ? '<b>' + hpEsc(r.bpbno) + '</b>' : '<span class="text-muted">' + hpEsc(r.bpbno) + '</span>') + '</td>' +
      '<td class="hp-nowrap">' + hpEsc(r.bpbdate) + '</td>' +
      '<td class="hp-nowrap">' + hpEsc(r.kpno) + '</td>' +
      '<td>' + hpEsc(r.goods_code) + '</td>' +
      '<td>' + hpEsc(r.itemdesc) + '</td>' +
      '<td class="text-right">' + hpNum(r.qty) + '</td>' +
      '<td class="text-right hp-good">' + hpNum(r.qty_good) + '</td>' +
      '<td class="text-right ' + (r.qty_reject > 0 ? 'hp-reject' : 'text-muted') + '">' + hpNum(r.qty_reject) + '</td>' +
      '<td>' + hpEsc(r.unit) + '</td>' +
      '<td class="hp-nowrap">' + hpEsc(r.invno) + '</td>' +
      '<td>' + hpEsc(r.lotno) + '</td>' +
      '<td class="hp-nowrap">' + hpEsc(r.dok_bc) + '</td>' +
      '<td>' + hpEsc(r.username) + '</td>' +
    '</tr>';
  }
  if (no == 0) {
    html = '<tr><td colspan="14" class="text-center text-muted hp-empty">' +
      (hpData.rows.length ? 'Tidak ada data yang cocok dengan filter.' : 'Belum ada penerimaan barang untuk PO ini.') + '</td></tr>';
  }
  $('#hpBody').html(html);

  var foot = '';
  for (var u in tot) {
    if (!tot.hasOwnProperty(u)) { continue; }
    foot += '<tr><td colspan="6" class="text-right">Total' + (u ? ' (' + hpEsc(u) + ')' : '') + '</td>' +
      '<td class="text-right">' + hpNum(tot[u].qty) + '</td>' +
      '<td class="text-right hp-good">' + hpNum(tot[u].good) + '</td>' +
      '<td class="text-right ' + (tot[u].reject > 0 ? 'hp-reject' : '') + '">' + hpNum(tot[u].reject) + '</td>' +
      '<td colspan="5"></td></tr>';
  }
  $('#hpFoot').html(foot);

  var bpbSet = {}, nBpb = 0;
  for (var k = 0; k < hpData.rows.length; k++) { // jumlah dokumen BPB unik keseluruhan
    if (!bpbSet[hpData.rows[k].bpbno]) { bpbSet[hpData.rows[k].bpbno] = 1; nBpb++; }
  }
  $('#hpCount').html('Menampilkan <b>' + no + '</b> dari ' + hpData.rows.length + ' baris &middot; ' + nBpb + ' dokumen BPB');
}

// Export baris yang sedang tampil (sesuai filter) ke Excel (.xls)
function hpExportExcel() {
  if (!hpData) { return; }
  var list = hpFilteredRows();
  var T = ' style="mso-number-format:\'\\@\'"';               // sel teks
  // Sel angka ditandai data-n lalu diberi x:num di akhir, supaya Excel membaca angka
  // dengan benar di setting regional mana pun (Indonesia pakai koma sebagai desimal)
  var N = ' data-n="1" style="mso-number-format:\'#,##0.00\'" align="right"'; // sel qty
  var P = ' data-n="1" style="mso-number-format:\'0.0\'" align="right"';      // sel persen
  var B = ' style="background:#d9e1f2;font-weight:bold;border:.5pt solid #999"';

  var pono = [];
  for (var i = 0; i < hpData.po.length; i++) { pono.push(hpData.po[i].pono); }
  var po0 = hpData.po[0] || {};

  // Keterangan filter yang dipakai
  var f = [];
  var q = $.trim($('#hpSearch').val() || '');
  if (q) { f.push('Cari: ' + q); }
  if ($('#hpFrom').val() || $('#hpTo').val()) { f.push('Tgl BPB: ' + ($('#hpFrom').val() || '...') + ' s/d ' + ($('#hpTo').val() || '...')); }
  if ($('#hpWs').val()) { f.push('WS: ' + $('#hpWs').val()); }
  if ($('#hpItem').val()) { f.push('Item: ' + $('#hpItem').val()); }
  if ($('#hpStatus').val()) { f.push($('#hpStatus option:selected').text()); }

  var h = '<table border="0">' +
    '<tr><td colspan="14" style="font-size:14pt;font-weight:bold">HISTORY PENERIMAAN BARANG</td></tr>' +
    '<tr><td>No PO</td><td colspan="13"' + T + '>' + hpEsc(pono.join(', ')) + '</td></tr>' +
    '<tr><td>Supplier</td><td colspan="13"' + T + '>' + hpEsc(po0.supplier) + '</td></tr>' +
    '<tr><td>Tgl PO</td><td colspan="13"' + T + '>' + hpEsc(po0.podate) + '</td></tr>' +
    '<tr><td>Filter</td><td colspan="13"' + T + '>' + hpEsc(f.length ? f.join(' | ') : 'Semua data') + '</td></tr>' +
    '<tr><td colspan="14"></td></tr>';

  // Ringkasan PO (keseluruhan, tidak ikut filter)
  h += '<tr><td colspan="14" style="font-weight:bold">Ringkasan PO</td></tr>' +
    '<tr><td' + B + '>Satuan</td><td' + B + '>Qty PO</td><td' + B + '>Qty Diterima</td><td' + B + '>Good</td><td' + B + '>Reject</td><td' + B + '>Saldo Akhir (PO - Good)</td></tr>';
  for (var s = 0; s < hpData.summary.length; s++) {
    var r = hpData.summary[s];
    h += '<tr><td' + T + '>' + hpEsc(r.unit) + '</td><td' + N + '>' + r.qty_po + '</td><td' + N + '>' + r.qty_bpb +
      '</td><td' + N + '>' + r.qty_good + '</td><td' + N + '>' + r.qty_reject + '</td><td' + N + '>' + (r.qty_po - r.qty_good) + '</td></tr>';
  }
  h += '<tr><td colspan="14"></td></tr>';

  // Rekap per item (sesuai mode & pencarian di tab Rekap)
  var rmode = hpRekapMode(), rlist = hpRekapRows();
  h += '<tr><td colspan="14" style="font-weight:bold">Rekap ' + (rmode == 'ws' ? 'per WS + Item' : 'per Item') + '</td></tr><tr>' +
    (rmode == 'ws' ? '<td' + B + '>WS #</td>' : '') +
    '<td' + B + '>Kode</td><td' + B + '>Item</td><td' + B + '>Satuan</td><td' + B + '>Qty PO</td><td' + B + '>Total Terima</td>' +
    '<td' + B + '>Total Good</td><td' + B + '>Total Reject</td><td' + B + '>Saldo Akhir</td><td' + B + '>% Good</td></tr>';
  for (var ri = 0; ri < rlist.length; ri++) {
    var x = rlist[ri];
    h += '<tr>' + (rmode == 'ws' ? '<td' + T + '>' + hpEsc(x.kpno) + '</td>' : '') +
      '<td' + T + '>' + hpEsc(x.goods_code) + '</td><td' + T + '>' + hpEsc(x.itemdesc) + '</td><td' + T + '>' + hpEsc(x.unit) +
      '</td><td' + N + '>' + x.qty_po + '</td><td' + N + '>' + x.qty_bpb + '</td><td' + N + '>' + x.qty_good +
      '</td><td' + N + '>' + x.qty_reject + '</td><td' + N + '>' + x.saldo + '</td><td' + P + '>' + x.pct.toFixed(1) + '</td></tr>';
  }
  h += '<tr><td colspan="14"></td></tr>';

  // Detail BPB
  var cols = ['No', 'No BPB', 'Tgl BPB', 'WS #', 'Kode', 'Item', 'Qty', 'Good', 'Reject', 'Satuan', 'No SJ / Inv', 'Lot', 'Dok BC', 'Input By'];
  h += '<tr><td colspan="14" style="font-weight:bold">Detail BPB</td></tr><tr>';
  for (var c = 0; c < cols.length; c++) { h += '<td' + B + '>' + cols[c] + '</td>'; }
  h += '</tr>';
  var tot = {};
  for (var k = 0; k < list.length; k++) {
    var d = list[k];
    if (!tot[d.unit]) { tot[d.unit] = { qty: 0, good: 0, reject: 0 }; }
    tot[d.unit].qty += d.qty; tot[d.unit].good += d.qty_good; tot[d.unit].reject += d.qty_reject;
    h += '<tr><td>' + (k + 1) + '</td><td' + T + '>' + hpEsc(d.bpbno) + '</td><td' + T + '>' + hpEsc(d.bpbdate) +
      '</td><td' + T + '>' + hpEsc(d.kpno) + '</td><td' + T + '>' + hpEsc(d.goods_code) + '</td><td' + T + '>' + hpEsc(d.itemdesc) +
      '</td><td' + N + '>' + d.qty + '</td><td' + N + '>' + d.qty_good + '</td><td' + N + '>' + d.qty_reject +
      '</td><td' + T + '>' + hpEsc(d.unit) + '</td><td' + T + '>' + hpEsc(d.invno) + '</td><td' + T + '>' + hpEsc(d.lotno) +
      '</td><td' + T + '>' + hpEsc(d.dok_bc) + '</td><td' + T + '>' + hpEsc(d.username) + '</td></tr>';
  }
  for (var u in tot) {
    if (!tot.hasOwnProperty(u)) { continue; }
    h += '<tr style="font-weight:bold"><td colspan="6" align="right">Total' + (u ? ' (' + hpEsc(u) + ')' : '') + '</td>' +
      '<td' + N + '>' + tot[u].qty + '</td><td' + N + '>' + tot[u].good + '</td><td' + N + '>' + tot[u].reject + '</td><td colspan="5"></td></tr>';
  }
  h += '</table>';

  h = h.replace(/<td data-n="1"([^>]*)>([^<]*)<\/td>/g, function (m, attr, v) {
    var n = Math.round((parseFloat(v) || 0) * 10000) / 10000;
    return '<td x:num="' + n + '"' + attr + '>' + n + '</td>';
  });

  var doc = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">' +
    '<head><meta charset="UTF-8"></head><body>' + h + '</body></html>';
  var fname = 'History_Penerimaan_' + (pono.join('_') || 'PO').replace(/[^A-Za-z0-9_-]+/g, '-') + '.xls';
  var blob = new Blob(['\ufeff', doc], { type: 'application/vnd.ms-excel;charset=utf-8' });

  if (window.navigator && window.navigator.msSaveOrOpenBlob) {
    window.navigator.msSaveOrOpenBlob(blob, fname);
    return;
  }
  var url = URL.createObjectURL(blob);
  var a = document.createElement('a');
  a.href = url;
  a.download = fname;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
}
