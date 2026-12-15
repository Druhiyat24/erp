<?php
session_start();
if (isset($_GET['dest']))
  { $excel = "Y";
header("Content-type: application/octet-stream"); 
    header("Content-Disposition: attachment; filename=stock_opname.xls");//ganti nama sesuai keperluan 
    header("Pragma: no-cache"); 
    header("Expires: 0");
  }
  else
    { $excel = "N"; }
  include '../../include/conn.php';
  include '../forms/fungsi.php';
  if (empty($_SESSION['username'])) { header("location:../../index.php"); }
  if ($_SESSION['bahasa']=="Indonesia")
    { include '../forms/id.php'; }
  else
    { include '../forms/en.php'; }
  if (isset($_GET['mod'])) { $mod=$_GET['mod']; } else { $mod=""; } 
  if (isset($_SESSION['msg'])) { $msg=$_SESSION['msg']; } else { $msg=""; }
  $user = $_SESSION['username']; #mendapatkan data id  dari method get
  $sesi = $_SESSION['sesi'];;
  $rs=mysql_fetch_array(mysql_query("select * from mastercompany"));
  $dalam_perbaikan=$rs["dalam_perbaikan"];
  $logo_erp=$rs['logo_company'];
  $img_alert = "imageUrl: '../../images/error.jpg'";
  
  if ($dalam_perbaikan=="Y")
    { echo "<script>window.location.href='../../maaf';</script>";
  exit;
}
$cl_ubah="class='btn btn-primary btn-s'";
$tt_ubah="data-toggle='tooltip' title='$cub'><i class='fa fa-pencil'></i>";
$cl_hapus="class='btn btn-danger btn-s'";
$tt_hapus="data-toggle='tooltip' title='$chap'";
$tt_hapus2="<i class='fa fa-trash-o'></i>";
$cl_hist="class='btn btn-info btn-s'";
$tt_hist="data-toggle='tooltip' title='$cri'><i class='fa fa-history'></i>";
$cl_attach="btn btn-warning btn-s";
$tt_attach="data-toggle='tooltip' title='Attachment'><i class='fa fa-paperclip'></i>";
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>
    <?php 
    if ($mod=="14") { echo "Kartu Stock"; } 
    else if ($mod=="19") { echo "Laporan Detail Transaksi"; } 
    else { include "content_header.php"; } ?> - <?php if ($st_company=="MULTI_WHS") 
    { echo "Inventory Multi Warehouse"; } 
    else if ($logo_erp=="S") 
      { echo "SIGNAL BIT"; } 
    else 
      { echo "IT Inventory"; } ?></title>
    <link rel="icon" type="image/jpeg" href="../../include/icon2.jpg">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <?PHP 
    if ($excel=="N")
      {?>
        <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
        <link rel="stylesheet" href="../../plugins/datepicker/datepicker3.css">
        <link rel="stylesheet" href="../../plugins/select2/select2.min.css">
        <link rel="stylesheet" href="../../dist/css/AdminLTE.min.css">
        <link rel="stylesheet" href="../../plugins/datatables_responsive/responsive.dataTables.min.css">
        <link rel="stylesheet" href="../../plugins/datatables_responsive/jquery.dataTables.min.css">
        <link rel="stylesheet" href="../../dist/css/skins/_all-skins.min.css">
        <link rel="stylesheet" href="../../fontawesome/css/font-awesome.css"><script src="../../dist/sweetalert.js"></script>
        <script src="../../dist/sweetalert.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link rel="stylesheet" href="../../dist/sweetalert.css">
        <?PHP }
        ?>

        <style>
          /* Samakan tampilan input dan select2 */
          .form-control,
          .select2-container--default .select2-selection--single {
            height: 38px !important;
            font-size: 14px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
          }

          /* Select2 container agar full width */
          .select2-container {
            width: 100% !important;
          }

          /* Select2 selection agar isi tengah vertikal */
          .select2-container--default .select2-selection--single {
            display: flex !important;
            align-items: center;
            padding: 0 12px; /* kiri-kanan seperti input biasa */
          }

          .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            line-height: normal !important;
            width: 100%;
          }

          .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100%;
            right: 10px;
          }
        </style>


      </head>
      <!-- skin-green atau skin-blue atau skin-yellow atau skin-purple atau skin-red -->
      <body class="hold-transition skin-purple layout-top-nav fixed">
        <div class="wrapper">
          <?PHP 
          if ($excel=="N")
            {?>
              <!-- Modal-->
              <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header">
                      <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                      <h4 class="modal-title" id="myModalLabel">Detail <?PHP include "content_header.php"; ?></h4>
                    </div>
                    <div class="modal-body">
                    </div>
                  </div>
                </div>
              </div>
              <?PHP }
              ?>
              <header class="main-header">
                <?php if ($excel=="N") { include 'header.php'; } ?>
              </header>
              <?php 
              if ($msg!="")
                { $msgtext=flookup("nama_pilihan","masterpilihan","kode_pilihan='Msg$msg'");
              if ($msgtext=="") { $msgtext=$msg; }
              if ($msg=="1" OR $msg=="2" OR $msg=="6")
                { if ($mod=="66")
              { if (isset($_GET['noid'])) { $noid=$_GET['noid']; } else { $noid=""; }
              $msgtext=$msgtext.' BKB # '.$noid;
              echo "<script>swal({ title: '$msgtext', imageUrl: '../../images/success.jpg' });</script>"; 
            }
            else
              { echo "<script>swal({ title: '$msgtext', imageUrl: '../../images/success.jpg' });</script>"; }
          }
          else if ($msg=="4")
            { $MinTr = flookup("min(trans_no)","upload_tpb","username='$user' and sesi='$sesi' and trans_no<>''");
          $MaxTr = flookup("max(trans_no)","upload_tpb","username='$user' and sesi='$sesi' and trans_no<>''"); 
          $sql = "insert into upload_tpb_hist select * from upload_tpb where USERNAME='$user'
          and SESI='$sesi'";
          insert_log($sql,$user);
          $sql = "delete from upload_tpb where USERNAME='$user'
          and SESI='$sesi'";
          insert_log($sql,$user);
          echo "<script>swal({ title: 'Data berhasil diproses. Nomor transaksi dari $MinTr s/d $MaxTr', imageUrl: '../../images/success.jpg' });</script>"; 
        }
        else
          { if (substr($msgtext,0,1)=="X")
        { $msgtext=substr($msgtext,1,111);
          echo "<script>swal({ title: '$msgtext', imageUrl: '../../images/error.jpg' });</script>"; 
        }
        else
          { echo "<script>swal({ title: '$msgtext', imageUrl: '../../images/success.jpg' });</script>"; }
      }
      $_SESSION['msg'] = "";
    }
    ?>
    <div class="content-wrapper">
      <div class="container-fluid">
        <section class="content-header">
          <h1>
            <?PHP include "content_header.php"; ?>  
          </h1>
        </section>
        <section class="content">
          <?PHP include "content.php"; ?>  
        </section>
        <!-- /.content -->
      </div>
    </div>
  </div>

  <script src="../../plugins/jQuery/jquery-2.2.3.min.js"></script>
  <script src="../marketting/js/SalesOrder.js"></script>
  <script>
    $(function(){
      $(document).on('click','.edit-record',function(e){
        e.preventDefault();
        $("#myModal").modal('show');
        $.post('detail_in.php',
          {id:$(this).attr('data-id')},
          function(html){
            $(".modal-body").html(html);
          }   
          );
      });
    });
    $(function(){
      $(document).on('click','.img-prev',function(e){
        e.preventDefault();
        $("#myModal").modal('show');
        $.post('show_img.php',
          {id:$(this).attr('data-id')},
          function(html){
            $(".modal-body").html(html);
          }   
          );
      });
    });
    $(function(){
      $(document).on('click','.add-bom',function(e){
        e.preventDefault();
        $("#myModal").modal('show');
        $.post('add_bom.php',
          {id:$(this).attr('data-id')},
          function(html){
            $(".modal-body").html(html);
          }   
          );
      });
    });
  </script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <script src="../../plugins/select2/select2.full.min.js"></script>
  <script src="../../plugins/datepicker/bootstrap-datepicker.js"></script>
  <script src="../../dist/js/app.min.js"></script>
  <script src="../../plugins/datatables_responsive/jquery.dataTables.min.js"></script>
  <script src="../../plugins/datatables_responsive/dataTables.responsive.min.js"></script>

<script>
$(document).ready(function() {
  $('#btnUpdateAll').on('click', function() {
    const forms = $('form.form-harga');
    console.log("Jumlah form ditemukan:", forms.length);

    if (forms.length === 0) {
      alert("Tidak ada data untuk diupdate!");
      return;
    }

    if (!confirm(`Apakah Anda yakin ingin menjalankan ${forms.length} update satu per satu tanpa reload?`)) return;

    let sukses = 0, gagal = 0;

    // Proses semua form satu per satu via AJAX
    forms.each(function(i, form) {
      const fd = new FormData(form);

      // Ambil action dari form (update_harga.php?iddata=...&dll)
      const action = $(form).attr('action');

      $.ajax({
        url: action,
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function(res) {
          console.log(`Baris ${i+1} berhasil`, res);
          sukses++;
        },
        error: function(err) {
          console.error(`Baris ${i+1} gagal`, err);
          gagal++;
        },
        complete: function() {
          // Kalau sudah di akhir form terakhir → tampilkan ringkasan
          if (i === forms.length - 1) {
            Swal.fire({
              icon: 'info',
              title: 'Update Selesai',
              // html: `Berhasil: <b>${sukses}</b> &nbsp;&nbsp; Gagal: <b>${gagal}</b>`,
              confirmButtonText: 'OK'
            }).then(() => location.reload());
          }
        }
      });
    });
  });
});
</script>



  <script>
  // Menginisialisasi Select2
  $(document).ready(function() {

    // Cek apakah elemen dengan ID 'jenis_dok' ada
    var jenisDokElement = document.getElementById('jenis_dok');
    var jenisDok = null;

    if (jenisDokElement) {
    // Jika elemen ditemukan, ambil nilainya
    jenisDok = jenisDokElement.value;

    // Proses nilai jenisDok
    jenisDok = jenisDok.substring(3); // Menghilangkan 3 karakter pertama
    jenisDok = jenisDok.replace(/\./g, ''); // Menghapus semua titik (.)
  }

// Saat halaman update dok pabean dibuka: isi pilihan Nomor Daftar sesuai Jenis Dokumen yang tersimpan
// (sebelumnya baru terisi setelah Jenis Dokumen diganti, jadi pertama kali dibuka kosong).
// Nomor daftar yang sudah tersimpan tetap terpilih dan isian tanggal tidak dikosongkan.
if (jenisDokElement && /^BC /.test(jenisDokElement.value)) {
    var jenisAwal = jenisDokElement.value;
    var simpanDaftar = $.trim($('#nomor_daftar').val() || '');
    var simpanAju = $.trim($('#txtnomor_aju').val() || '');
    $.ajax({
        url: 'getNomorPengajuan.php',
        method: 'GET',
        data: { jenis_dok: jenisDok },
        success: function(response) {
          if ($('#jenis_dok').val() !== jenisAwal) { return; }   // jenis dokumen sudah diganti user
          var sel = $('#nomor_daftar');
          sel.html(response);
          if (simpanDaftar !== '' && simpanDaftar !== '-') {
            var pilih = sel.find('option').filter(function() { return this.value === simpanDaftar; });
            // nomor daftar yang sama bisa muncul lebih dari sekali (beda no aju): ambil yang no aju-nya sama
            var cocokAju = pilih.filter(function() {
              var aju = $(this).attr('data-nomor-aju') || '';
              return simpanAju !== '' && aju.slice(-simpanAju.length) === simpanAju;
            });
            if (cocokAju.length) { pilih = cocokAju; }
            if (!pilih.length) {
              // tidak ada di daftar (mis. data lama): tetap dipertahankan supaya tidak hilang saat simpan
              pilih = $('<option>').val(simpanDaftar).text(simpanDaftar).attr('data-nomor-aju', simpanAju).appendTo(sel);
            }
            sel.find('option').prop('selected', false);
            pilih.first().prop('selected', true);
          }
          sel.trigger('change.select2');   // perbarui tampilan select2 saja, isian tanggal tidak diambil ulang
        }
    });
  }


    // Inisialisasi Select2 untuk jenis dokumen
    // Inisialisasi Select2 untuk nomor pengajuan
    $('#nomor_daftar').select2();

    // Ketika jenis dokumen berubah, update nomor pengajuan
    $('#jenis_dok').change(function() {
      var jenisDok = $(this).val();
      jenisDok = jenisDok.substring(3); // Menghilangkan 3 karakter pertama
    jenisDok = jenisDok.replace(/\./g, ''); // Menghapus semua titik (.)
    // alert(jenisDok)
    $.ajax({
        url: 'getNomorPengajuan.php', // Script untuk mengambil nomor pengajuan berdasarkan jenis dokumen
        method: 'GET',
        data: { jenis_dok: jenisDok },
        success: function(response) {
          console.log(response);
          $('#nomor_daftar').html(response); // Update pilihan nomor pengajuan
          $('input[name="txttanggal_aju"]').val('');
          $('input[name="txtnomor_aju"]').val('');
          $('input[name="txttanggal_daftar"]').val('');
        }
      });
  });

    // Ketika nomor pengajuan dipilih, isi tanggal pengajuan, nomor daftar dan tanggal daftar
    $('#nomor_daftar').change(function() {
      var nomorAju = $(this).find('option:selected').attr('data-nomor-aju');
      var nomordaftar = $(this).find('option:selected').val();
      var jenisDok = document.getElementById('jenis_dok').value;
      // alert(nomorAju + '|' + nomordaftar);
      jenisDok = jenisDok.substring(3); // Menghilangkan 3 karakter pertama
      jenisDok = jenisDok.replace(/\./g, '');
      $.ajax({
        url: 'getDetailsPengajuan.php', // Script untuk mengambil data detail berdasarkan nomor pengajuan
        method: 'GET',
        data: { nomor_aju: nomorAju, jenis_dok: jenisDok, nomordaftar: nomordaftar },
        success: function(response) {
          var data = JSON.parse(response);
          // Isi field dengan data yang diterima
          $('input[name="txttanggal_aju"]').val(data.tgl_aju);
          $('input[name="txtnomor_aju"]').val(data.no_aju);
          $('input[name="txttanggal_daftar"]').val(data.tgl_daftar);
        }
      });
    });
  });
</script>

<script type="text/javascript">
  // Fungsi untuk menampilkan SweetAlert Loading
// Fungsi untuk menampilkan loading SweetAlert
document.getElementById('uploadForm').addEventListener('submit', async function (event) {
    event.preventDefault(); // Mencegah form untuk submit secara default
    showLoading(); // Tampilkan loading SweetAlert

    // Membuat objek FormData untuk mengirimkan file ke server
    let formData = new FormData(this);

    try {
        // Mengirim file ke server dengan AJAX
        let response = await fetch('simpan_upload.php', {
          method: 'POST',
          body: formData
        });

        if (!response.ok) {
          throw new Error(`HTTP error! Status: ${response.status}`);
        }

        // Menunggu respon dari server dan parsing data sebagai JSON
        let data = await response.json();

        // Menutup SweetAlert loading setelah proses selesai
        Swal.close();

        // Menampilkan hasil upload (berhasil/gagal)
        if (data.status === 'success') {
          Swal.fire({
            title: 'Sukses',
            text: data.message,
            icon: 'success',
    showCancelButton: true, // Menampilkan tombol "Kembali"
    confirmButtonText: 'Lanjut Upload',
    cancelButtonText: 'Kembali',
  }).then((result) => {
    if (result.isConfirmed) {
        // Tombol "Lanjut Upload" diklik
        window.location.href = '?mod=proses_upload_exim'; 
      } else if (result.isDismissed) {
        window.location.href = '?mod=upload_exim'; 
      }
    });
} else {
  Swal.fire('Gagal', data.message, 'error');
}
} catch (error) {
        // Menutup SweetAlert loading jika terjadi error
        Swal.close();
        console.error('Error:', error); // Debugging error
        Swal.fire('Gagal', 'Terjadi kesalahan saat memproses file. ' + error.message, 'error');
      }
    });

// Fungsi untuk menampilkan loading
function showLoading() {
  Swal.fire({
    title: 'Memproses...',
    text: 'Mohon tunggu.',
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });
}

</script>

<script type="text/javascript">
  $('#tbl_memo tbody').on('click', 'td:eq(1)', function(){                
    $('#modal_memo_app').modal('show');
    var no_memo = $(this).closest('tr').find('td:eq(1)').attr('value');
    var tgl_memo = $(this).closest('tr').find('td:eq(2)').attr('value');
    var jns_inv = $(this).closest('tr').find('td:eq(4)').attr('value');
    var kepada = $(this).closest('tr').find('td:eq(5)').attr('value');
    var supplier = $(this).closest('tr').find('td:eq(6)').attr('value');
    var jns_trans = $(this).closest('tr').find('td:eq(7)').attr('value');
    var buyer = $(this).closest('tr').find('td:eq(9)').attr('value');
    var id_h = $(this).closest('tr').find('td:eq(14)').attr('value');
    $.ajax({
      type: 'post',
      url: 'ajax_modal_memo.php',
      data: {
        no_memo: no_memo,
        tgl_memo: tgl_memo,
        jns_inv: jns_inv,
        kepada: kepada,
        supplier: supplier,
        jns_trans: jns_trans,
        buyer: buyer,
        id_h: id_h
      },
      success: function(data) {
        console.log(data);
        $('#detail_memo').html(data); //menampilkan data ke dalam modal
      }
    });       
        //make your ajax call populate items or what even you need
        $('#txt_title').html(no_memo);
      });

  $('#tbl_transfer tbody').on('click', 'tr td:eq(1)', function() {               
    $('#modal_memo_trf').modal('show');
    var no_memo = $(this).closest('tr').find('td:eq(1)').attr('value');
    var tgl_memo = $(this).closest('tr').find('td:eq(2)').attr('value');
    var jns_inv = $(this).closest('tr').find('td:eq(6)').attr('value');
    var kepada = $(this).closest('tr').find('td:eq(3)').attr('value');
    var supplier = $(this).closest('tr').find('td:eq(4)').attr('value');
    var jns_trans = $(this).closest('tr').find('td:eq(5)').attr('value');
    var buyer = $(this).closest('tr').find('td:eq(7)').attr('value');
    var id_h = $(this).closest('tr').find('td:eq(9)').attr('value');
    $.ajax({
      type: 'post',
      url: 'ajax_modal_memo.php',
      data: {
        no_memo: no_memo,
        tgl_memo: tgl_memo,
        jns_inv: jns_inv,
        kepada: kepada,
        supplier: supplier,
        jns_trans: jns_trans,
        buyer: buyer,
        id_h: id_h
      },
      success: function(data) {
        console.log(data);
        $('#detail_memo_trf').html(data); //menampilkan data ke dalam modal
      }
    });       
        //make your ajax call populate items or what even you need
        $('#txt_title_trf').html(no_memo);
      });
    </script>

    <script type="text/javascript">
      $("#form-simpan").on("click", "#transfer_memo", function(){             
        var transfer_to = document.getElementById('transfer_to').value;
        var trf_date = document.getElementById('trfdate').value;
        var keterangan = document.getElementById('txt_keterangan').value;
        var unik_code = document.getElementById('unik_code').value; 

        $.ajax({
          type:'POST',
          url:'insert_transfer_memo_h.php',
          data: {'transfer_to':transfer_to, 'trf_date':trf_date, 'keterangan':keterangan, 'unik_code':unik_code},
          cache: 'false',
          close: function(e){
            e.preventDefault();
          },
          success: function(response){
            console.log(response);
            $("input[type=checkbox]:checked").each(function () {
              var no_memo = $(this).closest('tr').find('td:eq(1)').attr('value');
              var keterangan = $(this).closest('tr').find('td:eq(8) input').val() || document.getElementById('txt_keterangan').value;
              var unik_code = document.getElementById('unik_code').value; 
              var status_before = $(this).closest('tr').find('td:eq(10)').attr('value');

              $.ajax({
                type:'POST',
                url:'insert_transfer_memo_det.php',
                data: {'no_memo':no_memo, 'keterangan':keterangan, 'unik_code':unik_code, 'status_before':status_before},
                cache: 'false',
                close: function(e){
                  e.preventDefault();
                },
                success: function(response){
                  console.log(response);
                  window.location = '../shp/?mod=transfer_memo';
                },
                error: function (xhr, ajaxOptions, thrownError) {
                  console.log(xhr);
                  alert(xhr);
                }
              });
            }); 
            alert(response);
                // window.location = 'cash-in.php';
              },
              error: function (xhr, ajaxOptions, thrownError) {
                console.log(xhr);
                alert(xhr);
              }
            });
        if(document.querySelectorAll("input[name='select[]']:checked").length <= 0){
          alert("Please Check BPB");
        }        
      });
    </script>

    <script type="text/javascript">
      $("table tbody tr").on("click", "#cancel_trf", function(){                 
    var no_transfer = $(this).closest('tr').find('td:eq(0)').attr('value');

    Swal.fire({
        title: 'Yakin cancel data ini?',
        text: "Data transfer akan di-cancel",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Cancel!',
        cancelButtonText: 'Batal'
    }).then((result) => {

        if (result.isConfirmed) {

            $.ajax({
                type:'POST',
                url:'cancel_transfer_memo.php',
                data: {'no_transfer':no_transfer},

                beforeSend: function(){
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Sedang memproses data',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                },

                success: function(data){                
                    console.log(data);

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Data berhasil di-cancel'
                    }).then(() => {
                        window.location.reload();
                    });

                },

                error:  function (xhr, exc, ajaxOptions, thrownError) {

                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Terjadi kesalahan'
                    });

                    alert(xhr.status);
                    alert(exc);               
                }
            });

        }

    });

});

    </script>

    <script type="text/javascript">
      $("#select_all_memo").click(function() {
        var c = this.checked;
        $(':checkbox').prop('checked', c);
      });  
    </script>

    <script type="text/javascript">
      // Approve memo satu per satu supaya memo yang gagal (mis. belum ada mapping COA) bisa dilaporkan.
      // approve_memo.php membalas "OK" kalau berhasil, selain itu pesan gagal.
      $("#form-simpan").on("click", "#approve_memo", function(){
        var daftar = [];
        $("input[name='select[]']:checked").each(function () {
          var no_memo = $(this).closest('tr').find('td:eq(1)').attr('value');
          if (no_memo) { daftar.push(no_memo); }
        });
        if (daftar.length == 0) {
          alert("Please check Memo");
          return;
        }
        var tombol = $(this);
        tombol.prop('disabled', true);
        var gagal = [];
        var berhasil = 0;
        function approve_berikut(i) {
          if (i >= daftar.length) {
            var pesan = berhasil + " memo berhasil di-approve.";
            if (gagal.length > 0) { pesan += "\n\n" + gagal.length + " memo gagal:\n" + gagal.join("\n"); }
            alert(pesan);
            window.location.reload();
            return;
          }
          $.ajax({
            type:'POST',
            url:'approve_memo.php',
            data: {'no_memo':daftar[i]},
            success: function(response){
              var teks = $.trim($('<div>').html(response).text());
              if (/OK$/.test(teks) && teks.indexOf('GAGAL:') == -1) {
                berhasil++;
              } else {
                var p = teks.indexOf('GAGAL:');
                gagal.push(p >= 0 ? teks.substr(p + 7) : daftar[i] + ": " + teks.substr(0, 300));
              }
              approve_berikut(i + 1);
            },
            error:  function (xhr, ajaxOptions, thrownError) {
              gagal.push(daftar[i] + ": " + xhr.status + " " + thrownError);
              approve_berikut(i + 1);
            }
          });
        }
        approve_berikut(0);
      });
    </script>

    <script type="text/javascript">
      $("#form-simpan").on("click", "#cancel_memo", function(){
        $("input[type=checkbox]:checked").each(function () {                
          var no_memo = $(this).closest('tr').find('td:eq(1)').attr('value');

          $.ajax({
            type:'POST',
            url:'cancel_memo.php',
            data: {'no_memo':no_memo},
            close: function(e){
              e.preventDefault();
            },
            success: function(response){                
              console.log(response);
              window.location.reload();

            },
            error:  function (xhr, ajaxOptions, thrownError) {
             alert(xhr);
           }
         });
        });
        if(document.querySelectorAll("input[name='select[]']:checked").length >= 1){
          alert("Cancelled Successfully");
        }else{
          alert("Please check Memo");
        }        
      });

      let detailDT = null;
let currentNoTrans = '';

      function showDetail(id) {

    let url = "get_detail_transfer_memo.php?id=" + id;

    $.get(url, function(res){

        $("#d_no_trans").text(res?.header?.no_trans ?? '-');
        $("#d_tgl_trans").text(res?.header?.tgl_trans ?? '-');
        currentNoTrans = res?.header?.no_trans ?? '';

        let status = (res?.header?.status ?? '-').toUpperCase();
        let badge = 'bg-secondary';

        if(status === 'APPROVED') badge = 'bg-success';
        else if(status === 'DRAFT') badge = 'bg-warning text-dark';
        else if(status === 'REJECTED') badge = 'bg-danger';

        $("#d_status").removeClass().addClass('badge '+badge).text(status);

        if (detailDT !== null) detailDT.clear().destroy();
        $("#detailTable tbody").html('');

        let rows = '';
        res.detail.forEach((d,i)=>{
            rows += `
                <tr>
                    <td>${d.nm_memo ?? ''}</td>
                    <td>${d.tgl_memo ?? ''}</td>
                    <td>${d.supplier ?? ''}</td>
                    <td>${d.jns_trans ?? ''}</td>
                    <td>${d.jns_pengiriman ?? ''}</td>
                    <td>${d.buyer ?? ''}</td>
                    <td>${d.keterangan ?? ''}</td>
                    <td>
                        <div class="d-flex justify-content-center align-items-center">
                            <input type="checkbox" 
                                   class="form-check-input chk-detail" 
                                   value="${d.id_h}" 
                                   checked>
                        </div>
                    </td>
                </tr>
            `;
        });

        $("#detailTable tbody").html(rows);

        detailDT = $("#detailTable").DataTable({
            searching: true,
            paging: true,
            ordering: true,
            info: false,
            lengthChange: false,
            pageLength: 10
        });

        $("#modalDetail").modal('show');
    });
}


$('#btnApprove').on('click', function(){

    var approveIds = [];
    var cancelIds  = [];

    var table = $('#detailTable').DataTable(); // ganti ID table

    table.$('.chk-detail').each(function(){
        var id = $(this).val();

        if($(this).is(':checked')){
            approveIds.push(id);
        }else{
            cancelIds.push(id);
        }
    });

    var totalApprove = approveIds.length;
    var totalCancel  = cancelIds.length;

    if(totalApprove === 0 && totalCancel === 0){
        Swal.fire('Warning','Tidak ada data','warning');
        return;
    }

    Swal.fire({
        title: 'Konfirmasi Approve',
        html: 
            '<b>Approve:</b> ' + totalApprove + ' data<br>' +
            '<b>Cancel:</b> ' + totalCancel + ' data',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Proses',
        cancelButtonText: 'Batal'
    }).then(function(result){

        if(result.isConfirmed){

            $.ajax({
                url: "update_transfer_memo_approve.php",
                type: "POST",
                dataType: "json", // 🔥 penting
                data: {
                    no_trans: currentNoTrans,
                    approve_ids: approveIds,
                    cancel_ids: cancelIds
                },
                beforeSend: function(){
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Sedang menyimpan data',
                        allowOutsideClick: false,
                        didOpen: function(){
                            Swal.showLoading();
                        }
                    });
                },
                success: function(res){

                    if(res.status === 'success'){
                        Swal.fire('Berhasil','Data berhasil diproses','success');
                        $('#modalDetail').modal('hide');
                        window.location.reload();
                    }else{
                        Swal.fire('Gagal', res.message, 'error');
                    }

                },
                error: function(){
                    Swal.fire('Error','Terjadi kesalahan','error');
                }
            });

        }

    });

});

$('#btnCancelAll').on('click', function(){

    var allIds = [];

    var table = $('#detailTable').DataTable(); // ganti ID table

    table.$('.chk-detail').each(function(){
        allIds.push($(this).val());
    });

    var totalData = allIds.length;

    if(totalData === 0){
        Swal.fire('Warning','Tidak ada data untuk dicancel','warning');
        return;
    }

    Swal.fire({
        title: 'Konfirmasi Cancel',
        html: 
            '<b>No Transfer:</b> ' + currentNoTrans + '<br><br>' +
            'Semua data (<b>' + totalData + '</b>) akan di <b>Cancel</b>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Cancel Semua',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33'
    }).then(function(result){

        if(result.isConfirmed){

            $.ajax({
                url: "update_transfer_memo_cancel.php",
                type: "POST",
                dataType: "json", // 🔥 penting
                data: {
                    no_trans: currentNoTrans,
                    cancel_ids: allIds
                },
                beforeSend: function(){
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Sedang cancel semua data',
                        allowOutsideClick: false,
                        didOpen: function(){
                            Swal.showLoading();
                        }
                    });
                },
                success: function(res){

                    if(res.status === 'success'){
                        Swal.fire(
                            'Berhasil',
                            'Semua data (' + totalData + ') berhasil di-cancel',
                            'success'
                        );

                        $('#modalDetail').modal('hide');
                        window.location.reload();
                    }else{
                        Swal.fire('Gagal', res.message, 'error');
                    }

                },
                error: function(){
                    Swal.fire('Error','Terjadi kesalahan saat cancel','error');
                }
            });

        }

    });

});



// ===== UPLOAD DOKUMEN MEMO (modal #modalUpload di memo_upload_modal.php) =====
// Hanya PDF dan Excel (xls, xlsx), bisa pilih / tarik banyak file sekaligus. File dikirim ke upload_file.php satu per satu
// supaya upload banyak file tidak terpotong batas jumlah file (max_file_uploads) atau ukuran kiriman
// (post_max_size) PHP. Server tetap memeriksa ulang setiap file (isinya harus benar-benar PDF / Excel).
var muAntrian = [];          // { file: File, status: 'siap' | 'proses' | 'ok' | 'gagal', persen, pesan }
var muSedangUpload = false;
var muAdaTersimpan = false;  // ada file yang berhasil diupload -> halaman dimuat ulang saat modal ditutup

function muUkuran(b){
    if (b >= 1073741824) { return (b / 1073741824).toFixed(1).replace('.', ',') + ' GB'; }
    if (b >= 1048576)    { return (b / 1048576).toFixed(1).replace('.', ',') + ' MB'; }
    if (b >= 1024)       { return Math.round(b / 1024) + ' KB'; }
    return b + ' B';
}

function muEsc(s){
    return $('<div>').text(s).html();
}

function muIkon(nama){
    return /\.xlsx?$/i.test(nama)
        ? '<span class="file-ico is-excel"><i class="fa fa-file-excel-o"></i></span>'
        : '<span class="file-ico is-pdf"><i class="fa fa-file-pdf-o"></i></span>';
}

function muRender(){
    var html = '', jml = 0, total = 0, perluUpload = 0;
    $.each(muAntrian, function(i, it){
        jml++;
        total += it.file.size;
        if (it.status == 'siap' || it.status == 'gagal') { perluUpload++; }
        var ket, ujung, bar = '';
        if (it.status == 'proses') {
            ket = '<span class="mu-jalan"><i class="fa fa-spinner fa-spin"></i> Mengupload ' + (it.persen || 0) + '%</span>';
            bar = '<div class="mu-item-bar"><span style="width:' + (it.persen || 0) + '%"></span></div>';
            ujung = '<span class="mu-item-tanda"></span>';
        } else if (it.status == 'ok') {
            ket = '<span class="mu-ok"><i class="fa fa-check-circle"></i> Tersimpan</span>';
            ujung = '<span class="mu-item-tanda" style="color:#16a34a;"><i class="fa fa-check"></i></span>';
        } else if (it.status == 'gagal') {
            ket = '<span class="mu-gagal"><i class="fa fa-exclamation-circle"></i> Gagal: ' + muEsc(it.pesan) + '</span>';
            ujung = muSedangUpload ? '<span class="mu-item-tanda"></span>'
                : '<button type="button" class="mu-item-hapus" data-i="' + i + '" title="Batalkan file ini">&times;</button>';
        } else {
            ket = 'Siap diupload';
            ujung = muSedangUpload ? '<span class="mu-item-tanda"></span>'
                : '<button type="button" class="mu-item-hapus" data-i="' + i + '" title="Batalkan file ini">&times;</button>';
        }
        html += '<div class="mu-item">'
            + muIkon(it.file.name)
            + '<div class="mu-item-meta">'
            +   '<span class="mu-item-nama" title="' + muEsc(it.file.name) + '">' + muEsc(it.file.name) + '</span>'
            +   '<span class="mu-item-sub">' + muUkuran(it.file.size) + ' &middot; ' + ket + '</span>' + bar
            + '</div>' + ujung + '</div>';
    });
    $('#mu_antrian').html(html);
    $('#mu_antrian_box').toggle(jml > 0);
    $('#mu_jml').text(jml);
    $('#mu_total').text(muUkuran(total));
    $('#mu_hapus_semua').toggle(!muSedangUpload);
    $('#mu_drop').toggleClass('mu-drop-mati', muSedangUpload);
    $('#fileUpload').prop('disabled', muSedangUpload);

    var tombol = $('#mu_btn_upload');
    tombol.prop('disabled', muSedangUpload || perluUpload == 0);
    if (muSedangUpload) {
        tombol.html('<i class="fa fa-spinner fa-spin"></i> Mengupload...');
    } else {
        tombol.html('<i class="fa fa-cloud-upload"></i> Upload' + (perluUpload > 0 ? ' ' + perluUpload + ' file' : ''));
    }
    $('#modalUpload [data-dismiss="modal"]').prop('disabled', muSedangUpload);

    var info;
    if (muSedangUpload)        { info = 'Jangan tutup halaman sampai upload selesai'; }
    else if (perluUpload > 0)  { info = perluUpload + ' file siap diupload'; }
    else                       { info = 'Belum ada file dipilih'; }
    $('#mu_foot_info').text(info);
}

function muTambah(files){
    if (muSedangUpload || !files) { return; }
    var maks = parseFloat($('#modalUpload').attr('data-maks-byte')) || 0;
    var tolak = [];
    for (var i = 0; i < files.length; i++) {
        var f = files[i];
        if (!/\.(pdf|xlsx?)$/i.test($.trim(f.name))) { tolak.push(muEsc(f.name) + ' &mdash; bukan file PDF / Excel'); continue; }
        if (f.size == 0) { tolak.push(muEsc(f.name) + ' &mdash; file kosong'); continue; }
        if (maks > 0 && f.size > maks) {
            tolak.push(muEsc(f.name) + ' &mdash; ' + muUkuran(f.size) + ', melebihi batas ' + muUkuran(maks) + ' per file');
            continue;
        }
        var dobel = false;
        $.each(muAntrian, function(j, it){
            if (it.status != 'ok' && it.file.name == f.name && it.file.size == f.size && it.file.lastModified == f.lastModified) { dobel = true; }
        });
        if (!dobel) { muAntrian.push({ file: f, status: 'siap', persen: 0, pesan: '' }); }
    }
    if (tolak.length > 0) {
        $('#mu_tolak').html('<button type="button" class="close" onclick="$(\'#mu_tolak\').hide();">&times;</button>'
            + '<i class="fa fa-exclamation-triangle"></i> <b>' + tolak.length + ' file tidak ditambahkan.</b> Hanya file PDF atau Excel (xls, xlsx) yang boleh diupload.'
            + '<ul><li>' + tolak.join('</li><li>') + '</li></ul>').show();
    } else {
        $('#mu_tolak').hide().empty();
    }
    muRender();
}

function openUploadModal(id, noMemo){
    if (muSedangUpload) { return; }
    muAntrian = [];
    muAdaTersimpan = false;
    $('#id_h_upload').val(id);
    $('#mu_no_memo').text(noMemo ? noMemo : '');
    $('#mu_tolak').hide().empty();
    $('#fileUpload').val('');
    $('#mu_progress').hide().find('.progress-bar').css('width', '0%');
    muRender();
    $('#list_file_upload').html('<div class="mu-kosong"><i class="fa fa-spinner fa-spin"></i> Memuat dokumen...</div>');
    $('#mu_jml_simpan').text('0');
    $('#modalUpload').modal('show');
    loadFile(id);
}

function uploadFile(){
    if (muSedangUpload) { return; }
    var daftar = [];
    $.each(muAntrian, function(i, it){ if (it.status == 'siap' || it.status == 'gagal') { daftar.push(it); } });
    if (daftar.length == 0) {
        Swal.fire({ icon: 'info', title: 'Belum ada file', text: 'Pilih atau tarik file PDF / Excel terlebih dahulu.' });
        return;
    }

    var idh = $('#id_h_upload').val();
    var totalByte = 0, selesaiByte = 0;
    $.each(daftar, function(i, it){ totalByte += it.file.size; it.status = 'siap'; it.persen = 0; it.pesan = ''; });
    var bar = $('#mu_progress').show().find('.progress-bar').css('width', '0%');
    var setBar = function(byte){ bar.css('width', (totalByte > 0 ? Math.min(100, byte * 100 / totalByte) : 100) + '%'); };

    muSedangUpload = true;
    muRender();

    var kirim = function(k){
        if (k >= daftar.length) { selesai(); return; }
        var it = daftar[k];
        it.status = 'proses';
        muRender();

        var fd = new FormData();
        fd.append('id_h', idh);
        fd.append('file[]', it.file, it.file.name);

        $.ajax({
            url: 'upload_file.php',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            xhr: function(){
                var x = $.ajaxSettings.xhr();
                if (x.upload) {
                    x.upload.addEventListener('progress', function(e){
                        if (!e.lengthComputable) { return; }
                        it.persen = Math.min(99, Math.round(e.loaded * 100 / e.total));
                        setBar(selesaiByte + it.file.size * e.loaded / e.total);
                        muRender();
                    });
                }
                return x;
            },
            success: function(res){
                // jawaban upload_file.php ada di baris terakhir ("OK" atau pesan penolakan);
                // peringatan PHP yang mungkin tercetak sebelumnya (HTML) diabaikan
                var baris = $.grep($('<div>').html(String(res)).text().split(/\r?\n/), function(t){ return $.trim(t) != ''; });
                var akhir = baris.length > 0 ? $.trim(baris[baris.length - 1]) : '';
                if (akhir == 'OK') {
                    it.status = 'ok';
                    muAdaTersimpan = true;
                } else {
                    it.status = 'gagal';
                    var awal = it.file.name + ': ';
                    it.pesan = akhir == '' ? 'terjadi kesalahan di server'
                        : (akhir.indexOf(awal) === 0 ? akhir.substr(awal.length) : akhir);
                }
            },
            error: function(x){
                it.status = 'gagal';
                it.pesan = 'koneksi ke server gagal' + (x.status ? ' (kode ' + x.status + ')' : '');
            },
            complete: function(){
                selesaiByte += it.file.size;
                setBar(selesaiByte);
                kirim(k + 1);
            }
        });
    };

    var selesai = function(){
        muSedangUpload = false;
        var ok = 0, gagal = 0;
        $.each(daftar, function(i, it){ if (it.status == 'ok') { ok++; } else { gagal++; } });
        // file yang berhasil pindah ke daftar "Dokumen tersimpan"
        muAntrian = $.grep(muAntrian, function(it){ return it.status != 'ok'; });
        $('#mu_progress').hide();
        muRender();
        loadFile(idh);

        if (gagal == 0) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: ok + ' file berhasil diupload'
            }).then(function(){
                location.reload();
            });
        } else {
            Swal.fire({
                icon: ok > 0 ? 'warning' : 'error',
                title: ok > 0 ? 'Sebagian file gagal' : 'Upload gagal',
                html: (ok > 0 ? ok + ' file berhasil diupload, ' : '') + gagal + ' file gagal.<br>'
                    + 'Keterangannya ada di daftar file. Perbaiki atau hapus file yang gagal, lalu klik Upload lagi.'
            });
        }
    };

    kirim(0);
}

function loadFile(id){

    $.ajax({
        url: 'load_file.php',
        type: 'POST',
        data: {id_h:id},
        success: function(res){
            $('#list_file_upload').html(res);
            $('#mu_jml_simpan').text($('#list_file_upload .file-item-clean').length);
        },
        error: function(){
            $('#list_file_upload').html('<div class="mu-kosong">Daftar dokumen gagal dimuat</div>');
        }
    });

}

$(document).on('change', '#fileUpload', function(){
    muTambah(this.files);
    $(this).val('');      // supaya file yang sama bisa dipilih lagi
});
$(document).on('dragenter dragover', '#mu_drop', function(e){
    e.preventDefault();
    e.stopPropagation();
    if (!muSedangUpload) { $(this).addClass('mu-drop-aktif'); }
});
$(document).on('dragleave dragend', '#mu_drop', function(){
    $(this).removeClass('mu-drop-aktif');
});
$(document).on('drop', '#mu_drop', function(e){
    e.preventDefault();
    e.stopPropagation();
    $(this).removeClass('mu-drop-aktif');
    var dt = e.originalEvent.dataTransfer;
    if (dt && dt.files) { muTambah(dt.files); }
});
// file yang dilepas di luar area pilih file jangan sampai membuka file itu di tab ini
$(document).on('dragover drop', '#modalUpload', function(e){
    e.preventDefault();
});
$(document).on('click', '#mu_drop', function(e){
    if (muSedangUpload) { e.preventDefault(); }
});
$(document).on('click', '.mu-item-hapus', function(){
    if (muSedangUpload) { return; }
    muAntrian.splice(parseInt($(this).attr('data-i'), 10), 1);
    muRender();
});
$(document).on('click', '#mu_hapus_semua', function(e){
    e.preventDefault();
    if (muSedangUpload) { return; }
    muAntrian = [];
    $('#mu_tolak').hide().empty();
    muRender();
});
$(document).on('hide.bs.modal', '#modalUpload', function(e){
    if (muSedangUpload && e.target === this) { return false; }    // tunggu upload selesai
});
$(document).on('hidden.bs.modal', '#modalUpload', function(e){
    if (muAdaTersimpan && e.target === this) { location.reload(); }  // jumlah lampiran di daftar memo ikut berubah
});

$(document).on('click', '.btn-cancel-file', function(e){
    e.preventDefault();
    e.stopPropagation();

    let id = $(this).data('id');

    Swal.fire({
        title: 'Yakin cancel file ini?',
        text: "Status file akan diubah menjadi CANCEL",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Cancel!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {

            $.ajax({
                url: 'cancel_file.php',
                type: 'POST',
                data: { id: id },
                success: function(res){

                    if(res.trim() == "OK"){
                        Swal.fire(
                            'Berhasil!',
                            'File sudah di-cancel.',
                            'success'
                        ).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire(
                            'Gagal!',
                            'Tidak bisa update status.',
                            'error'
                        );
                    }

                },
                error: function(){
                    Swal.fire(
                        'Error!',
                        'Terjadi kesalahan server.',
                        'error'
                    );
                }
            });

        }
    });

});





/* ------------------------------------------------------------------
   Dropdown attachment ada di dalam .dataTables_scrollBody yang
   overflow-nya auto (karena scrollX/scrollY), jadi menu-nya terpotong.
   Solusi: saat dibuka, menu dipindah sementara ke <body> dan diposisikan
   fixed mengikuti tombolnya. Saat ditutup, dikembalikan ke tempat semula.
------------------------------------------------------------------- */
$(function () {

  var $menu = null;   // menu yang sedang mengambang
  var $home = null;   // parent aslinya

  function placeMenu($btn) {
    if (!$menu) return;

    var r  = $btn[0].getBoundingClientRect();
    var mw = $menu.outerWidth();
    var mh = $menu.outerHeight();
    var pad = 8;

    // rata kanan terhadap tombol, lalu jaga tetap di dalam layar
    var left = r.right - mw;
    if (left + mw > window.innerWidth - pad) left = window.innerWidth - mw - pad;
    if (left < pad) left = pad;

    // buka ke bawah; kalau tidak muat, balik ke atas
    var top = r.bottom + 2;
    if (top + mh > window.innerHeight - pad) {
      var up = r.top - mh - 2;
      top = (up >= pad) ? up : Math.max(pad, window.innerHeight - mh - pad);
    }

    $menu.css({ top: top + 'px', left: left + 'px' });
  }

  function restoreMenu() {
    if (!$menu) return;
    if ($home && $home.length) {
      $menu.removeClass('file-dropdown-floating').css({ top: '', left: '' }).appendTo($home);
    } else {
      $menu.remove();
    }
    $menu = null;
    $home = null;
  }

  $(document).on('show.bs.dropdown', '.file-dd', function () {
    restoreMenu(); // jaga-jaga kalau ada sisa yang belum tertutup

    var $grp = $(this);
    $home = $grp;
    $menu = $grp.children('.custom-dropdown');
    $menu.addClass('file-dropdown-floating').appendTo('body');
    placeMenu($grp.children('[data-toggle="dropdown"]'));
  });

  $(document).on('hide.bs.dropdown', '.file-dd', function () {
    restoreMenu();
  });

  // posisi fixed tidak ikut bergeser saat di-scroll, jadi tutup saja
  function closeOpenMenu() {
    if (!$menu) return;
    $('.file-dd.open').removeClass('open')
                      .find('[data-toggle="dropdown"]').attr('aria-expanded', 'false');
    restoreMenu();
  }

  // scroll tidak bubble, jadi pakai listener fase capture supaya
  // scroll di .dataTables_scrollBody ikut tertangkap
  document.addEventListener('scroll', closeOpenMenu, true);
  $(window).on('resize', closeOpenMenu);
  $(document).on('draw.dt', closeOpenMenu);

});
    </script>

    <script>
      $(function () {
    //Initialize Select2 Elements
    $(".select2").select2();

    //Date picker
    $('#datepicker1').datepicker
    ({  format: "dd M yyyy",
      autoclose: true
    });

    $('#datepickerto').datepicker
    ({  format: "dd M yyyy",
      autoclose: true
    });

    $('#datepicker1_memo').datepicker
    ({  format: "dd M yyyy",
      autoclose: true,
      startDate : "01-11-2025",
    });

    $('#tgl_invoice').datepicker
    ({  format: "dd M yyyy",
      autoclose: true,
      startDate : "01-11-2025",
    });

    $('#tgl_kontrabon').datepicker
    ({  format: "dd M yyyy",
      autoclose: true,
      startDate : "01-11-2025",
    });
    //Date picker
    $('#datepicker2').datepicker
    ({  format: "dd M yyyy",
      autoclose: true
    });
    //Date picker
    $('#datepicker3').datepicker
    ({  format: "dd M yyyy",
      autoclose: true
    });
    //Date picker
    $('#datepicker4').datepicker
    ({  format: "dd M yyyy",
      autoclose: true
    });
  });
  // tabel
  $(function () {
    $("#example1").DataTable();
    $('#example2').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false
    });
  });
  //Datatable fix header
  // $(document).ready(function() {
  //   var table = $('#examplefix').DataTable({
  //     scrollY: "300px",
  //       scrollX: true, // ✅ ini yang ditambahkan
  //       scrollCollapse: true,
  //       paging: true,
  //       pageLength: 20,
  //       fixedColumns: {
  //         leftColumns: 1,
  //         rightColumns: 1
  //       }
  //     });
  // });

  $(document).ready(function() {
  var table = $('#examplefix').DataTable({
    scrollX: true,
    scrollY: "400px",
    scrollCollapse: true,
    autoWidth: false,
    responsive: false,   // JANGAN pakai responsive:true kalau menggunakan FixedColumns
    paging: true,
    pageLength: 20,
    fixedColumns: {
      leftColumns: 1,
      rightColumns: 0
    }
  });

  // adjust & relayout supaya ukuran kolom dihitung ulang
  table.columns.adjust().draw();
  if ( table.fixedColumns ) {
    table.fixedColumns().relayout();
  }

  // juga saat resize window
  $(window).on('resize', function(){
    table.columns.adjust();
    if ( table.fixedColumns ) table.fixedColumns().relayout();
  });
});


  //Datatable fix header no search and pagination
  $(document).ready(function () {
    var table = $('#tbl_dok_pab').DataTable({
      scrollX: true, 
        scrollY: "300px",         // Atur tinggi scrollable
        scrollCollapse: true,     // Scroll collapsible jika data lebih sedikit
        paging: false,            // Nonaktifkan paginasi
        searching: true,          // Aktifkan pencarian
        fixedColumns: {
            leftColumns: 1,       // Kolom kiri tetap
            rightColumns: 1       // Kolom kanan tetap
          },
        // Pastikan tidak ada row grouping atau fitur child rows
        responsive: false,        // Nonaktifkan fitur responsive
        info: false               // Nonaktifkan informasi tambahan di footer
      });
  });


  $(document).ready(function() {
    var table = $('#tbl_memo').DataTable
    ({  scrollY: "300px",
      scrollCollapse: true,
      paging: true,
      pageLength: 1000,
      fixedColumns:   
      { leftColumns: 1,
        rightColumns: 1
      }
    });
  });

  $(document).ready(function() {
    var table = $('#tbl_transfer').DataTable
    ({  scrollY: "300px",
      scrollCollapse: true,
      paging: true,
      pageLength: 1000,
      fixedColumns:   
      { leftColumns: 1,
        rightColumns: 1
      }
    });
  });

  $(document).ready(function() {
    var table = $('#tbl_app_transfer').DataTable
    ({  scrollY: "300px",
      scrollCollapse: true,
      paging: true,
      pageLength: 1000,
      fixedColumns:   
      { leftColumns: 1,
        rightColumns: 1
      }
    });
  });

  $(document).ready(function() {
    var table = $('#examplememo').DataTable
    ({  paging: false,
      ordering: true,
      info: false,
      scrollY:        "300px",
      scrollX:        true,
      scrollCollapse: true,
      paging:         false,
      columnDefs: [
      { width: '20%', targets: 0 }
      ], 
    });
  });


  
  //Datatable fix header no search and pagination
  $(document).ready(function() {
    var table = $('#examplefix2').DataTable
    ({  scrollY: "300px",
      scrollCollapse: true,
      paging: false,
      searching: false,
      fixedColumns:   
      { leftColumns: 1,
        rightColumns: 1
      }
    });
  });

function clearTableTransfer() {
    $('#tbl_transfer tbody').empty();
}


  // tabel dengan grand total
  $(document).ready(function() {
    $('#example').DataTable(
      { "footerCallback": function ( row, data, start, end, display ) {
        var api = this.api(), data;
      // Remove the formatting to get integer data for summation
      var intVal = function ( i ) 
      { return typeof i === 'string' ?
      i.replace(/[\$,]/g, '')*1 :
      typeof i === 'number' ?
      i : 0;
    };
      // Total over all pages
      total = api
      <?PHP 
      if ($mode=="FG")
        { echo ".column(7)"; }
      else 
        { echo ".column(5)"; }
      ?>
      .data()
      .reduce( function (a, b) 
      { 
        return intVal(a) + intVal(b);
      }, 0 );
      // Total over this page
      pageTotal = api
      <?PHP 
      if ($mode=="FG")
        { echo ".column(7,{page: 'current'})"; }
      else
        { echo ".column(5,{page: 'current'})"; }
      ?>
      .data()
      .reduce( function (a, b) 
      {
        return intVal(a) + intVal(b);
      },0);
      // Update footer
      <?PHP
      if ($mode=="FG")
        { echo "$(api.column(7).footer()).html("; }
      else
        { echo "$(api.column(5).footer()).html("; }
      ?>
      pageTotal +' ( '+ total +' total)'
      );
  }
});
});
</script>
</body>
</html>
