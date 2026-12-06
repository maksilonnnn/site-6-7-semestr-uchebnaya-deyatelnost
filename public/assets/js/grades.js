/* «Опора» — журнал класса (раздел 4.3, шаг 8):
 * клик по оценке или прочерку открывает grade-menu-card с выбором 1–5 / удалением.
 * Выбор запоминается на странице и отправляется в /api/grade.php только после
 * нажатия «Подтвердить» внизу журнала. */
(function () {
    "use strict";

    /* R5: зелёный toast «Все данные сохранены» после автоперезагрузки журнала.
     * Флаг кладётся в sessionStorage в ветке успеха (ниже), а здесь, на свежей
     * странице, превращается в toast, который исчезает через 5 секунд. */
    var SAVED_TOAST_KEY = "oporaGradeSavedToast";

    function showSavedToast() {
        var toast = document.createElement("div");
        toast.className = "toast toast-success"; // тот же зелёный стиль, что у flash-сообщений
        toast.setAttribute("role", "status");
        toast.textContent = "Все данные сохранены";
        var host = document.querySelector("main.content") || document.body;
        host.insertBefore(toast, host.firstChild); // «сверху», как серверные flash-плашки
        window.scrollTo(0, 0);                    // преподаватель мог быть внизу журнала
        setTimeout(function () { toast.remove(); }, 5000); // исчезает через 5 секунд
    }

    try {
        var savedAt = sessionStorage.getItem(SAVED_TOAST_KEY);
        if (savedAt !== null) {
            sessionStorage.removeItem(SAVED_TOAST_KEY); // флаг одноразовый: F5 больше не покажет toast
            if (Date.now() - parseInt(savedAt, 10) < 10000) { // «залежавшийся» флаг не показываем
                showSavedToast();
            }
        }
    } catch (err) { /* приватный режим: без toast, сохранение работает как обычно */ }

    var pending = new Map();
    var open = null;

    var actions = document.getElementById("grade-actions");
    var info = document.getElementById("grade-actions-info");
    var confirmBtn = actions ? actions.querySelector("[data-grade-confirm]") : null;
    var cancelBtn = actions ? actions.querySelector("[data-grade-cancel]") : null;

    if (!actions) { return; }

    function keyFor(cell) {
        return cell.getAttribute("data-grade-student") + ":" + cell.getAttribute("data-grade-test");
    }

    function originalValue(cell) {
        var v = cell.getAttribute("data-grade-value");
        return v === null || v === "" ? null : parseInt(v, 10);
    }

    function originalGradeId(cell) {
        var id = cell.getAttribute("data-grade-id");
        return id ? parseInt(id, 10) : 0;
    }

    function effectiveValue(cell) {
        var item = pending.get(keyFor(cell));
        return item ? item.value : originalValue(cell);
    }

    function applyCell(cell) {
        var btn = cell.querySelector(".grade-cell");
        if (!btn) { return; }
        var value = effectiveValue(cell);
        btn.className = "grade-cell" + (value === null
            ? " grade-cell-empty"
            : (value <= 3 ? " g3" : (value === 4 ? " g4" : "")));
        btn.textContent = value === null ? "—" : String(value);
        if (pending.has(keyFor(cell))) {
            btn.classList.add("is-pending");
        }
    }

    function refreshActions() {
        var n = pending.size;
        actions.hidden = n === 0;
        if (info) {
            info.textContent = n === 0 ? "" : "Не сохранено изменений: " + n;
        }
        if (confirmBtn) { confirmBtn.disabled = false; }
        if (cancelBtn) { cancelBtn.disabled = false; }
    }

    function choose(cell, value) {
        var key = keyFor(cell);
        var original = originalValue(cell);
        if (value === original) {
            pending.delete(key);
        } else {
            pending.set(key, {
                studentId: parseInt(cell.getAttribute("data-grade-student"), 10),
                testId: parseInt(cell.getAttribute("data-grade-test"), 10),
                value: value,
                gradeId: originalGradeId(cell)
            });
        }
        applyCell(cell);
        refreshActions();
    }

    function closeMenu() {
        if (!open) { return; }
        document.removeEventListener("click", onDocClick, true);
        open.menu.remove();
        open = null;
    }

    function onDocClick(ev) {
        if (open && !open.menu.contains(ev.target)) {
            closeMenu();
        }
    }

    function openMenu(cell) {
        closeMenu();

        var menu = document.createElement("div");
        menu.className = "grade-menu grade-menu-card";
        var current = effectiveValue(cell);

        for (var v = 1; v <= 5; v++) {
            var b = document.createElement("button");
            b.type = "button";
            b.setAttribute("data-v", String(v));
            b.className = "btn btn-sm " + (current === v ? "btn-dark" : "btn-ghost");
            b.textContent = String(v);
            menu.appendChild(b);
        }
        if (current !== null) {
            var del = document.createElement("button");
            del.type = "button";
            del.setAttribute("data-v", "del");
            del.className = "btn btn-danger btn-sm";
            del.textContent = "Убрать";
            menu.appendChild(del);
        }

        cell.appendChild(menu);
        open = { menu: menu, cell: cell };

        menu.addEventListener("click", function (ev) {
            var btn = ev.target.closest("button[data-v]");
            if (!btn) { return; }
            var raw = btn.getAttribute("data-v");
            choose(cell, raw === "del" ? null : parseInt(raw, 10));
            closeMenu();
        });

        setTimeout(function () {
            document.addEventListener("click", onDocClick, true);
        }, 0);
    }

    document.querySelectorAll(".grade-cell-wrap[data-grade-student]").forEach(function (cell) {
        cell.addEventListener("click", function (ev) {
            if (ev.target.closest(".grade-menu")) { return; }
            openMenu(cell);
        });
    });

    if (cancelBtn) {
        cancelBtn.addEventListener("click", function () {
            pending.clear();
            document.querySelectorAll(".grade-cell-wrap[data-grade-student]").forEach(applyCell);
            refreshActions();
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener("click", function () {
            if (pending.size === 0) { return; }

            var items = Array.from(pending.values());
            confirmBtn.disabled = true;
            if (cancelBtn) { cancelBtn.disabled = true; }

            var errors = [];
            var chain = Promise.resolve();

            items.forEach(function (item) {
                chain = chain.then(function () {
                    var body;
                    if (item.value === null) {
                        if (!item.gradeId) { return; }
                        body = { delete: true, grade_id: item.gradeId };
                    } else {
                        body = {
                            student_id: item.studentId,
                            scope: "test",
                            test_id: item.testId,
                            value: item.value
                        };
                    }
                    return fetch(window.OPORA.base + "/api/grade.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/json", "X-CSRF-Token": window.OPORA.csrf },
                        credentials: "same-origin",
                        body: JSON.stringify(body)
                    }).then(function (r) {
                        return r.json();
                    }).then(function (res) {
                        if (!res.ok) {
                            errors.push(res.error || "Не удалось сохранить оценку");
                        }
                    }).catch(function () {
                        errors.push("Ошибка сети");
                    });
                });
            });

            chain.then(function () {
                if (errors.length > 0) {
                    window.alert(errors[0]);
                    confirmBtn.disabled = false;
                    if (cancelBtn) { cancelBtn.disabled = false; }
                    return;
                }
                // R4 (НЕ нарушать!): сброс несохранённых изменений ДО reload, иначе
                // beforeunload покажет системный диалог «Остаться на странице?».
                pending.clear();
                // R5: немедленно прячем панель с кнопками — никакого вида «вечной загрузки»
                // и курсора-колёсика (actions.hidden=true; работает вместе с CSS-фиксом
                // .grade-actions[hidden] из правки 2).
                refreshActions();
                // R5: одноразовый флаг — на перезагруженной странице появится зелёный toast.
                try { sessionStorage.setItem(SAVED_TOAST_KEY, String(Date.now())); } catch (err) {}
                window.location.reload();
            });
        });
    }

    window.addEventListener("beforeunload", function (ev) {
        if (pending.size === 0) { return; }
        ev.preventDefault();
        ev.returnValue = "";
    });
})();
