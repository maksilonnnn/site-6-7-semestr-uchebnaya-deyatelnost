/* «Опора» — прохождение теста (раздел 5.4):
 * старт попытки через /api/test_start.php перед показом формы;
 * автосохранение ответов раз в 30 секунд для тестов с лимитом времени (FR-TEST-18, P2);
 * отправка через /api/test_submit.php; правильные ответы показывает сервер ПОСЛЕ завершения. */
(function () {
    "use strict";

    var form = document.getElementById("test-form");
    if (!form) { return; }

    var testId = parseInt(form.getAttribute("data-test-id"), 10);
    var attemptId = form.getAttribute("data-attempt-id");
    var timeLeft = form.getAttribute("data-time-left"); // секунды или пусто
    var timerEl = document.getElementById("test-timer");
    var submitBtn = form.querySelector("button[type=submit]");
    var opora = window.OPORA || {};
    var base = opora.base || "";
    var headers = { "Content-Type": "application/json", "X-CSRF-Token": opora.csrf || "" };

    function api(path, body) {
        return fetch(base + "/api/" + path, {
            method: "POST", headers: headers, credentials: "same-origin",
            body: JSON.stringify(body || {})
        }).then(function (r) { return r.json(); });
    }

    // Старт попытки: если попытки ещё нет — создаём до первого ответа (FR-TEST-11).
    // Кнопка отправки заблокирована, пока попытка не создана: иначе ответы уйдут в никуда.
    if (!attemptId) {
        if (submitBtn) { submitBtn.disabled = true; }
        api("test_start.php", { test_id: testId }).then(function (res) {
            if (!res.ok) {
                var err = document.getElementById("test-error");
                if (err) { err.textContent = res.error || "Не удалось начать попытку"; err.hidden = false; }
                form.querySelectorAll("input, button").forEach(function (el) { el.disabled = true; });
                return;
            }
            attemptId = res.attempt_id;
            form.setAttribute("data-attempt-id", attemptId);
            if (submitBtn) { submitBtn.disabled = false; }
            if (res.deadline_at && timerEl && typeof res.seconds_left === "number") {
                startTimer(res.seconds_left);
            }
        }).catch(function () {
            var err = document.getElementById("test-error");
            if (err) { err.textContent = "Не удалось начать попытку: проверьте соединение и обновите страницу"; err.hidden = false; }
            form.querySelectorAll("input, button").forEach(function (el) { el.disabled = true; });
        });
    }

    // Таймер для тестов с лимитом времени (P2)
    function startTimer(seconds) {
        if (!timerEl || !isFinite(seconds)) { return; }
        var left = Math.ceil(seconds);
        var int = setInterval(function () {
            left -= 1;
            if (left <= 0) {
                clearInterval(int);
                timerEl.textContent = "Время вышло";
                submitForm();
                return;
            }
            var m = Math.floor(left / 60), s = left % 60;
            timerEl.textContent = "Осталось: " + m + ":" + (s < 10 ? "0" : "") + s;
        }, 1000);
    }
    if (timeLeft && timerEl) {
        startTimer(parseInt(timeLeft, 10));
    }

    // Автосохранение не реже раза в 30 секунд; для тестов с лимитом — раз в 10 секунд (FR-TEST-18, P2)
    function collectAnswers() {
        var data = {};
        form.querySelectorAll("input[type=radio]:checked").forEach(function (r) {
            var qid = r.name.replace(/^q_/, "");
            data[qid] = parseInt(r.value, 10);
        });
        return data;
    }
    setInterval(function () {
        if (!attemptId || form.getAttribute("data-finished") === "1") { return; }
        api("test_save.php", { attempt_id: parseInt(attemptId, 10), answers: collectAnswers() })
            .catch(function () {});
    }, timeLeft ? 10000 : 30000);

    // Отправка ответов на сервер (FR-TEST-5: проверка на сервере)
    function submitForm() {
        form.setAttribute("data-finished", "1");
        if (!attemptId) {
            var startErr = document.getElementById("test-error");
            if (startErr) { startErr.textContent = "Попытка ещё не создана. Подождите секунду и нажмите снова."; startErr.hidden = false; }
            form.setAttribute("data-finished", "0");
            return;
        }
        var body = { attempt_id: parseInt(attemptId, 10), answers: collectAnswers() };
        api("test_submit.php", body).then(function (res) {
            if (res.ok) {
                window.location.href = base + "/result.php?attempt_id=" + res.attempt_id;
            } else if (res.expired) {
                // Время вышло: сервер завершил попытку по сохранённым ответам — сразу к результату.
                window.location.href = base + "/result.php?attempt_id=" + body.attempt_id;
            } else {
                var err = document.getElementById("test-error");
                if (err) { err.textContent = res.error || "Ошибка проверки"; err.hidden = false; }
                resetSubmit();
            }
        }).catch(function () {
            var err = document.getElementById("test-error");
            if (err) { err.textContent = "Ошибка сети, попробуйте ещё раз"; err.hidden = false; }
            resetSubmit();
        });
    }

    function resetSubmit() {
        form.setAttribute("data-finished", "0");
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = "Завершить и проверить"; }
    }

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = "Проверяем…"; }
        submitForm();
    });
})();
