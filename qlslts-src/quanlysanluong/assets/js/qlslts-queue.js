(function () {
  "use strict";

  if (!window.qlsltsQueueVars || !qlsltsQueueVars.rest) {
    return;
  }

  var restBase = String(qlsltsQueueVars.rest || "").replace(/\/$/, "");
  var nonce = qlsltsQueueVars.nonce || "";

  function request(path, method, body) {
    return fetch(restBase + path, {
      method: method,
      headers: {
        "Content-Type": "application/json",
        "X-WP-Nonce": nonce
      },
      credentials: "same-origin",
      body: body ? JSON.stringify(body) : undefined
    }).then(async function (res) {
      var json = await res.json().catch(function () { return {}; });
      if (!res.ok) {
        throw new Error(json.message || "Yeu cau that bai.");
      }
      return json;
    });
  }

  function setValueBySelector(selector, value) {
    if (!selector) return;
    var el = document.querySelector(selector);
    if (!el) return;
    el.value = value || "";
    el.dispatchEvent(new Event("input", { bubbles: true }));
    el.dispatchEvent(new Event("change", { bubbles: true }));
  }

  function fillCurrentTargets(data) {
    var token = data && data.token_number ? String(data.token_number) : "";
    var reg = data && data.registration_number ? String(data.registration_number) : "";

    var tokenFront = document.getElementById("qlslts-current-token-front");
    var regFront = document.getElementById("qlslts-current-reg-front");
    if (tokenFront) tokenFront.textContent = token || "-";
    if (regFront) regFront.textContent = reg || "-";

    var tokenAdmin = document.getElementById("qlslts-current-token-admin");
    var regAdmin = document.getElementById("qlslts-current-reg-admin");
    if (tokenAdmin) tokenAdmin.textContent = token || "-";
    if (regAdmin) regAdmin.textContent = reg || "-";

    var tokenForm = document.getElementById("qlslts-form-current-token");
    var regForm = document.getElementById("qlslts-form-current-reg");
    if (tokenForm) tokenForm.textContent = token || "-";
    if (regForm) regForm.textContent = reg || "-";

    setValueBySelector("#queue_token_number", token);
    setValueBySelector("#gsl_so_thu_tu", token);
    setValueBySelector("#so_thu_tu", token);
    setValueBySelector("input[name='so_thu_tu']", token);

    setValueBySelector("#so_dang_ky", reg);
    setValueBySelector("#so_dang_ky_hidden", reg);

    var parts = reg.match(/^([A-Z0-9]+)-(.+)-TS$/);
    if (parts) {
      var maTinh = document.getElementById("ma_tinh_input");
      var soHieu = document.getElementById("so_hieu_input");
      if (maTinh && !maTinh.value) maTinh.value = parts[1];
      if (soHieu && !soHieu.value) soHieu.value = parts[2];
    }
  }

  function loadCurrent() {
    return request("/queue/current", "GET").then(function (data) {
      fillCurrentTargets(data || {});
      return data;
    }).catch(function () {
      fillCurrentTargets({});
      return null;
    });
  }

  function bindTakeNumber() {
    var input = document.getElementById("qlslts-queue-registration-input");
    var btn = document.getElementById("qlslts-queue-take-btn");
    var result = document.getElementById("qlslts-queue-take-result");
    if (!input || !btn || !result) return;

    btn.addEventListener("click", function () {
      var reg = String(input.value || "").trim().toUpperCase();
      if (!reg) {
        result.textContent = "Vui long nhap so dang ky tau.";
        return;
      }

      btn.disabled = true;
      result.textContent = "Dang cap so...";
      request("/queue/take-number", "POST", { registration_number: reg })
        .then(function (data) {
          result.textContent = (data.message || "Lay so thanh cong.") + " So thu tu: " + String(data.token_number || "");
        })
        .catch(function (err) {
          result.textContent = err.message;
        })
        .finally(function () {
          btn.disabled = false;
        });
    });
  }

  function renderAdminRows(items) {
    var tbody = document.getElementById("qlslts-queue-admin-tbody");
    if (!tbody) return;

    if (!items || !items.length) {
      tbody.innerHTML = '<tr><td colspan="4">Chua co so thu tu trong ngay.</td></tr>';
      return;
    }

    tbody.innerHTML = items.map(function (item) {
      return "<tr>" +
        "<td>" + String(item.token_number || "") + "</td>" +
        "<td>" + String(item.registration_number || "") + "</td>" +
        "<td>" + String(item.status || "") + "</td>" +
        "<td>" + String(item.created_at || "") + "</td>" +
        "</tr>";
    }).join("");
  }

  function loadQueueList() {
    return request("/queue/list", "GET")
      .then(function (data) {
        renderAdminRows((data && data.items) || []);
      })
      .catch(function (err) {
        var tbody = document.getElementById("qlslts-queue-admin-tbody");
        if (tbody) {
          tbody.innerHTML = '<tr><td colspan="4">Loi tai danh sach: ' + err.message + '</td></tr>';
        }
      });
  }

  function bindCallNext() {
    var btn = document.getElementById("qlslts-call-next-btn");
    var result = document.getElementById("qlslts-call-next-result");
    if (!btn || !result) return;

    btn.addEventListener("click", function () {
      btn.disabled = true;
      result.textContent = "Dang goi...";
      request("/queue/call-next", "POST", {})
        .then(function (data) {
          result.textContent = "Dang goi so " + String(data.token_number || "") + " (" + String(data.registration_number || "") + ")";
          fillCurrentTargets(data || {});
          return loadQueueList();
        })
        .catch(function (err) {
          result.textContent = err.message;
        })
        .finally(function () {
          btn.disabled = false;
        });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    bindTakeNumber();
    bindCallNext();
    loadCurrent();
    if (document.getElementById("qlslts-queue-admin-tbody")) {
      loadQueueList();
    }
    window.setInterval(loadCurrent, 5000);
  });
})();
