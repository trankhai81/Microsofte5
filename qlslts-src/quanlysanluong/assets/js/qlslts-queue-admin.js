(function () {
  "use strict";

  var cfg = window.qlsltsQueueAdminVars || {};
  var apiBase = (cfg.rest || "").replace(/\/$/, "");

  function request(path, method, payload) {
    return fetch(apiBase + path, {
      method: method || "GET",
      headers: {
        "Content-Type": "application/json",
        "X-WP-Nonce": cfg.nonce || "",
      },
      credentials: "same-origin",
      body: payload ? JSON.stringify(payload) : undefined,
    }).then(async function (res) {
      var data = await res.json().catch(function () {
        return {};
      });
      if (!res.ok) {
        throw new Error(data.message || "Yêu cầu thất bại.");
      }
      return data;
    });
  }

  function renderList(items) {
    var tbody = document.getElementById("qlslts-queue-admin-tbody");
    if (!tbody) return;
    if (!items || !items.length) {
      tbody.innerHTML =
        '<tr><td colspan="4">Chưa có số thứ tự nào trong ngày.</td></tr>';
      return;
    }

    tbody.innerHTML = items
      .map(function (it) {
        return (
          "<tr>" +
          "<td>" + String(it.token_number || "") + "</td>" +
          "<td>" + String(it.registration_number || "") + "</td>" +
          "<td>" + String(it.status || "") + "</td>" +
          "<td>" + String(it.created_at || "") + "</td>" +
          "</tr>"
        );
      })
      .join("");
  }

  function loadCurrent() {
    return request("/queue/current", "GET").then(function (data) {
      var t = document.getElementById("qlslts-current-token-admin");
      var r = document.getElementById("qlslts-current-reg-admin");
      if (t) t.textContent = data.token_number ? String(data.token_number) : "-";
      if (r) r.textContent = data.registration_number || "-";
    });
  }

  function loadList() {
    return request("/queue/list", "GET")
      .then(function (data) {
        renderList(data.items || []);
      })
      .catch(function (err) {
        var tbody = document.getElementById("qlslts-queue-admin-tbody");
        if (tbody) {
          tbody.innerHTML =
            '<tr><td colspan="4">Lỗi tải danh sách: ' +
            err.message +
            "</td></tr>";
        }
      });
  }

  function bindCallNext() {
    var btn = document.getElementById("qlslts-call-next-btn");
    var msg = document.getElementById("qlslts-call-next-result");
    if (!btn || !msg) return;

    btn.addEventListener("click", function () {
      btn.disabled = true;
      msg.textContent = "Đang gọi số...";

      request("/queue/call-next", "POST", {})
        .then(function (data) {
          msg.textContent =
            "Đã gọi số " +
            data.token_number +
            " - " +
            (data.registration_number || "");
          return Promise.all([loadCurrent(), loadList()]);
        })
        .catch(function (err) {
          msg.textContent = err.message;
        })
        .finally(function () {
          btn.disabled = false;
        });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    bindCallNext();
    loadCurrent();
    loadList();
  });
})();

