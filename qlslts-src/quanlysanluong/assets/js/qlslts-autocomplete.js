// qlslts-autocomplete.js
// Rewritten to preserve all original behaviors and add centered modal XEM/IN/ĐÓNG for "Biên bản rời cảng"
// Compatible, non-intrusive, vanilla JS
(function () {
  "use strict";

  // =========================
  // === Config / selectors ==
  // =========================

  // === ID các ô thông tin tàu (chuẩn gốc, phục vụ Phiếu giám sát, v.v.) ===
  var F = {
    so_dang_ky:         '#so_dang_ky',
    cong_suat_tau:      '#cong_suat_tau',
    chieu_dai_tau:      '#chieu_dai_tau',
    giay_phep_khai_thac:'#giay_phep_khai_thac',
    thoi_han_den:       '#thoi_han_den',
    chu_tau:            '#chu_tau',
    so_dien_thoai:      '#so_dien_thoai',
    dia_chi:            '#dia_chi',       // form Phiếu giám sát
    nghe_chinh:         '#nghe_chinh'    // form cũ (nếu có)
  };

  var TIME_ONE = '#thoi_gian_day_du';
  var TIME_NAMES = { date: 'thoi_gian_ngay', hour: 'thoi_gian_gio', minute: 'thoi_gian_phut' };
  var TIME_IDS = { date: 'NGÀY', hour: 'GIỜ', minute: 'PHÚT' };

  // expose F globally for compatibility (if not already)
  try { if (!window.F) window.F = F; } catch (e) {}

  // =========================
  // === Small utilities ====
  // =========================
  function $(sel) { try { return document.querySelector(sel); } catch (e) { return null; } }
  function qa(sel) { try { return Array.prototype.slice.call(document.querySelectorAll(sel)); } catch (e) { return []; } }
  function setValBySelector(sel, v) {
    if (!sel) return;
    try {
      var el = document.querySelector(sel);
      if (el) el.value = (v == null ? '' : String(v));
    } catch (e) {}
  }
  function pad2(n) { return (n < 10 ? '0' + n : '' + n); }
  function normSDK(s) { return (s || '').toUpperCase().replace(/\s+/g, ''); }

  // format yyyy-mm-dd or yyyy/mm/dd -> dd/mm/yyyy
  function formatDateSafe(input) {
    if (!input) return '';
    var s = String(input).trim();
    var t = s.indexOf('T'); if (t > 0) s = s.slice(0, t);
    var m = s.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/);
    if (m) return pad2(m[3]) + '/' + pad2(m[2]) + '/' + m[1];
    if (/^\d{1,2}\/\d{1,2}\/\d{4}$/.test(s)) return s;
    return s;
  }

  // =========================
  // === Time autofill ======
  // =========================
  function applyLocalTimeToSingleField() {
    var el = $(TIME_ONE);
    if (!el || el.value) return;
    var now = new Date();
    el.value =
      pad2(now.getHours()) + ' giờ ' +
      pad2(now.getMinutes()) + ' phút ngày ' +
      pad2(now.getDate()) + '/' +
      pad2(now.getMonth() + 1) + '/' +
      now.getFullYear();
  }

  function applyLocalTimeFallbackTriple() {
    var dateEl = document.querySelector('input[name="' + TIME_NAMES.date + '"]') || document.getElementById(TIME_IDS.date);
    var hEl = document.querySelector('input[name="' + TIME_NAMES.hour + '"]') || document.getElementById(TIME_IDS.hour);
    var mEl = document.querySelector('input[name="' + TIME_NAMES.minute + '"]') || document.getElementById(TIME_IDS.minute);
    if (!dateEl && !hEl && !mEl) return;
    var now = new Date();
    var H = pad2(now.getHours());
    var i = pad2(now.getMinutes());
    var d = pad2(now.getDate());
    var mo = pad2(now.getMonth() + 1);
    var y = now.getFullYear();
    if (hEl && !hEl.value) hEl.value = H;
    if (mEl && !mEl.value) mEl.value = i;
    if (dateEl && !dateEl.value) {
      if ((dateEl.type || '').toLowerCase() === 'date') {
        dateEl.value = y + '-' + mo + '-' + d;
      } else {
        dateEl.value = d + '/' + mo + '/' + y;
      }
    }
  }

  // =========================
  // === REST helper =========
  // =========================
  function restGet(path) {
    if (!window.qlsltsVars || !qlsltsVars.rest) {
      console.warn('[QLSLTS] Thiếu cấu hình REST từ PHP (wp_localize_script).');
      return Promise.reject(new Error('Missing REST config'));
    }
    return fetch(qlsltsVars.rest.replace(/\/$/, '') + path, {
      headers: qlsltsVars.nonce ? { 'X-WP-Nonce': qlsltsVars.nonce } : {}
    }).then(function (r) {
      if (!r.ok) throw r;
      return r.json();
    });
  }

  // =========================
  // === Fill helpers (copy of original behavior) ===
  // =========================

  // Keep last vessel
  window.qlsltsLastVessel = window.qlsltsLastVessel || {};

  function clearAll() {
    try {
      setValBySelector(F.cong_suat_tau, '');
      setValBySelector(F.chieu_dai_tau, '');
      setValBySelector(F.giay_phep_khai_thac, '');
      setValBySelector(F.thoi_han_den, '');
      setValBySelector(F.chu_tau, '');
      setValBySelector(F.so_dien_thoai, '');
      setValBySelector(F.dia_chi, '');
      setValBySelector(F.nghe_chinh, '');
    } catch (e) {}
    window.qlsltsLastVessel = {};
    var diaChiChuTau = document.querySelector('#dia_chi_chu_tau');
    if (diaChiChuTau) diaChiChuTau.value = '';
    var ngheIuu = document.querySelector('#nghe_khai_thac');
    if (ngheIuu) ngheIuu.value = '';
  }

  // Core population function (preserve original)
  function fillFromRow(row) {
    if (!row) {
        clearAll();
        return;
    }
    window.qlsltsLastVessel = row || {};

    try {
        // Các ô cơ bản
        setValBySelector(F.cong_suat_tau, row.cong_suat_tau);
        setValBySelector(F.chieu_dai_tau, row.chieu_dai_tau);
        setValBySelector(F.giay_phep_khai_thac, row.giay_phep_khai_thac);
        setValBySelector(F.thoi_han_den, formatDateSafe(row.thoi_han_den));
        setValBySelector(F.chu_tau, row.chu_tau);
        setValBySelector(F.so_dien_thoai, row.so_dien_thoai);
        setValBySelector(F.dia_chi, row.dia_chi);
        setValBySelector(F.nghe_chinh, row.nghe_chinh);

        // Ô riêng trong Biên bản IUU
        var diaChiChuTau = document.querySelector('#dia_chi_chu_tau');
        if (diaChiChuTau) diaChiChuTau.value = row.dia_chi || '';

        var ngheIuu = document.querySelector('#nghe_khai_thac');
        if (ngheIuu) ngheIuu.value = row.nghe_chinh || '';

        // Chủ tàu = Thuyền trưởng (theo quy ước cũ)
        var thuyenTruong = document.querySelector('#thuyen_truong');
        if (thuyenTruong) thuyenTruong.value = row.chu_tau || '';

        var diaChiThuyenTruong = document.querySelector('#dia_chi_thuyen_truong');
        if (diaChiThuyenTruong) diaChiThuyenTruong.value = row.dia_chi || '';

    } catch (e) {
        console.warn("fillFromRow error:", e);
    }

    // ************** ĐIỂM QUAN TRỌNG **************
    // Sau khi fill dữ liệu, cập nhật luôn phần chữ ký
    try { updateSigners(); } catch(e){}
}

  // expose (compat)
  try { window.fillFromRow = window.fillFromRow || fillFromRow; } catch (e) {}

  // =========================
  // === Autocomplete / lookup ==
  // =========================
  function performLookup(sdk) {
    if (!sdk) { clearAll(); return; }
    return restGet('/vessels/' + encodeURIComponent(sdk))
      .then(function (json) {
        // server returns either object or array - we try to pick best candidate
        if (!json) { fillFromRow(null); return null; }
        if (Array.isArray(json)) {
          if (json.length === 0) { fillFromRow(null); return null; }
          fillFromRow(json[0]);
          return json[0];
        } else {
          fillFromRow(json);
          return json;
        }
      }).catch(function (err) {
        console.warn('[QLSLTS] Tra cứu thất bại:', err);
        clearAll();
        throw err;
      });
  }

  function lookupAutoFromElement(el) {
    if (!el) return;
    var sdk = normSDK(el.value);
    if (!sdk || sdk.length < 3) {
      // too short: clear data
      clearAll();
      return;
    }
    performLookup(sdk);
  }

  function lookupManual() {
    var el = document.querySelector(F.so_dang_ky) || document.querySelector('input[name="so_dang_ky"]');
    if (!el) return;
    var sdk = normSDK(el.value);
    if (!sdk) {
      clearAll();
      return;
    }
    performLookup(sdk);
  }

  // =========================
  // === Debounce ===========
  // =========================
  function debounce(fn, ms) {
    var t;
    return function (evt) {
      var self = this, args = arguments;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(self, args); }, ms);
    };
  }

  // =========================
  // === Signer selects (original behavior)
  // =========================
  function fillSignerSelect(selectEl, options, defaultValue) {
    if (!selectEl) return;
    var current = selectEl.value;
    selectEl.innerHTML = '';
    var defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = '-- Chọn người ký --';
    selectEl.appendChild(defOpt);
    (options || []).forEach(function (item) {
      var opt = document.createElement('option');
      opt.value = item.value;
      opt.textContent = item.label;
      selectEl.appendChild(opt);
    });
    if (defaultValue && options && options.some(function (o) { return o.value === defaultValue; })) {
      selectEl.value = defaultValue;
    } else if (current && options && options.some(function (o) { return o.value === current; })) {
      selectEl.value = current;
    }
  }
  try { window.fillSignerSelect = window.fillSignerSelect || fillSignerSelect; } catch (e) {}

  function getSelectedName(selectEl) {
    if (!selectEl) return '';
    var opt = selectEl.options[selectEl.selectedIndex];
    if (!opt || !opt.value) return '';
    return opt.value; // original uses value = display_name
  }

  function updateSigners() {
    try {
      var chuTauField = document.getElementById('chu_tau');
      var thuyenTruongField = document.getElementById('thuyen_truong');

      var nk1Field = document.querySelector('input[name="nguoi_kiem_tra_1"]');
      var nk2Field = document.getElementById('nguoi_kiem_tra_2');
      var nk3Field = document.getElementById('nguoi_kiem_tra_3');

      var chuTauKySelect = document.getElementById('chu_tau_ky');
      var dvKiemTraKySelect = document.getElementById('dv_kiem_tra_ky');

      var shipSigners = [];
      var chu = (chuTauField && chuTauField.value.trim()) ? chuTauField.value.trim() : '';
      var tt = (thuyenTruongField && thuyenTruongField.value.trim()) ? thuyenTruongField.value.trim() : '';
      if (chu) shipSigners.push({ value: 'chu_tau:' + chu, label: 'Chủ tàu: ' + chu });
      if (tt) shipSigners.push({ value: 'thuyen_truong:' + tt, label: 'Thuyền trưởng: ' + tt });
      var defaultShip = tt ? 'thuyen_truong:' + tt : (chu ? 'chu_tau:' + chu : '');
      fillSignerSelect(chuTauKySelect, shipSigners, defaultShip);

      var dvSigners = [];
      var nk1 = (nk1Field && nk1Field.value.trim()) ? nk1Field.value.trim() : '';
      var nk2 = getSelectedName(nk2Field);
      var nk3 = getSelectedName(nk3Field);
      if (nk1) dvSigners.push({ value: 'nk1:' + nk1, label: 'Người kiểm tra 1: ' + nk1 });
      if (nk2) dvSigners.push({ value: 'nk2:' + nk2, label: 'Người kiểm tra 2: ' + nk2 });
      if (nk3) dvSigners.push({ value: 'nk3:' + nk3, label: 'Người kiểm tra 3: ' + nk3 });
      var defaultDv = nk1 ? 'nk1:' + nk1 : '';
      fillSignerSelect(dvKiemTraKySelect, dvSigners, defaultDv);
    } catch (e) {
      console.warn('updateSigners error', e);
    }
  }
  try { window.updateSigners = window.updateSigners || updateSigners; } catch (e) {}

  // =========================
  // === Modal (XEM/IN/ĐÓNG) for "Biên bản rời cảng"
  // =========================
  var _openTabRef = null;

  function createCenteredModal() {
    if (document.getElementById('qlslts-centered-modal')) return document.getElementById('qlslts-centered-modal');
    var overlay = document.createElement('div');
    overlay.id = 'qlslts-centered-modal';
    overlay.style.position = 'fixed';
    overlay.style.left = '0';
    overlay.style.top = '0';
    overlay.style.width = '100%';
    overlay.style.height = '100%';
    overlay.style.display = 'flex';
    overlay.style.alignItems = 'center';
    overlay.style.justifyContent = 'center';
    overlay.style.background = 'rgba(0,0,0,0.35)';
    overlay.style.zIndex = 99999;
    overlay.style.padding = '20px';
    overlay.style.boxSizing = 'border-box';

    var box = document.createElement('div');
    box.style.maxWidth = '520px';
    box.style.width = '100%';
    box.style.background = '#ffffff';
    box.style.borderRadius = '6px';
    box.style.padding = '26px';
    box.style.boxSizing = 'border-box';
    box.style.textAlign = 'center';
    box.style.boxShadow = '0 12px 30px rgba(0,0,0,0.25)';

    var p = document.createElement('p');
    p.style.margin = '0 0 18px 0';
    p.style.fontSize = '15px';
    p.style.color = '#1b1b1b';
    p.style.fontWeight = '600';
    p.textContent = 'Bạn muốn xem / in biên bản vừa lưu không?';

    var actions = document.createElement('div');
    actions.style.display = 'flex';
    actions.style.justifyContent = 'center';
    actions.style.gap = '14px';

    function makeButton(id, text, filled) {
      var b = document.createElement('button');
      b.id = id;
      b.type = 'button';
      b.textContent = text;
      b.style.padding = '12px 22px';
      b.style.borderRadius = '6px';
      b.style.fontSize = '14px';
      b.style.cursor = 'pointer';
      b.style.border = 'none';
      if (filled) {
        b.style.background = '#0b6b5b';
        b.style.color = '#fff';
      } else {
        b.style.background = '#fff';
        b.style.color = '#0b6b5b';
        b.style.border = '1px solid #0b6b5b';
      }
      return b;
    }

    var btnView = makeButton('qlslts-btn-view', 'XEM / IN BIÊN BẢN', true);
    var btnClose = makeButton('qlslts-btn-close', 'ĐÓNG', false);
    actions.appendChild(btnView);
    actions.appendChild(btnClose);

    box.appendChild(p);
    box.appendChild(actions);
    overlay.appendChild(box);

    overlay.addEventListener('click', function (ev) {
      if (ev.target === overlay) {
        // clicking outside = treat as close -> auto-save
        btnClose.click();
      }
    });

    overlay.style.display = 'none';
    document.body.appendChild(overlay);
    return overlay;
  }

  function showCenteredModal() {
    var modal = createCenteredModal();
    modal.style.display = 'flex';

    var btnView = document.getElementById('qlslts-btn-view');
    var btnClose = document.getElementById('qlslts-btn-close');

    // remove previous handlers safely
    if (btnView) btnView.replaceWith(btnView.cloneNode(true));
    if (btnClose) btnClose.replaceWith(btnClose.cloneNode(true));
    btnView = document.getElementById('qlslts-btn-view');
    btnClose = document.getElementById('qlslts-btn-close');

    btnView.addEventListener('click', function (e) {
      e.preventDefault();
      try {
        _openTabRef = window.open('', '_blank');
      } catch (err) {
        _openTabRef = null;
      }
      // find current form (bb-roi-cang-form)
      var form = document.getElementById('bb-roi-cang-form');
      if (!form) {
        hideCenteredModal();
        return;
      }
      // mark to allow one-time submit bypass
      try { form.dataset.qlsltsSubmitted = '1'; } catch (ex) {}
      hideCenteredModal();
      form.submit();
    });

    btnClose.addEventListener('click', function (e) {
      e.preventDefault();
      var form = document.getElementById('bb-roi-cang-form');
      hideCenteredModal();
      if (form) {
        try { form.dataset.qlsltsSubmitted = '1'; } catch (ex) {}
        form.submit();
      }
    });
  }

  function hideCenteredModal() {
    var m = document.getElementById('qlslts-centered-modal');
    if (m) m.style.display = 'none';
  }

  // Called on page load after redirect from save
  function handleAfterSaveOnLoad() {
    try {
      var info = window._QLSLTS_AfterSave || null;
      if (!info) {
        // fallback to GET params roi_cang_saved & bien_ban_id
        try {
          var u = new URL(window.location.href);
          if (u.searchParams.get('roi_cang_saved') === '1' && u.searchParams.get('bien_ban_id')) {
            info = { type: 'bien_ban_roi_cang', saved: true, id: parseInt(u.searchParams.get('bien_ban_id'), 10) || null, url: null };
          }
        } catch (e) { /* ignore */ }
      }
      if (!info) return;

      if (_openTabRef && !_openTabRef.closed) {
        if (info.url) {
          try {
            _openTabRef.location.href = info.url;
            // try to auto-print when loaded
            _openTabRef.addEventListener('load', function () {
              try { _openTabRef.print(); } catch (e) { /* ignore */ }
            });
          } catch (err) {
            try { window.open(info.url, '_blank'); } catch (e) {}
          }
        } else {
          try { _openTabRef.focus(); } catch (e) {}
        }
        _openTabRef = null;
        return;
      }

      // if no pre-opened tab, show modal to let user open permalink
      if (info.url) {
        // show a modal with action to open (re-using same modal)
        var modal = createCenteredModal();
        // attach actions to open info.url
        var btnV = document.getElementById('qlslts-btn-view'), btnC = document.getElementById('qlslts-btn-close');
        if (btnV) {
          btnV.replaceWith(btnV.cloneNode(true));
          btnV = document.getElementById('qlslts-btn-view');
          btnV.addEventListener('click', function (e) {
            e.preventDefault();
            window.open(info.url, '_blank');
            hideCenteredModal();
          });
        }
        if (btnC) {
          btnC.replaceWith(btnC.cloneNode(true));
          btnC = document.getElementById('qlslts-btn-close');
          btnC.addEventListener('click', function (e) {
            e.preventDefault();
            hideCenteredModal();
          });
        }
        modal.style.display = 'flex';
      }
    } catch (e) {
      console.warn('afterSave handling error', e);
    }
  }

  // =========================
  // === Form handler for bb-roi-cang (validation + modal) ===
  // =========================
  function attachRoiCangHandlers() {
    var form = document.getElementById('bb-roi-cang-form');
    if (!form) return;

    // Avoid duplicate
    if (form._qlsltsRoiAttached) return;
    form._qlsltsRoiAttached = true;

    // Bind role select -> sync chuc_vu fields (original behavior)
    function bindRole(selId, inputId) {
      var sel = document.getElementById(selId);
      var ip = document.getElementById(inputId);
      if (!sel || !ip) return;
      sel.addEventListener('change', function () {
        var opt = sel.options[sel.selectedIndex];
        var text = '';
        if (opt) text = opt.getAttribute('data-chucvu') || opt.textContent || '';
        ip.value = text;
      });
    }
    bindRole('nguoi_kiem_tra_2', 'chuc_vu_2');
    bindRole('nguoi_kiem_tra_3', 'chuc_vu_3');

    // Intercept submit for validation + modal
    form.addEventListener('submit', function (event) {
      // if already allowed to submit by our flow, let it through
      if (form.dataset && form.dataset.qlsltsSubmitted === '1') {
        try { delete form.dataset.qlsltsSubmitted; } catch (e) {}
        return;
      }
      // perform same validation as original
      var nk1 = form.querySelector('input[name="nguoi_kiem_tra_1"]');
      var cv1 = form.querySelector('input[name="chuc_vu_1"]');
      var nk2 = form.querySelector('select[name="nguoi_kiem_tra_2"]');
      var cv2 = form.querySelector('input[name="chuc_vu_2"]');

      if (!nk1 || !cv1 || !nk2 || !cv2 ||
        !nk1.value.trim() || !cv1.value.trim() ||
        !nk2.value.trim() || !cv2.value.trim()
      ) {
        alert('Vui lòng điền đầy đủ thông tin Người kiểm tra 1 và Người kiểm tra 2 ở mục 1.');
        event.preventDefault();
        return false;
      }

      var requiredNames2 = [
        'so_dang_ky',
        'ho_ten_chu_tau',
        'dia_chi_chu_tau',
        'ho_ten_thuyen_truong',
        'dia_chi_thuyen_truong'
      ];

      for (var i = 0; i < requiredNames2.length; i++) {
        var f = form.querySelector('[name="' + requiredNames2[i] + '"]');
        if (f && !f.value.trim()) {
          alert('Vui lòng điền đầy đủ mục 2: Kiểm tra tàu cá (số đăng ký, chủ tàu, thuyền trưởng...).');
          f.focus();
          event.preventDefault();
          return false;
        }
      }

      var ngheNames = [
        'nghe_luoi_keo', 'nghe_luoi_vay', 'nghe_nghe_chup', 'nghe_khac',
        'nghe_cau', 'nghe_luoi_re', 'nghe_long_bay', 'nghe_danh_dau_tau_ca'
      ];
      var hasNghe = false;
      ngheNames.forEach(function (name) {
        var el = form.querySelector('input[name="' + name + '"]');
        if (el && el.checked) hasNghe = true;
      });
      if (!hasNghe) {
        alert('Vui lòng chọn ít nhất một nghề hoặc đánh dấu tàu cá tại mục 4.2.');
        event.preventDefault();
        return false;
      }

      var requiredSelects = form.querySelectorAll('select[required]');
      for (var j = 0; j < requiredSelects.length; j++) {
        if (!requiredSelects[j].value) {
          alert('Vui lòng chọn đầy đủ các ô bắt buộc ở phần 3, 4, 4.3 và Kết luận.');
          requiredSelects[j].focus();
          event.preventDefault();
          return false;
        }
      }

      // At this point, validation passed. Instead of browser confirm, show centered modal:
      event.preventDefault();
      showCenteredModal();
      return false;
    }, false);

    // auto-update signers for changes
    var chuTauField = document.getElementById('chu_tau');
    var thuyenTruongField = document.getElementById('thuyen_truong');
    var nk1Field = form.querySelector('input[name="nguoi_kiem_tra_1"]');
    var nk2Field = document.getElementById('nguoi_kiem_tra_2');
    var nk3Field = document.getElementById('nguoi_kiem_tra_3');

    if (chuTauField) chuTauField.addEventListener('input', updateSigners);
    if (thuyenTruongField) thuyenTruongField.addEventListener('input', updateSigners);
    if (nk1Field) nk1Field.addEventListener('input', updateSigners);
    if (nk2Field) nk2Field.addEventListener('change', updateSigners);
    if (nk3Field) nk3Field.addEventListener('change', updateSigners);
  }

  // =========================
  // === Initialization ====
  // =========================
  function init() {
    // Autolookup bindings
    document.addEventListener('input', debounce(function (e) {
      var t = e.target;
      if (!t) return;
      if (t.id === 'so_dang_ky' || t.name === 'so_dang_ky') {
        lookupAutoFromElement(t);
      }
    }, 350));

    document.addEventListener('blur', function (e) {
      var t = e.target;
      if (!t) return;
      if (t.id === 'so_dang_ky' || t.name === 'so_dang_ky') {
        lookupAutoFromElement(t);
      }
    }, true);

    var sdkEl = document.querySelector(F.so_dang_ky) || document.querySelector('input[name="so_dang_ky"]');
    if (sdkEl && sdkEl.value) {
      lookupAutoFromElement(sdkEl);
    }

    // time autofill
    if ($(TIME_ONE)) {
      applyLocalTimeToSingleField();
    } else {
      applyLocalTimeFallbackTriple();
    }

    // lookup buttons
    var btnSelectors = ['[data-qlslts="lookup"]', '.qlslts-lookup', '#qlslts-lookup', '#qlslts-mobile-lookup'];
    btnSelectors.forEach(function (sel) {
      var btn = document.querySelector(sel);
      if (btn) {
        btn.addEventListener('click', function (e) {
          e.preventDefault();
          lookupManual();
        });
      }
    });

    // signer initial & bindings
    try { updateSigners(); } catch (e) {}
    // attach RoiCang handlers if form present
    try { attachRoiCangHandlers(); } catch (e) {}

    // handle after-save on load (if redirected after saving)
    try { handleAfterSaveOnLoad(); } catch (e) {}
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  // expose minimal API for debug/backwards compatibility
  try {
    Object.defineProperty(window, 'qlsltsLookup', { value: function () {
      var el = document.querySelector(F.so_dang_ky) || document.querySelector('input[name="so_dang_ky"]');
      if (el) lookupAutoFromElement(el);
    }, writable: false });
    Object.defineProperty(window, 'qlsltsLookupManual', { value: lookupManual, writable: false });
    window.qlsltsLastVessel = window.qlsltsLastVessel || {};
  } catch (e) {}

  // legacy behavior: if PHP bơm window._QLSLTS_RoiCang on DOMContentLoaded, preserve original confirm fallback
  document.addEventListener('DOMContentLoaded', function () {
    try {
      if (window._QLSLTS_RoiCang && window._QLSLTS_RoiCang.saved && window._QLSLTS_RoiCang.url) {
        // If site previously used confirm-based approach, we show the same action:
        // But prefer our centered modal flow: show centered modal with actions that open the URL and close.
        // If user prefers original confirm dialog, they will be presented with modal instead which is fine.
        // We will use the modal to open/tab/print if user chooses.
        // Show centered modal but override 'view' to open the provided URL
        var info = window._QLSLTS_RoiCang;
        // show a modal with custom view handler
        var modal = createCenteredModal();
        var btnV = document.getElementById('qlslts-btn-view');
        var btnC = document.getElementById('qlslts-btn-close');
        if (btnV) {
          btnV.replaceWith(btnV.cloneNode(true));
          btnV = document.getElementById('qlslts-btn-view');
          btnV.addEventListener('click', function (e) {
            e.preventDefault();
            window.open(info.url, '_blank');
            hideCenteredModal();
          });
        }
        if (btnC) {
          btnC.replaceWith(btnC.cloneNode(true));
          btnC = document.getElementById('qlslts-btn-close');
          btnC.addEventListener('click', function (e) {
            e.preventDefault();
            hideCenteredModal();
            // original closed => attempted to close window; we won't force close here
          });
        }
        modal.style.display = 'flex';
      }
    } catch (e) { /* ignore */ }
  });

})();
