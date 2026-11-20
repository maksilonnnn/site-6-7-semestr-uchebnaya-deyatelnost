/* «Опора» — инлайн-редактирование оценок в журнале (раздел 4.3, шаг 8):
 * клик по оценке открывает выбор 1–5 / удаление; отправка в /api/grade.php. */
(function () {
    "use strict";

    document.querySelectorAll("[data-grade-student]").forEach(function (cell) {
        cell.addEventListener("click", function (e) {
            if (e.target.tagName === "BUTTON" || e.target.closest("form")) { return; }
            var studentId = parseInt(cell.getAttribute("data-grade-student"), 10);
            var testId = cell.getAttribute("data-grade-test");
            var topicId = cell.getAttribute("data-grade-topic");
            var value = cell.getAttribute("data-grade-value") || "";
            var gradeId = cell.getAttribute("data-grade-id") || "";

            var menu = document.createElement("div");
            menu.className = "grade-menu card";
            menu.style.position = "absolute";
            menu.style.zIndex = "40";
            var html = "";
            for (var v = 1; v <= 5; v++) {
                html += '<button type="button" data-v="' + v + '" class="btn ' +
                    (String(v) === value ? "btn-dark" : "btn-ghost") + ' btn-sm">' + v + "</button> ";
            }
            if (gradeId) {
                html += '<button type="button" data-v="del" class="btn btn-danger btn-sm">Удалить</button>';
            }
            menu.innerHTML = html;
            cell.style.position = "relative";
            cell.appendChild(menu);

            function close() { menu.remove(); document.removeEventListener("click", onDoc, true); }
            function onDoc(ev) { if (!menu.contains(ev.target)) { close(); } }
            setTimeout(function () { document.addEventListener("click", onDoc, true); }, 0);

            menu.addEventListener("click", function (ev) {
                var btn = ev.target.closest("button[data-v]");
                if (!btn) { return; }
                var v = btn.getAttribute("data-v");
                var body = { student_id: studentId };
                if (testId) { body.scope = "test"; body.test_id = parseInt(testId, 10); }
                else { body.scope = "topic"; body.topic_id = parseInt(topicId, 10); }
                if (v === "del") { body.delete = true; body.grade_id = parseInt(gradeId, 10); }
                else { body.value = parseInt(v, 10); }

                fetch(window.OPORA.base + "/api/grade.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json", "X-CSRF-Token": window.OPORA.csrf },
                    credentials: "same-origin",
                    body: JSON.stringify(body)
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res.ok) { window.location.reload(); }
                    else { window.alert(res.error || "Не удалось сохранить оценку"); }
                }).catch(function () { window.alert("Ошибка сети"); });
                close();
            });
        });
    });
})();
