<?php
// file: templates/edit-phieu-giam-sat-san-luong.php
// các biến đã có sẵn từ class: $thoi_gian_ngay, $thoi_gian_gio, $nguoi_gs, $so_dang_ky, $cong_suat, $chieu_dai, $gpkt, $thoi_han_den, $chu_tau, $sdt, $dia_chi, $tong_kb, $tong_gs, $ghi_chu_chung, $rows
?>
<style>
  .qlslts-form {
    border:1px solid #e5e5e5;
    padding:12px 12px 4px;
    background:#fff;
  }
  .qlslts-group-title {
    font-weight:600;
    margin:6px 0 4px;
  }
  .qlslts-row-2 {
    display:grid;
    grid-template-columns: repeat(2, minmax(260px, 1fr));
    column-gap:20px;
  }
  .qlslts-field {
    display:flex;
    align-items:center;
    gap:8px;
    margin-bottom:6px;
  }
  .qlslts-field label {
    width:150px;
    font-weight:500;
  }
  .qlslts-field input[type="text"],
  .qlslts-field input[type="number"],
  .qlslts-field input[type="date"] {
    flex:1;
  }
  .qlslts-field-full {
    display:flex;
    gap:8px;
    margin-bottom:6px;
  }
  .qlslts-field-full label {
    width:150px;
    font-weight:500;
  }
  .qlslts-field-full input,
  .qlslts-field-full textarea {
    flex:1;
  }
  table.qlslts-species { width:100%; border-collapse:collapse; margin-top:10px; }
  table.qlslts-species th, table.qlslts-species td { border:1px solid #ccc; padding:4px; }
  /* Cảnh báo chênh lệch trên 20% */
  .row-red-alert td { background-color: #fff1f1 !important; }
  .row-red-alert input { color: #eb2f06 !important; border-color: #ff7675 !important; font-weight: bold; }
  .bg-yellow-alert { background-color: #ffff00 !important; color: #000 !important; font-weight: bold !important; }

  /* Tạo tam giác đỏ góc ô kiểu Excel */
 .excel-mark { position: relative; }
 .excel-mark::after {
 content: "";
 position: absolute;
 top: 0;
 right: 0;
 width: 0;
 height: 0;
 border-style: solid;
 border-width: 0 8px 8px 0;
 border-color: transparent #ff0000 transparent transparent;
 pointer-events: none;
 }

 /* =======================================================
TỐI ƯU GIAO DIỆN MOBILE (CARD VIEW) CHO TRANG CHỈNH SỬA
======================================================= */
 @media (max-width: 760px) {
 /* Chuyển các hàng thông tin chung thành 1 cột, nhãn nằm trên ô nhập liệu */
 .qlslts-row-2 { grid-template-columns: 1fr; column-gap: 0; }
 .qlslts-field, .qlslts-field-full { flex-direction: column; align-items: flex-start; margin-bottom: 12px; }
 .qlslts-field label, .qlslts-field-full label { width: 100%; margin-bottom: 6px; color: #1a3a5c; }
 .qlslts-field input[type="text"], .qlslts-field input[type="number"], .qlslts-field input[type="date"], .qlslts-field-full input, .qlslts-field-full textarea { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }

 /* BIẾN BẢNG SẢN LƯỢNG THÀNH CARD VIEW XẾP DỌC 100% TRÁNH TRÀN VIỀN */
 table.qlslts-species { border: none; }
 table.qlslts-species, table.qlslts-species tbody { display: block; width: 100%; box-sizing: border-box; }
 table.qlslts-species thead { display: none; } /* Ẩn tiêu đề ngang */
 
 table.qlslts-species tr { display: flex; flex-direction: column; width: 100%; box-sizing: border-box; border: 2px solid #1a3a5c; border-radius: 8px; margin-bottom: 16px; overflow: hidden; }
 table.qlslts-species td { display: flex; flex-direction: column; width: 100%; box-sizing: border-box; border: none; border-bottom: 1px dotted #ccc; padding: 10px 14px; }
 table.qlslts-species td:last-child { border-bottom: none; }

 /* 1. STT (Làm nền xanh giống tiêu đề thẻ) */
 table.qlslts-species td:nth-child(1) { background: #1a3a5c; color: #fff; font-weight: bold; flex-direction: row; justify-content: space-between; font-size: 14pt; padding: 12px 14px; }
 table.qlslts-species td:nth-child(1)::before { content: "DÒNG SỐ: "; color: #c5d4e3; font-weight: normal; font-size: 11pt; }

 /* 2. Tên loài */
 table.qlslts-species td:nth-child(2)::before { content: "Tên loài thủy sản:"; font-weight: bold; color: #1a3a5c; margin-bottom: 6px; font-size: 11pt; }
 table.qlslts-species td:nth-child(2) input { width: 100%; box-sizing: border-box; padding: 8px; font-size: 12pt; border: 1px solid #ccc; border-radius: 4px; }

 /* 3. SL Khai báo */
 table.qlslts-species td:nth-child(3)::before { content: "Sản lượng khai báo (kg):"; font-weight: bold; color: #1a3a5c; margin-bottom: 6px; font-size: 11pt; }
 table.qlslts-species td:nth-child(3) input { width: 100%; box-sizing: border-box; padding: 8px; font-size: 12pt; border: 1px solid #ccc; border-radius: 4px; }

 /* 4. SL Giám sát */
 table.qlslts-species td:nth-child(4)::before { content: "Sản lượng giám sát (kg):"; font-weight: bold; color: #1a3a5c; margin-bottom: 6px; font-size: 11pt; }
 table.qlslts-species td:nth-child(4) input { width: 100%; box-sizing: border-box; padding: 8px; font-size: 12pt; border: 1px solid #ccc; border-radius: 4px; }

 /* 5. Ghi chú */
 table.qlslts-species td:nth-child(5)::before { content: "Ghi chú:"; font-weight: bold; color: #1a3a5c; margin-bottom: 6px; font-size: 11pt; }
 table.qlslts-species td:nth-child(5) input { width: 100%; box-sizing: border-box; padding: 8px; font-size: 12pt; border: 1px solid #ccc; border-radius: 4px; }

 /* 6. Xóa dòng */
 table.qlslts-species td:nth-child(6) { flex-direction: row; align-items: center; justify-content: space-between; background: #fff5f5; }
 table.qlslts-species td:nth-child(6)::before { content: "Xóa dòng này?"; font-weight: bold; color: #c0392b; font-size: 11pt; }
 table.qlslts-species td:nth-child(6) input[type="checkbox"] { transform: scale(1.4); margin-right: 5px; }
 }
</style>

<div class="qlslts-form">
  <div class="qlslts-group-title">Thông tin giám sát</div>
  <div class="qlslts-row-2">
    <div class="qlslts-field">
      <label>Thời gian (giờ:phút):</label>
      <input type="text" name="qlslts_thoi_gian_gio" value="" placeholder="hh:mm">
    </div>
    <div class="qlslts-field">
      <label>Ngày giám sát:</label>
      <input type="date" name="qlslts_thoi_gian_ngay" value="<?php echo esc_attr($thoi_gian_ngay); ?>">
    </div>

    <div class="qlslts-field" style="grid-column:1 / span 2;">
      <label>Người giám sát:</label>
      <input type="text" name="qlslts_nguoi_gs" value="<?php echo esc_attr($nguoi_gs); ?>">
    </div>
  </div>

  <div class="qlslts-group-title" style="margin-top:10px;">2. Giám sát tàu cá bốc dỡ thủy sản</div>
  <div class="qlslts-row-2">
    <div class="qlslts-field">
      <label>Số đăng ký tàu:</label>
      <input id="so_dang_ky" type="text" name="qlslts_so_dk" value="<?php echo esc_attr($so_dang_ky); ?>">
    </div>

    <div class="qlslts-field">
      <label>Công suất tàu (KW):</label>
      <input id="cong_suat_tau" type="text" name="qlslts_cong_suat" value="<?php echo esc_attr($cong_suat); ?>">
    </div>

    <div class="qlslts-field">
      <label>Chiều dài tàu (m):</label>
      <input id="chieu_dai_tau" type="text" name="qlslts_chieu_dai" value="<?php echo esc_attr($chieu_dai); ?>">
    </div>

    <div class="qlslts-field">
      <label>Giấy phép khai thác:</label>
      <input id="giay_phep_khai_thac" type="text" name="qlslts_gpkt" value="<?php echo esc_attr($gpkt); ?>">
    </div>

    <div class="qlslts-field">
      <label>Thời hạn đến:</label>
      <input id="thoi_han_den" type="text" name="qlslts_thoi_han" value="<?php echo esc_attr($thoi_han_den); ?>">
    </div>

    <div class="qlslts-field">
      <label>Chủ tàu/Thuyền trưởng:</label>
      <input id="chu_tau" type="text" name="qlslts_chu_tau" value="<?php echo esc_attr($chu_tau); ?>">
    </div>

    <div class="qlslts-field">
      <label>Số điện thoại:</label>
      <input id="so_dien_thoai" type="text" name="qlslts_sdt" value="<?php echo esc_attr($sdt); ?>">
    </div>

    <div class="qlslts-field" style="grid-column:1 / span 2;">
      <label>Địa chỉ:</label>
      <input id="dia_chi" type="text" name="qlslts_dia_chi" value="<?php echo esc_attr($dia_chi); ?>">
    </div>
  </div>

  <div class="qlslts-group-title" style="margin-top:10px;">3. Kết quả giám sát</div>
  <table class="qlslts-species" id="qlslts-species-table">
    <thead>
      <tr>
        <th style="width:30px;">#</th>
        <th>Tên loài</th>
        <th style="width:130px;">SL khai báo (kg)</th>
        <th style="width:130px;">SL giám sát (kg)</th>
        <th>Ghi chú</th>
        <th style="width:60px;">Xóa?</th>
      </tr>
    </thead>
    <tbody>
    <?php
    if ( ! empty($rows) ) {
        $stt = 1;
        foreach ( $rows as $r ) { ?>
            <tr>
              <td><?php echo $stt++; ?></td>
              <td>
                <input type="hidden" name="qlslts_species_id[]" value="<?php echo esc_attr($r['id']); ?>">
                <input type="text" name="qlslts_ten_loai[]" value="<?php echo esc_attr($r['ten_loai']); ?>">
              </td>
              <td><input type="number" step="0.01" name="qlslts_sl_kb[]" value="<?php echo esc_attr($r['sl_khai_bao']); ?>"></td>
              <td><input type="number" step="0.01" name="qlslts_sl_gs[]" value="<?php echo esc_attr($r['sl_giam_sat']); ?>"></td>
              <td><input type="text" name="qlslts_ghi_chu[]" value="<?php echo esc_attr($r['ghi_chu']); ?>"></td>
              <td style="text-align:center;">
                <input type="checkbox" name="qlslts_delete_row[]" value="<?php echo esc_attr($r['id']); ?>">
              </td>
            </tr>
    <?php   }
    }
    ?>
      <!-- dòng trống để thêm -->
      <tr>
        <td>+</td>
        <td>
          <input type="hidden" name="qlslts_species_id[]" value="0">
          <input type="text" name="qlslts_ten_loai[]" value="">
        </td>
        <td><input type="number" step="0.01" name="qlslts_sl_kb[]" value=""></td>
        <td><input type="number" step="0.01" name="qlslts_sl_gs[]" value=""></td>
        <td><input type="text" name="qlslts_ghi_chu[]" value=""></td>
        <td></td>
      </tr>
    </tbody>
  </table>

  <div class="qlslts-row-2" style="margin-top:10px;">
    <div class="qlslts-field">
      <label>Tổng khai báo (kg):</label>
      <input type="number" step="0.01" name="qlslts_tong_kb" value="<?php echo esc_attr($tong_kb); ?>" readonly>
    </div>
    <div class="qlslts-field">
      <label>Tổng giám sát (kg):</label>
      <input type="number" step="0.01" name="qlslts_tong_gs" value="<?php echo esc_attr($tong_gs); ?>" readonly>
    </div>
  </div>

  <div class="qlslts-field-full" style="margin-top:6px;">
    <label>Ghi chú chung:</label>
    <textarea name="qlslts_ghi_chu_chung" rows="3"><?php echo esc_textarea($ghi_chu_chung); ?></textarea>
  </div>
</div>
<script type="text/javascript">
jQuery(document).ready(function($) {
    // 1. Hàm tính tổng sản lượng
    function calculateQLSLTSTotals() {
        var totalKB = 0;
        var totalGS = 0;
        // Nội dung cảnh báo cho dòng và tổng theo yêu cầu
        const rowAlertMsg   = "TỶ LỆ CHÊNH LỆCH giữa Sản lượng giám sát với Sản lượng khai báo VƯỢT QUÁ 20%";
        const totalAlertMsg = "TỶ LỆ CHÊNH LỆCH giữa Tổng sản lượng giám với và Tổng sản lượng khai báo VƯỢT QUÁ 20%";

        // Duyệt từng dòng trong bảng để tính toán và cảnh báo
        $('#qlslts-species-table tbody tr').each(function() {
            var row = $(this);
            var inKb = row.find('input[name="qlslts_sl_kb[]"]');
            var inGs = row.find('input[name="qlslts_sl_gs[]"]');
            
            var valKb = parseFloat(inKb.val()) || 0;
            var valGs = parseFloat(inGs.val()) || 0;
            totalKB += valKb;
            totalGS += valGs;

            // Cảnh báo dòng > 20%
            if (valKb > 0) {
                let d = Math.abs((valKb - valGs) / valKb) * 100;
                if (d > 20) {
                    row.addClass('row-red-alert');
                    inKb.parent().addClass('excel-mark');
                    inGs.parent().addClass('excel-mark');
                    // Áp dụng nội dung cảnh báo dòng
                    inKb.attr('title', rowAlertMsg);
                    inGs.attr('title', rowAlertMsg);
                } else {
                    row.removeClass('row-red-alert');
                    inKb.parent().removeClass('excel-mark');
                    inGs.parent().removeClass('excel-mark');
                    inKb.removeAttr('title');
                    inGs.removeAttr('title');
                }
            }
        });

        // Cập nhật kết quả vào ô Tổng
        $('input[name="qlslts_tong_kb"]').val(totalKB.toFixed(2));
        $('input[name="qlslts_tong_gs"]').val(totalGS.toFixed(2));

        // Tính và cảnh báo chênh lệch tổng
        let totalDiff = totalKB > 0 ? Math.abs((totalKB - totalGS) / totalKB) * 100 : 0;
        
        // Cập nhật cảnh báo cho ô phần trăm tổng
        var percentInput = $('#qlslts_percent_total'); 
        if(totalDiff > 20) {
            percentInput.addClass('bg-yellow-alert').parent().addClass('excel-mark');
            // Áp dụng nội dung cảnh báo tổng
            percentInput.attr('title', totalAlertMsg);
        } else {
            percentInput.removeClass('bg-yellow-alert').parent().removeClass('excel-mark');
            percentInput.removeAttr('title');
        }
    }

    // 2. Kích hoạt tính toán khi người dùng thay đổi số liệu trực tiếp
    $(document).on('input', 'input[name="qlslts_sl_kb[]"], input[name="qlslts_sl_gs[]"]', function() {
        calculateQLSLTSTotals();
    });

    // 3. QUYẾT ĐỊNH: Chạy hàm tính toán ngay khi mở trang
    // Thêm một khoảng trễ 500ms để đảm bảo dữ liệu từ database đã đổ hết vào các ô input
    setTimeout(function() {
        calculateQLSLTSTotals();
    }, 500);
});
</script>