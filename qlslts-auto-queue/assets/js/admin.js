(function () {
  "use strict";

  function request(path, options) {
    return fetch(qlsltsQueueAdminConfig.apiBase + path, {
      headers: {
        "Content-Type": "application/json",
        "X-WP-Nonce": qlsltsQueueAdminConfig.nonce,
      },
      credentials: "same-origin",
      ...options,
    }).then(async function (response) {
      var data = await response.json().catch(function () {
        return {};
      });
      if (!response.ok) {
        throw new Error(data.message || "Yeu cau that bai.");
      }
      return data;
    });
  }

  function renderRows(items) {
    var tbody = document.getElementById("qlslts-admin-queue-rows");
    if (!tbody) {
      return;
    }

    if (!items || items.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4">Chua co so thu tu hom nay.</td></tr>';
      return;
    }

    tbody.innerHTML = items
      .map(function (item) {
        return (
          "<tr>" +
          "<td>" + String(item.token_number || "") + "</td>" +
          "<td>" + String(item.registration_number || "") + "</td>" +
          "<td>" + String(item.status || "") + "</td>" +
          "<td>" + String(item.created_at || "") + "</td>" +
          "</tr>"
        );
      })
      .join("");
  }

  function loadQueueList() {
    return request("/queue/list", { method: "GET" })
      .then(function (data) {
        renderRows(data.items || []);
      })
      .catch(function (error) {
        var tbody = document.getElementById("qlslts-admin-queue-rows");
        if (tbody) {
          tbody.innerHTML =
            '<tr><td colspan="4">Khong tai duoc danh sach: ' +
            error.message +
            "</td></tr>";
        }
      });
  }

  function bindCallNext() {
    var callButton = document.getElementById("qlslts-call-next");
    var result = document.getElementById("qlslts-admin-called-result");
    if (!callButton || !result) {
      return;
    }

    callButton.addEventListener("click", function () {
      callButton.disabled = true;
      result.textContent = "Dang goi so tiep theo...";

      request("/queue/call-next", {
        method: "POST",
        body: JSON.stringify({}),
      })
        .then(function (data) {
          result.textContent =
            "Dang goi so: " +
            data.token_number +
            " (" +
            data.registration_number +
            ")";
          return loadQueueList();
        })
        .catch(function (error) {
          result.textContent = error.message;
        })
        .finally(function () {
          callButton.disabled = false;
        });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    bindCallNext();
    loadQueueList();
  });
})();
