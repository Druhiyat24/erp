<?php
// Modal Upload Dokumen memo (memo invoice & non invoice). Hanya PDF dan Excel (xls, xlsx), bisa banyak file sekaligus.
// Script-nya di index.php (openUploadModal, uploadFile, loadFile) karena jQuery dimuat setelah konten.
// Baris dokumen tersimpan memakai kelas .file-item-clean dari CSS di memo.php / memo_non_inv.php.
include_once __DIR__ . "/memo_upload_fungsi.php";
$mu_batas = memo_upload_batas_byte();
?>
<style type="text/css">
#modalUpload .modal-dialog { width: 640px; max-width: calc(100% - 20px); }
#modalUpload .mu-modal {
    border: 0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 24px 48px rgba(15,23,42,.28);
}

/* --- HEADER --- */
#modalUpload .mu-head {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 0;
    background: linear-gradient(135deg, #5B57A6 0%, #433f8f 100%);
    color: #fff;
}
/* clearfix bawaan Bootstrap 3 tidak perlu di header/footer flex */
#modalUpload .mu-head:before, #modalUpload .mu-head:after,
#modalUpload .mu-foot:before, #modalUpload .mu-foot:after { display: none; }
#modalUpload .mu-head-ico {
    flex: 0 0 auto;
    width: 40px;
    height: 40px;
    margin-right: 12px;
    border-radius: 10px;
    background: rgba(255,255,255,.16);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}
#modalUpload .mu-head-teks { flex: 1 1 auto; min-width: 0; }
#modalUpload .mu-head .modal-title { margin: 0; font-size: 17px; font-weight: 600; line-height: 1.3; }
#modalUpload .mu-head-sub { font-size: 12px; opacity: .8; margin-top: 1px; }
#modalUpload .mu-head .close {
    order: 3;
    margin: 0 0 0 12px;
    color: #fff;
    text-shadow: none;
    opacity: .75;
    font-size: 26px;
    font-weight: 300;
}
#modalUpload .mu-head .close:hover { opacity: 1; }

#modalUpload .mu-body { padding: 18px 20px 6px; background: #fff; }

/* --- AREA PILIH / TARIK FILE --- */
#modalUpload .mu-input { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
#modalUpload .mu-drop {
    display: block;
    margin: 0;
    padding: 22px 16px 18px;
    border: 2px dashed #c7c9e6;
    border-radius: 12px;
    background: #f8f8fd;
    text-align: center;
    font-weight: normal;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease;
}
#modalUpload .mu-drop * { pointer-events: none; }   /* supaya dragleave tidak berkedip di atas teks */
#modalUpload .mu-drop:hover { border-color: #5B57A6; background: #f1f0fa; }
#modalUpload .mu-drop.mu-drop-aktif { border-color: #16a34a; background: #effaf2; }
#modalUpload .mu-drop.mu-drop-mati { opacity: .55; cursor: not-allowed; }
#modalUpload .mu-drop-ico {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: #fee2e2;
    color: #dc2626;
    font-size: 26px;
    margin-bottom: 8px;
}
#modalUpload .mu-drop-ico + .mu-drop-ico { margin-left: 8px; }
#modalUpload .mu-drop-ico.mu-excel { background: #dcfce7; color: #16a34a; }
#modalUpload .mu-drop-judul { display: block; font-size: 15px; font-weight: 600; color: #1e293b; }
#modalUpload .mu-drop-atau { display: block; font-size: 13px; color: #64748b; margin-top: 2px; }
#modalUpload .mu-drop-atau b { color: #5B57A6; }
#modalUpload .mu-drop-info { display: block; margin-top: 10px; }
#modalUpload .mu-chip {
    display: inline-block;
    margin: 2px 2px 0;
    padding: 2px 9px;
    border-radius: 10px;
    background: #ecebf7;
    color: #4b4796;
    font-size: 11px;
    font-weight: 600;
}

/* --- PESAN FILE DITOLAK --- */
#modalUpload .mu-tolak {
    margin-top: 12px;
    padding: 9px 12px;
    border: 1px solid #fde2b5;
    border-radius: 10px;
    background: #fffaf0;
    color: #92400e;
    font-size: 12px;
}
#modalUpload .mu-tolak ul { margin: 4px 0 0; padding-left: 18px; }
#modalUpload .mu-tolak li { word-break: break-all; }
#modalUpload .mu-tolak .close { font-size: 18px; color: #92400e; }

/* --- JUDUL BAGIAN --- */
#modalUpload .mu-sec-head {
    display: flex;
    align-items: center;
    margin: 16px 0 6px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .6px;
    text-transform: uppercase;
    color: #64748b;
}
#modalUpload .mu-badge {
    margin-left: 7px;
    padding: 1px 8px;
    border-radius: 10px;
    background: #e2e8f0;
    color: #475569;
    font-size: 10px;
}
#modalUpload .mu-sec-kanan { margin-left: auto; font-weight: 600; text-transform: none; letter-spacing: 0; font-size: 12px; }
#modalUpload .mu-sec-kanan a { margin-left: 10px; color: #dc2626; }

/* --- DAFTAR FILE --- */
#modalUpload .mu-list {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    max-height: 210px;
    overflow-y: auto;
    background: #fff;
}
#modalUpload .mu-list-simpan { max-height: 170px; }
#modalUpload .mu-kosong { padding: 14px; text-align: center; color: #94a3b8; font-size: 12px; }
#modalUpload .mu-kosong .fa { margin-right: 5px; }

#modalUpload .mu-item { display: flex; align-items: center; padding: 8px 10px 8px 12px; }
#modalUpload .mu-item + .mu-item { border-top: 1px solid #f1f5f9; }
#modalUpload .mu-item-meta { flex: 1 1 auto; min-width: 0; }
#modalUpload .mu-item-nama {
    display: block;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    font-size: 13px;
    font-weight: 500;
    color: #1e293b;
}
#modalUpload .mu-item-sub { display: block; font-size: 11px; color: #94a3b8; margin-top: 1px; }
#modalUpload .mu-item-sub .mu-ok    { color: #16a34a; font-weight: 600; }
#modalUpload .mu-item-sub .mu-gagal { color: #dc2626; font-weight: 600; }
#modalUpload .mu-item-sub .mu-jalan { color: #2563eb; font-weight: 600; }
#modalUpload .mu-item-bar { height: 3px; margin-top: 5px; border-radius: 2px; background: #e2e8f0; overflow: hidden; }
#modalUpload .mu-item-bar span { display: block; height: 100%; background: #2563eb; transition: width .2s ease; }
#modalUpload .mu-item-hapus {
    flex: 0 0 auto;
    margin-left: 6px;
    width: 26px;
    height: 26px;
    padding: 0;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: #94a3b8;
    font-size: 16px;
    line-height: 26px;
}
#modalUpload .mu-item-hapus:hover { background: #fee2e2; color: #dc2626; }
#modalUpload .mu-item-tanda { flex: 0 0 auto; width: 26px; margin-left: 6px; text-align: center; font-size: 15px; }

/* --- PROGRESS TOTAL --- */
#modalUpload .mu-progress { height: 8px; margin: 10px 0 0; border-radius: 4px; box-shadow: none; background: #e2e8f0; }
#modalUpload .mu-progress .progress-bar { background: #16a34a; box-shadow: none; }

/* --- FOOTER --- */
#modalUpload .mu-foot {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    border-top: 1px solid #eef2f7;
    background: #f8fafc;
}
#modalUpload .mu-foot-info { margin-right: auto; font-size: 12px; color: #64748b; text-align: left; }
#modalUpload .mu-foot .btn { border-radius: 8px; padding: 7px 16px; }
#modalUpload .mu-foot .btn + .btn { margin-left: 8px; }
</style>

<div class="modal fade" id="modalUpload" tabindex="-1" role="dialog" data-maks-byte="<?php echo sprintf('%.0f', $mu_batas); ?>">
  <div class="modal-dialog" role="document">
    <div class="modal-content mu-modal">

      <!-- HEADER -->
      <div class="modal-header mu-head">
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button>
        <div class="mu-head-ico"><i class="fa fa-cloud-upload"></i></div>
        <div class="mu-head-teks">
          <h4 class="modal-title">Upload Dokumen</h4>
          <div class="mu-head-sub" id="mu_no_memo"></div>
        </div>
      </div>

      <!-- BODY -->
      <div class="modal-body mu-body">

        <form id="formUpload" enctype="multipart/form-data" onsubmit="return false;">
          <input type="hidden" name="id_h" id="id_h_upload">
          <input type="file" id="fileUpload" class="mu-input" multiple accept=".pdf,.xls,.xlsx,application/pdf,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        </form>

        <!-- AREA PILIH / TARIK FILE -->
        <label for="fileUpload" class="mu-drop" id="mu_drop">
          <span class="mu-drop-ico"><i class="fa fa-file-pdf-o"></i></span><span class="mu-drop-ico mu-excel"><i class="fa fa-file-excel-o"></i></span>
          <span class="mu-drop-judul">Tarik &amp; lepas file PDF atau Excel di sini</span>
          <span class="mu-drop-atau">atau <b>klik untuk memilih file</b></span>
          <span class="mu-drop-info">
            <span class="mu-chip"><i class="fa fa-check-circle"></i> Hanya PDF &amp; Excel (xls, xlsx)</span>
            <span class="mu-chip"><i class="fa fa-files-o"></i> Bisa banyak file sekaligus</span>
            <?php if ($mu_batas > 0) { ?>
            <span class="mu-chip">Maks <?php echo memo_upload_format_ukuran($mu_batas); ?> per file</span>
            <?php } ?>
          </span>
        </label>

        <div id="mu_tolak" class="mu-tolak" style="display:none;"></div>

        <!-- FILE YANG AKAN DIUPLOAD -->
        <div id="mu_antrian_box" style="display:none;">
          <div class="mu-sec-head">
            <span><i class="fa fa-list-ul"></i> File yang akan diupload</span>
            <span class="mu-badge" id="mu_jml">0</span>
            <span class="mu-sec-kanan">
              <span id="mu_total"></span>
              <a href="#" id="mu_hapus_semua"><i class="fa fa-trash-o"></i> Hapus semua</a>
            </span>
          </div>
          <div class="mu-list" id="mu_antrian"></div>
          <div class="progress mu-progress" id="mu_progress" style="display:none;">
            <div class="progress-bar progress-bar-striped active" style="width:0%;"></div>
          </div>
        </div>

        <!-- DOKUMEN YANG SUDAH TERSIMPAN -->
        <div class="mu-sec-head">
          <span><i class="fa fa-paperclip"></i> Dokumen tersimpan</span>
          <span class="mu-badge" id="mu_jml_simpan">0</span>
        </div>
        <div id="list_file_upload" class="mu-list mu-list-simpan">
          <div class="mu-kosong">Belum ada dokumen untuk memo ini</div>
        </div>

      </div>

      <!-- FOOTER -->
      <div class="modal-footer mu-foot">
        <span class="mu-foot-info" id="mu_foot_info">Belum ada file dipilih</span>
        <button type="button" class="btn btn-default" data-dismiss="modal">
          <i class="fa fa-times"></i> Tutup
        </button>
        <button type="button" class="btn btn-success" id="mu_btn_upload" onclick="uploadFile()" disabled>
          <i class="fa fa-cloud-upload"></i> Upload
        </button>
      </div>

    </div>
  </div>
</div>
