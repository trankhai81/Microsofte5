<?php
/**
 * Template: templates/print-phieu-giam-sat-san-luong.php
 * Fix: Ép nội dung vừa khít 1 trang A4 và hiện khung bảng đầy đủ.
 */
if ( ! defined('ABSPATH') ) exit;

$MAX_ROWS = 8; 
$data_count = is_array($ket_qua) ? count($ket_qua) : 0;

// TÍNH TOÁN % CHÊNH LỆCH
$kb_val = (float)$tong_kb;
$gs_val = (float)$tong_gs;
$chenh_lech_display = '0 %';
if ($kb_val > 0) {
    $diff = abs($kb_val - $gs_val);
    $chenh_lech_display = number_format(($diff / $kb_val) * 100, 2, ',', '.') . ' %';
} elseif ($gs_val > 0) {
    $chenh_lech_display = '100 %';
}
?>

<style>
/* STYLE HIỂN THỊ CHUNG */
#gssl-print-page {
    font-family: "Times New Roman", Times, serif;
    line-height: 1.3; /* Giảm nhẹ để tiết kiệm diện tích dọc */
    color: #000;
    box-sizing: border-box;
}

/* KHUNG BẢNG SẮC NÉT */
#gssl-kq-table {
    width: 100% !important;
    border-collapse: collapse !important;
    table-layout: fixed !important;
    margin: 10px 0 !important;
    border: 1px solid #000 !important;
}

#gssl-kq-table th, 
#gssl-kq-table td {
    border: 1px solid #000 !important;
    padding: 5px 3px !important; /* Nén padding ô */
    text-align: center;
    font-size: 10pt;
    word-wrap: break-word;
}

#gssl-kq-table th {
    background-color: #f2f2f2 !important;
    font-weight: bold;
    text-transform: uppercase;
    font-size: 9.5pt;
}

/* STYLE RIÊNG KHI IN */
@media print {
    *, *:before, *:after { box-sizing: border-box !important; }

    @page {
        size: A4 portrait;
        margin: 1cm 0.8cm 1cm 1.2cm !important; /* Lề tối ưu cho A4 */
    }

    body { margin: 0 !important; padding: 0 !important; font-size: 10.5pt; }
    .no-print { display: none !important; }

    #gssl-print-page {
        width: 100% !important;
        border: 1px solid #000 !important;
        padding: 8mm 10mm !important; /* Giãn cách lề trong vừa đủ */
    }

    /* Đảm bảo in được màu nền header bảng */
    #gssl-kq-table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    
    /* Ngăn tách rời chữ ký */
    .gssl-sign-block { page-break-inside: avoid !important; }
}
</style>

<div class="qlslts-print">
  <div class="gssl">
    <div id="gssl-print-page">

      <div style="display:flex; justify-content:space-between; margin-bottom: 10px;">
        <div style="text-align: center; line-height: 1.2; font-size: 10pt;">
          BAN QUẢN LÝ CẢNG CÁ NGHỆ AN<br>
          <strong>CẢNG CÁ <?php echo esc_html( mb_strtoupper($cang_ca_name) ); ?></strong>
        </div>
        <div style="text-align:center; line-height: 1.2; font-size: 10pt;">
          <strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong><br>
          <span style="text-decoration: underline; font-weight: bold;">Độc lập - Tự do - Hạnh phúc</span>
        </div>
      </div>

      <div style="text-align:center; font-weight:bold; font-size: 14pt; margin: 15px 0 10px;">
        PHIẾU GIÁM SÁT SẢN LƯỢNG BỐC DỠ QUA CẢNG
      </div>

      <div style="margin-bottom: 10px; text-align: center; font-style: italic;">
  Thời gian: ........ giờ ........ phút, ngày <?php echo $ngay_gs ? date('d', strtotime($ngay_gs)) : '....'; ?> tháng <?php echo $ngay_gs ? date('m', strtotime($ngay_gs)) : '....'; ?> năm <?php echo $ngay_gs ? date('Y', strtotime($ngay_gs)) : date('Y'); ?>
</div>

      <div style="margin-bottom: 10px;">
          <div style="font-weight:bold; margin-bottom: 3px;">1. Người giám sát:</div>
          <div style="display: flex; padding-left: 10px;">
              <div style="width: 50%;">Họ tên: <strong><?php echo esc_html($ten_gs); ?></strong></div>
              <div style="width: 50%;">Chức vụ/Đơn vị: <?php echo esc_html($don_vi_gs); ?></div>
          </div>
      </div>

      <div style="margin-bottom: 10px;">
        <div style="font-weight:bold; margin-bottom: 3px;">2. Giám sát tàu cá bốc dỡ thủy sản:</div>
        <div style="padding-left: 10px;">
            <table style="width:100%; border: none !important; line-height: 1.4;">
              <tr>
                <td style="width:50%; border: none !important;">Số đăng ký tàu: <strong><?php echo esc_html($so_dk); ?></strong></td>
                <td style="border: none !important;">Công suất: <?php echo esc_html($cong_suat); ?> KW</td>
              </tr>
              <tr>
                <td style="border: none !important;">Chiều dài tàu: <?php echo esc_html($chieu_dai); ?> m</td>
                <td style="border: none !important;">Giấy phép khai thác: <?php echo esc_html($gpkt); ?></td>
              </tr>
              <tr>
                <td style="border: none !important;">Thời hạn đến: <?php echo $thoi_han_den ? esc_html(date('d/m/Y', strtotime($thoi_han_den))) : ''; ?></td>
                <td style="border: none !important;">Số điện thoại: <?php echo esc_html($sdt); ?></td>
              </tr>
              <tr>
                <td colspan="2" style="border: none !important;">Chủ tàu/Thuyền trưởng: <strong><?php echo esc_html($chu_tau); ?></strong></td>
              </tr>
              <tr>
                <td colspan="2" style="border: none !important;">Địa chỉ: <?php echo esc_html($dia_chi); ?></td>
              </tr>
            </table>
        </div>
      </div>

      <div style="margin-bottom: 10px;">
        <div style="font-weight:bold; margin-bottom: 5px;">3. Kết quả giám sát:</div>
        <table id="gssl-kq-table">
          <thead>
            <tr>
              <th style="width: 7%;">TT</th>
              <th style="width: 38%;">Tên loài thủy sản</th>
              <th style="width: 17%;">Sản lượng <br>khai báo (kg)</th>
              <th style="width: 17%;">Sản lượng <br>giám sát (kg)</th>
              <th style="width: 21%;">Ghi chú</th>
            </tr>
          </thead>
          <tbody>
          <?php
          for ($i = 0; $i < $MAX_ROWS; $i++):
              $stt = $i + 1;
              $loai = isset($ket_qua[$i]) ? $ket_qua[$i] : null;
              $ten = $loai ? esc_html($loai['ten_loai']) : '';
              $sl_kb = $loai ? (float)$loai['sl_khai_bao'] : 0;
              $sl_gs = $loai ? (float)$loai['sl_giam_sat'] : 0;
              $ghi_chu = $loai ? esc_html($loai['ghi_chu']) : '';
              $kb_display = ($sl_kb > 0) ? number_format($sl_kb, 0, ',', '.') : '';
              $gs_display = ($sl_gs > 0) ? number_format($sl_gs, 0, ',', '.') : '';
          ?>
            <tr style="height: 30px;"> <td><?php echo $stt; ?></td>
              <td style="text-align: left; padding-left: 5px;"><?php echo $ten; ?></td>
              <td style="text-align: right; padding-right: 5px;"><?php echo $kb_display; ?></td>
              <td style="text-align: right; padding-right: 5px;"><?php echo $gs_display; ?></td>
              <td style="font-size: 8.5pt; text-align: left; padding-left: 3px;"><?php echo $ghi_chu; ?></td>
            </tr>
          <?php endfor; ?>
          </tbody>
          <tfoot>
            <tr style="font-weight:bold; height: 30px;">
              <td colspan="2" style="text-align:right; padding-right: 10px;">TỔNG CỘNG</td>
              <td style="text-align:right; padding-right: 5px;"><?php echo number_format((float)$tong_kb, 0, ',', '.'); ?></td>
              <td style="text-align:right; padding-right: 5px;"><?php echo number_format((float)$tong_gs, 0, ',', '.'); ?></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div style="font-size: 10pt; margin: 10px 0;">
        <div style="margin-bottom: 3px;"><strong>- Chênh lệch sản lượng (%): </strong><span><?php echo $chenh_lech_display; ?></span></div>
        <div><strong>- Ghi chú chung: </strong><span><?php echo !empty($ghi_chu_chung) ? esc_html($ghi_chu_chung) : '.......................................................................................'; ?></span></div>
      </div>

      <div class="gssl-sign-block" style="display:flex; justify-content:space-between; margin-top: 25px;">
        <div style="text-align:center; width:45%;">
          <strong style="text-transform: uppercase;">Chủ tàu/Thuyền trưởng</strong><br>
          <em style="font-size: 8.5pt;">(Ký, ghi rõ họ tên)</em>
          <div style="height: 65px;"></div> <strong style="font-size: 10.5pt;"><?php echo esc_html($chu_tau); ?></strong>
        </div>
        <div style="text-align:center; width:45%;">
          <strong style="text-transform: uppercase;">Người giám sát</strong><br>
          <em style="font-size: 8.5pt;">(Ký, ghi rõ họ tên)</em>
          <div style="height: 65px;"></div> <strong style="font-size: 10.5pt;"><?php echo esc_html($ten_gs); ?></strong>
        </div>
      </div>

    </div>

    <p class="no-print" style="margin-top: 20px; text-align: center;">
      <button type="button" onclick="window.print();" style="padding: 10px 25px; background: #0073aa; color: #fff; border: none; cursor: pointer; border-radius: 4px; font-weight: bold;">IN PHIẾU GIÁM SÁT</button>
    </p>

  </div>
</div>