/**
 * qlslts-form-gssl.js - Logic dành riêng cho Phiếu Giám sát Sản lượng
 * Bao gồm: Tính toán tổng, đồng bộ chữ ký, và Validation/Chặn submit
 */

// === 1. TÍNH TOÁN SẢN LƯỢNG VÀ CHÊNH LỆCH ===
(function(){
 const kbOut = document.getElementById('gssl-tong-kb');
 const gsOut = document.getElementById('gssl-tong-gs');
 const kbHid = document.getElementById('tong_khai_bao_hidden');
 const gsHid = document.getElementById('tong_giam-sat_hidden');
 const chenh = document.getElementById('gssl-chenh');

 function recalc(){
 let kb = 0, gs = 0;
 document.querySelectorAll('.gssl-declared').forEach(function(i){
 kb += parseFloat(i.value || 0);
 });
 document.querySelectorAll('.gssl-supervised').forEach(function(i){
 gs += parseFloat(i.value || 0);
 });
 kb = Math.round(kb * 100) / 100;
 gs = Math.round(gs * 100) / 100;

 kbOut.value = kb;
 gsOut.value = gs;
kbHid.value = kb;
 gsHid.value = gs;

 chenh.value = kb > 0
 ? Math.abs( Math.round( ((kb - gs) / kb) * 10000 ) / 100 )
 : 0;
}

 document.addEventListener('input', function(e){
 if (e.target.classList.contains('gssl-declared') || e.target.classList.contains('gssl-supervised')) {
recalc();
 }
});
 recalc();
})();


// === 2. HÀM VALIDATION ===
/**
 * Kiểm tra các trường bắt buộc trên form Phiếu GSSL
 */
function gsslValidateForm() {
 // 1. nhóm thông tin tàu (Kiểm tra và đánh dấu lỗi)
 var requiredIds = [
 'so_dang_ky', 'chieu_dai_tau', 'cong_suat_tau', 'giay_phep_khai_thac',
'thoi_han_den', 'chu_tau', 'so_dien_thoai', 'dia_chi'
];
for (var i = 0; i < requiredIds.length; i++) {
var el = document.getElementById(requiredIds[i]);
if (el && el.value.trim() === '') {
 el.style.border = '2px solid red'; 
 return false;
} else if (el) {
       el.style.border = '';
    }
 }

 // 2. bảng loài: dòng nào có dữ liệu phải đủ 3 trường
var tenArr = document.querySelectorAll('input[name^="loai_thuy_san[ten]"]');
var kbArr = document.querySelectorAll('input[name^="loai_thuy_san[sl_khai_bao]"]');
var gsArr = document.querySelectorAll('input[name^="loai_thuy_san[sl_giam-sat]"]');

var hasFullRow = false;

for (var j = 0; j < tenArr.length; j++) {
 var ten = tenArr[j].value.trim();
var kb = kbArr[j] ? kbArr[j].value.trim() : '';
var gs = gsArr[j] ? gsArr[j].value.trim() : '';
    
    // Xóa border cũ
    tenArr[j].style.border = '';
    if(kbArr[j]) kbArr[j].style.border = '';
    if(gsArr[j]) gsArr[j].style.border = '';

// dòng trống hoàn toàn -> bỏ qua
if (ten === '' && kb === '' && gs === '') {
continue;
}

// điền dở -> thiếu
if (ten === '' || kb === '' || gs === '') {
       if (ten === '') tenArr[j].style.border = '2px solid red';
       if (kb === '' && kbArr[j]) kbArr[j].style.border = '2px solid red';
       if (gs === '' && gsArr[j]) gsArr[j].style.border = '2px solid red';
 return false;
}

hasFullRow = true;
}

 // phải có ít nhất 1 dòng đầy đủ
if (!hasFullRow) {
return false;
}

return true;
}


// === 3. ĐỒNG BỘ CHỮ KÝ, NGƯỜI GIÁM SÁT & XỬ LÝ SỰ KIỆN CHUNG ===
document.addEventListener('DOMContentLoaded', function(){
 // 3.1. Đồng bộ Chủ tàu -> Tên ký Chủ tàu (Tự động in hoa)
 var chuTauInput = document.getElementById('chu_tau');
 var sigChuTau = document.getElementById('ten_chu_tau');

 if (chuTauInput && sigChuTau) {
 var syncSignature = function() {
 sigChuTau.value = chuTauInput.value.toUpperCase();
 };
chuTauInput.addEventListener('input', syncSignature);
 syncSignature(); // Chạy lần đầu nếu đã có dữ liệu
}
  
  // Tự động in hoa tên Người giám sát khi gõ
var sigGS = document.getElementById('ten_nguoi_giam-sat');
if (sigGS) {
 sigGS.addEventListener('input', function(){
 this.value = this.value.toUpperCase();
 });
 }
  
  // 3.2. Đồng bộ Người giám sát/Đơn vị vào trường ẩn (nguoi_giam_sat)
  var form = document.getElementById('qlslts-phieu-giam-sat');
  var nameInput  = document.getElementById('nguoi_gs_name');
  var unitInput  = document.getElementById('nguoi_gs_unit');
  var fullHidden = document.getElementById('nguoi_gs_full');

  if (form && nameInput && unitInput && fullHidden) {
 form.addEventListener('submit', function () {
 var ten = nameInput.value.trim();
  var donvi = unitInput.value.trim();

  // Tự thêm "Cảng cá" nếu người dùng quên
 if (donvi && !donvi.toLowerCase().startsWith("cảng cá")) {
  donvi = "Cảng cá " + donvi;
 }

 if (ten && donvi) {
  fullHidden.value = ten + ' - ' + donvi;
  } else if (ten) {
  fullHidden.value = ten;
 } else {
 fullHidden.value = '';
 }
 });
 }

  // 3.3. Logic chặn submit (Dựa trên Validation) và Pop-up
  var isLoggedIn = form.dataset.isLoggedIn === 'true'; 
  var isAuthorized = form.dataset.isAuthorized === 'true'; 
  var loginPopup = document.getElementById('gssl-login-required');
  var missingPopup = document.getElementById('gssl-missing-data');

  // Xử lý logic submit chính
  if (form && isAuthorized) {
    // Thêm cảnh báo xác nhận LƯU PHIẾU
    form.addEventListener('submit', function(e){
        var ok = confirm('Bạn chắc chắn LƯU PHIẾU không?');
        if (!ok) {
            e.preventDefault();
            return;
        }
    });

    // Thực hiện Validation và chặn Pop-up (sau khi confirm)
 form.addEventListener('submit', function(e){
  if (!isLoggedIn) {
  e.preventDefault();
 if (loginPopup) loginPopup.style.display = 'flex';
  return;
  }

  if (typeof gsslValidateForm === 'function') {
  if (!gsslValidateForm()) {
 e.preventDefault();
  if (missingPopup) missingPopup.style.display = 'flex';
 }
  }
  });
  } else if (form) {
    // chặn mọi submit nếu không có quyền
    form.addEventListener('submit', function(e){
        e.preventDefault();
    });
  }

  // Xử lý các pop-up (login, missing data, save success)
  // 1) chưa login -> bật popup (đã được xử lý bằng PHP)

  // nút đóng popup login
 document.querySelectorAll('.gssl-popup-close').forEach(function(btn){
 btn.addEventListener('click', function(){
 var target = this.getAttribute('data-target');
  var box = document.getElementById(target);
  if (box) box.style.display = 'none';
  });
 });
  
  // giữ lại (missing data)
 var keepBtn = document.getElementById('gssl-missing-keep');
 if (keepBtn) {
 keepBtn.addEventListener('click', function(){
 if (missingPopup) missingPopup.style.display = 'none';
 });
  }

  // thoát (missing data)
 var exitBtn = document.getElementById('gssl-missing-exit');
 if (exitBtn) {
 exitBtn.addEventListener('click', function(){
  var home = this.getAttribute('data-home') || '/';
  window.location.href = home;
  });
  }

});