(function () {
  "use strict";

  const config = window.qlsltsQueueConfig || {};
  const apiBase = (config.apiBase || "").replace(/\/$/, "");
  const defaultPollMs = Number(config.defaultPollMs || 5000);

  function qs(selector, root) {
    return (root || document).querySelector(selector);
  }

  function updateCurrentDisplay(data, root) {
    const tokenEl = qs("#qlslts-current-token", root || document);
    const regEl = qs("#qlslts-current-registration", root || document);
    if (tokenEl) {
      tokenEl.textContent = data && data.token_number ? String(data.token_number) : "-";
    }
    if (regEl) {
      regEl.textContent = data && data.registration_number ? String(data.registration_number) : "-";
    }
  }

  async function request(path, method, payload) {
    const response = await fetch(apiBase + path, {
      method: method,
      headers: {
        "Content-Type": "application/json",
        "X-WP-Nonce": config.nonce || "",
      },
      body: payload ? JSON.stringify(payload) : undefined,
    });

    const body = await response.json().catch(function () {
      return {};
    });

    if (!response.ok) {
      const message = body.message || "Co loi xay ra.";
      throw new Error(message);
    }

    return body;
  }

  async function fetchCurrent() {
    return request("/queue/current", "GET");
  }

  async function bindTakeNumber() {
    const btn = qs("#qlslts-btn-get-number");
    const regInput = qs("#qlslts-registration-number");
    const result = qs("#qlslts-get-number-result");
    if (!btn || !regInput || !result) {
      return;
    }

    btn.addEventListener("click", async function () {
      const registrationNumber = regInput.value.trim().toUpperCase();
      if (!registrationNumber) {
        result.textContent = "Vui long nhap so dang ky tau.";
        return;
      }

      result.textContent = "Dang cap so...";
      try {
        const data = await request("/queue/take-number", "POST", {
          registration_number: registrationNumber,
        });
        result.textContent =
          (data.message || "Lay so thanh cong.") +
          " So thu tu cua ban: " +
          data.token_number;
      } catch (error) {
        result.textContent = error.message;
      }
    });
  }

  async function refreshStatus() {
    try {
      const data = await fetchCurrent();
      updateCurrentDisplay(data);
      return data;
    } catch (error) {
      updateCurrentDisplay(null);
      return null;
    }
  }

  async function bindCurrentStatus() {
    const refreshButton = qs("#qlslts-refresh-status");
    if (refreshButton) {
      refreshButton.addEventListener("click", function () {
        refreshStatus();
      });
    }

    if (document.querySelector("[data-qlslts-live-current='1']")) {
      await refreshStatus();
    }
  }

  function assignFieldValue(selector, value) {
    if (!selector) {
      return;
    }
    const field = qs(selector);
    if (field) {
      field.value = value || "";
      field.dispatchEvent(new Event("change", { bubbles: true }));
    }
  }

  async function applyAutofillToTarget(target) {
    const tokenSelector = target.getAttribute("data-token-selector");
    const registrationSelector = target.getAttribute("data-registration-selector");
    if (!tokenSelector || !registrationSelector) {
      return;
    }

    try {
      const current = await fetchCurrent();
      assignFieldValue(tokenSelector, current.token_number ? String(current.token_number) : "");
      assignFieldValue(registrationSelector, current.registration_number || "");
    } catch (error) {
      assignFieldValue(tokenSelector, "");
      assignFieldValue(registrationSelector, "");
    }
  }

  function startAutofill() {
    const targets = Array.from(document.querySelectorAll("[data-qlslts-autofill='1']"));
    if (!targets.length) {
      return;
    }

    targets.forEach(function (target) {
      applyAutofillToTarget(target);

      const pollMs = Number(target.getAttribute("data-poll-ms") || defaultPollMs || 5000);
      window.setInterval(function () {
        applyAutofillToTarget(target);
      }, Math.max(2000, pollMs));
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    bindTakeNumber();
    bindCurrentStatus();
    startAutofill();
  });
})();
