/* «Опора» — мини-окно уведомлений (раздел 7.7, FR-NOTIF-1..8).
 * Колокольчик в правом верхнем углу, панель 380px, опрос раз в 60 секунд. */
(function () {
    "use strict";

    var bell = document.getElementById("notif-bell");
    var panel = document.getElementById("notif-panel");
    var list = document.getElementById("notif-list");
    var readAll = document.getElementById("notif-read-all");
    if (!bell || !panel || !list) { return; }

    var base = window.OPORA.base;
    var csrf = window.OPORA.csrf;

    function api(path, opts) {
        opts = opts || {};
        opts.headers = Object.assign({ "X-CSRF-Token": csrf }, opts.headers || {});
        opts.credentials = "same-origin";
        return fetch(base + "/api/" + path, opts).then(function (r) {
            if (!r.ok) { throw new Error("HTTP " + r.status); }
            return r.json();
        });
    }

    function esc(s) {
        return String(s == null ? "" : s)
            .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
    }

    function fmt(msg) {
        return esc(msg).replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
    }

    function render(data) {
        var badge = bell.querySelector(".bell-badge");
        if (badge) { badge.remove(); }
        if (data.unread > 0) {
            badge = document.createElement("span");
            badge.className = "bell-badge" + (data.unread > 9 ? " is-many" : "");
            badge.textContent = data.unread > 9 ? "9+" : String(data.unread);
            bell.appendChild(badge);
        }
        if (!data.items.length) {
            list.innerHTML = '<div class="notif-empty">Пока нет уведомлений</div>';
            return;
        }
        list.innerHTML = data.items.map(function (n) {
            var cls = "notif-item" + (n.is_read == 0 ? " is-unread" : "");
            var href = base + "/" + String(n.link || "").replace(/^\/+/, "");
            return '<a class="' + cls + '" href="' + esc(href) + '" data-id="' + n.id + '">' +
                "<strong>" + esc(n.title) + "</strong>" +
                "<p>" + fmt(n.message) + "</p>" +
                '<span class="when">' + esc(n.human_time || "") + "</span></a>";
        }).join("");
    }

    function load() {
        api("notifications.php?limit=10").then(render).catch(function () {
            list.innerHTML = '<div class="notif-empty">Не удалось загрузить уведомления</div>';
        });
    }

    function toggle(open) {
        var isOpen = !panel.hidden;
        var next = open === undefined ? !isOpen : open;
        panel.hidden = !next;
        bell.setAttribute("aria-expanded", next ? "true" : "false");
        if (next) { load(); }
    }

    bell.addEventListener("click", function (e) {
        e.stopPropagation();
        toggle();
    });

    document.addEventListener("click", function (e) {
        if (!panel.hidden && !panel.contains(e.target)) { toggle(false); }
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") { toggle(false); }
    });

    // Клик по уведомлению: пометить прочитанным и перейти (FR-NOTIF-5)
    list.addEventListener("click", function (e) {
        var item = e.target.closest(".notif-item");
        if (!item) { return; }
        var id = item.getAttribute("data-id");
        if (item.classList.contains("is-unread")) {
            api("notifications_read.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id: parseInt(id, 10) })
            }).catch(function () {});
            item.classList.remove("is-unread");
        }
        // переход по href происходит штатно
    });

    // «Прочитать все» (FR-NOTIF-6)
    if (readAll) {
        readAll.addEventListener("click", function () {
            api("notifications_read.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ all: true })
            }).then(load).catch(function () {});
        });
    }

    // Опрос раз в 60 секунд (FR-NOTIF-7)
    setInterval(load, 60000);
})();
