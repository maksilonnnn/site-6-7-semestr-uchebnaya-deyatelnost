/* «Опора» — общая логика: автоскрытие тостов, подтверждение удаления, модалки. */
(function () {
    "use strict";

    // Тосты скрываются через 4 секунды (раздел 7.4)
    document.querySelectorAll(".toast").forEach(function (t) {
        setTimeout(function () {
            t.style.transition = "opacity .4s";
            t.style.opacity = "0";
            setTimeout(function () { t.remove(); }, 400);
        }, 4000);
    });

    // Подтверждение удаления (раздел 7.8, R7): своё модальное окно вместо
    // системного диалога. Системный диалог может быть запрещён окружением (iframe
    // без allow-modals, «не создавать больше диалогов», расширения) — тогда
    // он молча возвращает false и клик по кнопке НИЧЕГО не делает.
    var confirmModal = document.getElementById("confirm-modal");
    var confirmText = document.getElementById("confirm-modal-text");
    var confirmOk = document.getElementById("confirm-modal-ok");
    var pendingConfirmForm = null;

    document.addEventListener("click", function (e) {
        var form = e.target.closest("form[data-confirm]");
        if (!form) { return; }
        e.preventDefault(); // обычную отправку отменяем — форму отправит «Подтвердить»
        pendingConfirmForm = form;
        if (confirmText) {
            confirmText.textContent = form.getAttribute("data-confirm") || "Вы уверены?";
        }
        if (confirmModal) { confirmModal.classList.add("is-open"); }
    });

    if (confirmOk) {
        confirmOk.addEventListener("click", function () {
            if (confirmModal) { confirmModal.classList.remove("is-open"); }
            var form = pendingConfirmForm;
            pendingConfirmForm = null;
            if (form) { form.submit(); } // programmatic submit: CSRF-поле формы уходит с ней
        });
    }

    // Кнопка отправки: блокировка и «Отправка…» (раздел 7.5)
    document.querySelectorAll("form[data-loading]").forEach(function (form) {
        form.addEventListener("submit", function () {
            var btn = form.querySelector("button[type=submit]");
            if (btn && !btn.disabled) {
                btn.disabled = true;
                var orig = btn.textContent;
                btn.textContent = btn.getAttribute("data-loading-text") || "Отправка…";
                setTimeout(function () { btn.disabled = false; btn.textContent = orig; }, 8000);
            }
        });
    });

    // Закрытие по Escape для модалок (раздел 7.4)
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            document.querySelectorAll("[data-modal].is-open").forEach(function (m) {
                m.classList.remove("is-open");
            });
        }
    });
    document.querySelectorAll("[data-modal-open]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var id = btn.getAttribute("data-modal-open");
            var modal = document.getElementById(id);
            if (modal) { modal.classList.add("is-open"); }
        });
    });
    document.querySelectorAll("[data-modal-close]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var modal = btn.closest("[data-modal]");
            if (modal) { modal.classList.remove("is-open"); }
        });
    });
    // Клик по затемнённому фону закрывает модалку
    document.querySelectorAll("[data-modal]").forEach(function (modal) {
        modal.addEventListener("click", function (e) {
            if (e.target === modal) { modal.classList.remove("is-open"); }
        });
    });

    // Подтверждение выхода: кнопка в модалке отправляет форму выхода
    var logoutConfirm = document.getElementById("logout-confirm");
    var logoutForm = document.getElementById("logout-form");
    if (logoutConfirm && logoutForm) {
        logoutConfirm.addEventListener("click", function () {
            logoutConfirm.disabled = true;
            logoutConfirm.textContent = "Выходим…";
            logoutForm.submit();
        });
    }
})();
