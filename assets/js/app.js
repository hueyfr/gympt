const weekdayNames = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
const statusLabels = {
    planned: "Rencana",
    completed: "Selesai",
    skipped: "Skip",
    rest: "Recovery",
    unrecorded: "Tidak tercatat"
};

let dashboardData;
let selectedDate;
let shownMonth = new Date();
let charts = {};
const fallbackCharts = new Map();
let fallbackResizeObserver;
let upcomingSessionSlots = [];
let upcomingSessionDraft = [];

async function requestJson(url, options = {}) {
    const response = await fetch(url, options);
    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.error || "Permintaan gagal.");
    }
    return data;
}

function formatDate(dateString, options = { day: "numeric", month: "short" }) {
    return new Intl.DateTimeFormat("id-ID", options).format(new Date(`${dateString}T00:00:00`));
}

function setFeedback(element, message, isError = false) {
    element.textContent = message;
    element.classList.toggle("is-error", isError);
}

function statusClass(status) {
    return `status-${status || "planned"}`;
}

function renderWeek() {
    const grid = document.querySelector("#weekly-grid");
    grid.replaceChildren();

    dashboardData.week.forEach((day) => {
        const card = document.createElement("article");
        card.className = `day-card ${statusClass(day.status)}${day.isToday ? " is-today" : ""}${!day.accessible ? " is-locked" : ""}${day.date === selectedDate ? " is-selected" : ""}`;
        const select = document.createElement("button");
        select.type = "button";
        select.className = "day-card-select";
        select.setAttribute("aria-disabled", String(!day.accessible));
        select.setAttribute("aria-pressed", day.date === selectedDate ? "true" : "false");
        select.innerHTML = `<span class="day-card-top"><span>${day.weekday.slice(0, 3)}</span><span class="day-number">${formatDate(day.date, { day: "numeric" })}</span></span>`;

        const title = document.createElement("strong");
        title.textContent = day.title;
        const status = document.createElement("span");
        status.className = "day-status";
        status.textContent = statusLabels[day.status] || "Rencana";
        select.append(title, status);
        select.addEventListener("click", () => {
            selectedDate = day.date;
            renderWeek();
            renderSession(day);
        });
        card.append(select);

        if (day.canToggleFridaySession) {
            card.classList.add("has-session-swap");
            const replacingWithFullBody = day.sessionType === "football";
            const swap = document.createElement("button");
            swap.type = "button";
            swap.className = "day-card-swap";
            swap.textContent = "⇄";
            swap.title = replacingWithFullBody ? "Ganti Football Priority dengan Full-Body" : "Kembalikan Football Priority";
            swap.setAttribute("aria-label", swap.title);
            swap.addEventListener("click", async () => {
                swap.disabled = true;
                try {
                    const result = await postScheduleAction("toggle_friday_alternative", day.date);
                    await refreshDashboard();
                    await loadStats();
                    const updatedDay = dashboardData.week.find((item) => item.date === day.date);
                    if (updatedDay) {
                        selectedDate = day.date;
                        renderWeek();
                        renderSession(updatedDay);
                    }
                    const notice = document.createElement("p");
                    notice.className = "success-copy";
                    notice.setAttribute("role", "status");
                    notice.textContent = result.message;
                    document.querySelector("#session-detail").append(notice);
                } catch (error) {
                    window.alert(error.message);
                    swap.disabled = false;
                }
            });
            card.append(swap);
        }
        grid.append(card);
    });

    if (!selectedDate) {
        const today = dashboardData.week.find((day) => day.isToday);
        const latestPast = [...dashboardData.week].reverse().find((day) => day.accessible);
        const firstAccessible = dashboardData.week.find((day) => day.accessible);
        const initial = today || latestPast || firstAccessible || dashboardData.week[0];
        selectedDate = initial.date;
        renderWeek();
        renderSession(initial);
    }
}

function makeField(labelText, name, value, type = "text", attributes = {}) {
    const label = document.createElement("label");
    label.className = "input-label";
    label.textContent = labelText;
    const input = document.createElement("input");
    input.name = name;
    input.type = type;
    input.value = value;
    input.required = true;
    Object.entries(attributes).forEach(([key, attributeValue]) => input.setAttribute(key, attributeValue));
    label.append(input);
    return label;
}

function renderSession(day) {
    const panel = document.querySelector("#session-detail");
    panel.replaceChildren();

    const header = document.createElement("div");
    header.className = "detail-heading";
    const kicker = document.createElement("p");
    kicker.className = "eyebrow";
    kicker.textContent = `${day.weekday.toUpperCase()} / ${formatDate(day.date, { day: "numeric", month: "long" })}`;
    const title = document.createElement("h2");
    title.textContent = day.title;
    const status = document.createElement("span");
    status.className = `detail-status ${statusClass(day.status)}`;
    status.textContent = statusLabels[day.status] || "Rencana";
    header.append(kicker, title, status);
    panel.append(header);

    if (day.status === "skipped" && day.skipReason) {
        const reason = document.createElement("p");
        reason.className = "skip-audit-note";
        reason.textContent = `Alasan skip (${day.skipReasonType === "illness" ? "Sakit" : "Lainnya"}): ${day.skipReason}`;
        panel.append(reason);
    }

    if (day.status === "rest" || ["rest", "active_recovery"].includes(day.sessionType)) {
        const rest = document.createElement("div");
        rest.className = "rest-card";
        rest.innerHTML = "<span aria-hidden='true'>↗</span><strong>Recovery juga bagian dari progres.</strong><p>Istirahat, hidrasi, dan tidur cukup membantu tubuh beradaptasi.</p>";
        panel.append(rest);
        return;
    }

    if (day.movedFrom) {
        const movedNote = document.createElement("p");
        movedNote.className = "moved-note";
        movedNote.textContent = `Dipindahkan dari ${formatDate(day.movedFrom, { weekday: "long", day: "numeric", month: "short" })}.`;
        panel.append(movedNote);
    }

    const canLogToday = day.date === dashboardData.today && day.status === "planned";
    if (!day.exercises.length) {
        const empty = document.createElement("p");
        empty.className = "notice-copy";
        empty.textContent = day.sessionType === "football"
            ? "Sesi lapangan tidak memakai pencatatan beban. Tandai selesai setelah latihan bola."
            : "Belum ada gerakan pada sesi ini. Tambahkan gerakan dan targetnya melalui data jadwal.";
        panel.append(empty);
        if (day.sessionType === "football" && canLogToday) {
            const finish = document.createElement("button");
            finish.type = "button";
            finish.className = "button button-green save-workout";
            finish.textContent = "Tandai sesi selesai";
            finish.addEventListener("click", async () => {
                finish.disabled = true;
                try {
                    await postScheduleAction("complete", day.date, { schedule_id: day.scheduleId });
                    await refreshDashboard();
                    await loadStats();
                } catch (error) {
                    finish.disabled = false;
                    window.alert(error.message);
                }
            });
            panel.append(finish);
        }
    } else {
        const form = document.createElement("div");
        form.id = "workout-form";
        form.className = "workout-form";
        day.exercises.forEach((exercise) => {
            const card = document.createElement("article");
            card.className = "exercise-item";
            card.dataset.exerciseId = exercise.id;
            let completedBadge = null;
            if (exercise.isLogged) {
                card.classList.add("is-logged");
                completedBadge = document.createElement("span");
                completedBadge.className = "exercise-completed";
                completedBadge.textContent = "Gerakan selesai";
            }
            const exerciseTop = document.createElement("div");
            exerciseTop.className = "exercise-top";
            const exerciseName = document.createElement("h3");
            exerciseName.textContent = exercise.name;
            const region = document.createElement("span");
            region.className = "region-tag";
            region.textContent = exercise.bodyRegion;
            const toggle = document.createElement("button");
            toggle.type = "button";
            toggle.className = "exercise-toggle";
            toggle.textContent = "↓";
            toggle.setAttribute("aria-label", `Buka audit ${exercise.name}`);
            toggle.setAttribute("aria-expanded", "false");
            exerciseTop.append(exerciseName, region, toggle);

            const details = document.createElement("div");
            details.className = "exercise-details";
            details.hidden = true;
            toggle.addEventListener("click", () => {
                const expanded = toggle.getAttribute("aria-expanded") !== "true";
                details.hidden = !expanded;
                toggle.textContent = expanded ? "↑" : "↓";
                toggle.setAttribute("aria-expanded", String(expanded));
                toggle.setAttribute("aria-label", `${expanded ? "Tutup" : "Buka"} audit ${exercise.name}`);
            });
            const keyPoints = document.createElement("p");
            keyPoints.className = "key-points";
            keyPoints.textContent = exercise.keyPoints;
            const target = document.createElement("p");
            target.className = "target-line";
            const targetParts = [];
            if (exercise.targetSets && exercise.targetReps) {
                targetParts.push(`${exercise.targetSets} set × ${exercise.targetReps} reps`);
            } else {
                targetParts.push(exercise.variationNote ? "Baseline baru" : "Target belum tercatat");
            }
            if (exercise.loadDescription) targetParts.push(exercise.loadDescription);
            if (exercise.restSeconds) targetParts.push(`Istirahat ${exercise.restSeconds} dtk`);
            target.textContent = targetParts.join(" · ");
            const audit = document.createElement("p");
            audit.className = "audit-line";
            audit.textContent = exercise.lastAudit
                ? `Audit terakhir · ${exercise.lastAudit}${exercise.auditDate ? ` · ${formatDate(exercise.auditDate)}` : " · tanggal tidak tercatat"}`
                : "Audit terakhir · belum ada catatan";
            if (!day.accessible) card.classList.add("is-preview");
            details.append(keyPoints, target, audit);
            if (exercise.variationNote) {
                const variation = document.createElement("p");
                variation.className = "variation-note";
                variation.textContent = exercise.variationNote;
                details.append(variation);
            }
            if (!exercise.isLogged && canLogToday) {
                const inputs = document.createElement("div");
                inputs.className = "exercise-inputs";
                const plannedReps = exercise.targetSets && /^\d+$/.test(exercise.targetReps || "")
                    ? Array.from({ length: exercise.targetSets }, () => exercise.targetReps).join(", ")
                    : "";
                const knownWeight = exercise.loadDescription?.match(/^(\d+(?:\.\d+)?)kg/i)?.[1] || "0";
                inputs.append(
                    makeField("Repetisi tiap set", `reps-${exercise.id}`, plannedReps, "text", { placeholder: "12, 12 atau 12/12, 12/12" }),
                    makeField("Beban alat (kg)", `weight-${exercise.id}`, knownWeight, "number", { min: "0", step: "0.5" }),
                    makeField("Tambahan (kg)", `additional-${exercise.id}`, "0", "number", { min: "0", step: "0.5" }),
                    makeField("Label beban ekstra", `load-label-${exercise.id}`, "", "text", { placeholder: "+ 1 Campus pack", maxlength: "100" })
                );
                const save = document.createElement("button");
                save.type = "button";
                save.className = "button button-green exercise-save";
                save.textContent = "Simpan audit";
                save.addEventListener("click", () => saveExerciseWorkout(save, card, day, exercise));
                details.append(inputs, save);
            }
            card.append(exerciseTop);
            if (completedBadge) card.append(completedBadge);
            card.append(details);
            form.append(card);
        });

        if (canLogToday) {
            const notes = document.createElement("label");
            notes.className = "input-label notes-label";
            notes.textContent = "Catatan sesi";
            const notesInput = document.createElement("textarea");
            notesInput.name = "notes";
            notesInput.rows = 2;
            notesInput.maxLength = 1000;
            notesInput.placeholder = "Energi, teknik, atau catatan singkat";
            notes.append(notesInput);
            form.append(notes);
        } else if (!day.accessible) {
            const previewNote = document.createElement("p");
            previewNote.className = "preview-note";
            previewNote.textContent = "Preview sesi. Pencatatan workout tersedia pada hari sesi.";
            form.append(previewNote);
        } else {
            const note = document.createElement("p");
            note.className = "notice-copy historical-note";
            note.textContent = day.status === "unrecorded"
                ? "Hari ini tidak memiliki log yang cukup untuk menentukan hasil sesi."
                : "Log historis hanya ditampilkan; pencatatan dapat dilakukan pada sesi hari ini.";
            form.append(note);
        }
        panel.append(form);
    }

    if (canLogToday) {
        const actionRow = document.createElement("div");
        actionRow.className = "session-actions";
        const skip = document.createElement("button");
        skip.type = "button";
        skip.className = "button button-skip";
        skip.textContent = "Skip workout";
        skip.addEventListener("click", () => skipWorkout(day));
        actionRow.append(skip);
        panel.append(actionRow);
    }
}

async function saveExerciseWorkout(button, card, day, exercise) {
    const form = document.querySelector("#workout-form");
    const sets = [];
    const repsInput = card.querySelector(`[name="reps-${exercise.id}"]`);
    const repsBySet = repsInput.value
        .split(/[\s,]+/)
        .filter(Boolean)
        .map((part) => {
            const match = part.match(/^(\d+)(?:\/(\d+))?$/);
            if (!match) return null;
            const left = Number(match[1]);
            const right = match[2] ? Number(match[2]) : null;
            return { total: right === null ? left : left + right, left, right };
        });
    const weight = Number(card.querySelector(`[name="weight-${exercise.id}"]`).value);
    const additionalWeight = Number(card.querySelector(`[name="additional-${exercise.id}"]`).value);
    const additionalLoadLabel = card.querySelector(`[name="load-label-${exercise.id}"]`).value.trim();
    if (!repsBySet.length || repsBySet.some((reps) => !reps || reps.total < 1 || reps.total > 1000 ||
        (reps.right !== null && (reps.left < 1 || reps.right < 1)))) {
        let message = card.querySelector(".form-feedback");
        if (!message) {
            message = document.createElement("p");
            message.className = "form-feedback is-error";
            message.setAttribute("role", "status");
            card.querySelector(".exercise-details").append(message);
        }
        message.textContent = `Masukkan repetisi per set untuk ${exercise.name}, contoh: 12, 12, 10.`;
        return;
    }
    repsBySet.forEach((reps, index) => {
        sets.push({
            exercise_id: exercise.id,
            set_number: index + 1,
            reps: reps.total,
            reps_left: reps.right === null ? null : reps.left,
            reps_right: reps.right,
            weight_kg: weight,
            additional_weight_kg: additionalWeight,
            additional_load_label: additionalLoadLabel
        });
    });

    button.disabled = true;
    try {
        const result = await requestJson("api/log-workout.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                schedule_id: day.scheduleId,
                workout_date: day.date,
                notes: form.querySelector("[name='notes']")?.value || "",
                sets
            })
        });
        await refreshDashboard();
        await loadStats();
        const updatedDay = dashboardData.week.find((item) => item.date === day.date);
        if (updatedDay) renderSession(updatedDay);
        const message = document.createElement("p");
        message.className = "success-copy";
        message.setAttribute("role", "status");
        message.textContent = result.sessionComplete
            ? "Audit tersimpan. Semua gerakan sesi sudah tercatat."
            : "Audit tersimpan. Lanjutkan gerakan lain untuk menyelesaikan sesi.";
        document.querySelector("#session-detail").append(message);
    } catch (error) {
        const message = document.createElement("p");
        message.className = "form-feedback is-error";
        message.setAttribute("role", "status");
        message.textContent = error.message;
        card.querySelector(".exercise-details").append(message);
    } finally {
        if (button.isConnected) button.disabled = false;
    }
}

async function postScheduleAction(action, date, extra = {}) {
    return requestJson("api/schedule-action.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action, date, ...extra })
    });
}

async function skipWorkout(day) {
    const reason = await requestSkipReason();
    if (!reason) return;
    try {
        await postScheduleAction("skip", day.date, {
            skip_reason_type: reason.type,
            skip_reason: reason.reason
        });
        await refreshDashboard();
        await loadStats();
        const skippedDay = dashboardData.week.find((item) => item.date === day.date);
        if (skippedDay) renderSession(skippedDay);
    } catch (error) {
        window.alert(error.message);
    }
}

function requestSkipReason() {
    return new Promise((resolve) => {
        const dialog = document.createElement("dialog");
        dialog.className = "skip-reason-dialog";
        dialog.setAttribute("aria-labelledby", "skip-reason-title");
        const form = document.createElement("form");
        form.className = "skip-reason-form";
        form.addEventListener("submit", (event) => {
            event.preventDefault();
            const selected = form.querySelector('input[name="skip-reason-type"]:checked');
            if (!selected) {
                form.querySelector(".skip-reason-feedback").textContent = "Pilih alasan skip terlebih dahulu.";
                return;
            }
            const reason = selected.value === "other"
                ? form.querySelector("#skip-reason-other").value.trim()
                : "";
            if (selected.value === "other" && !reason) {
                form.querySelector("#skip-reason-other").setCustomValidity("Tuliskan alasan skip.");
                form.querySelector("#skip-reason-other").reportValidity();
                return;
            }
            dialog.close();
            resolve({ type: selected.value, reason });
        });
        dialog.addEventListener("close", () => {
            dialog.remove();
            resolve(null);
        }, { once: true });

        const heading = document.createElement("h2");
        heading.id = "skip-reason-title";
        heading.textContent = "Alasan skip workout";
        const prompt = document.createElement("p");
        prompt.textContent = "Pilih alasan agar dapat dicatat pada audit latihan.";
        const options = document.createElement("fieldset");
        options.className = "skip-reason-options";
        const legend = document.createElement("legend");
        legend.textContent = "Alasan";
        options.append(legend);
        [["illness", "Sakit"], ["other", "Lainnya"]].forEach(([value, labelText]) => {
            const label = document.createElement("label");
            label.className = "skip-reason-option";
            const radio = document.createElement("input");
            radio.type = "radio";
            radio.name = "skip-reason-type";
            radio.value = value;
            const text = document.createElement("span");
            text.textContent = labelText;
            label.append(radio, text);
            options.append(label);
        });

        const otherLabel = document.createElement("label");
        otherLabel.className = "input-label skip-reason-other";
        otherLabel.htmlFor = "skip-reason-other";
        otherLabel.textContent = "Tuliskan alasan";
        const otherInput = document.createElement("textarea");
        otherInput.id = "skip-reason-other";
        otherInput.maxLength = 500;
        otherInput.rows = 3;
        otherInput.required = true;
        otherInput.disabled = true;
        otherInput.placeholder = "Contoh: ada keperluan keluarga";
        otherLabel.append(otherInput);

        const feedback = document.createElement("p");
        feedback.className = "skip-reason-feedback";
        feedback.setAttribute("role", "alert");
        const actions = document.createElement("div");
        actions.className = "skip-reason-actions";
        const cancel = document.createElement("button");
        cancel.type = "button";
        cancel.className = "button button-skip";
        cancel.textContent = "Batal";
        cancel.addEventListener("click", () => dialog.close());
        const submit = document.createElement("button");
        submit.type = "submit";
        submit.className = "button button-dark";
        submit.textContent = "Lanjutkan";
        actions.append(cancel, submit);
        form.append(heading, prompt, options, otherLabel, feedback, actions);
        dialog.append(form);
        document.body.append(dialog);

        options.addEventListener("change", () => {
            const isOther = form.querySelector('input[name="skip-reason-type"]:checked')?.value === "other";
            otherInput.disabled = !isOther;
            otherInput.required = isOther;
            otherInput.setCustomValidity("");
            if (isOther) otherInput.focus();
        });
        dialog.addEventListener("click", (event) => {
            if (event.target === dialog) dialog.close();
        });
        dialog.showModal();
    });
}

const sessionTypeLabels = {
    training: "Training",
    football: "Football",
    active_recovery: "Active recovery",
    rest: "Rest",
    full_body: "Full-body"
};

async function updateSchedule(payload) {
    return requestJson("api/manage-schedule.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    });
}

function showScheduleFeedback(container, message, isError = false) {
    let feedback = container.querySelector(".schedule-feedback");
    if (!feedback) {
        feedback = document.createElement("p");
        feedback.className = "schedule-feedback";
        feedback.setAttribute("role", "status");
        container.append(feedback);
    }
    feedback.textContent = message;
    feedback.classList.toggle("is-error", isError);
}

function makeScheduleSelect(labelText, name, value, options) {
    const label = document.createElement("label");
    label.className = "input-label";
    label.textContent = labelText;
    const select = document.createElement("select");
    select.name = name;
    options.forEach(([optionValue, optionLabel]) => {
        const option = document.createElement("option");
        option.value = optionValue;
        option.textContent = optionLabel;
        select.append(option);
    });
    select.value = value;
    label.append(select);
    return label;
}

function renderScheduleTemplatePicker() {
    const select = document.querySelector("#schedule-template-select");
    const summary = document.querySelector("#schedule-template-summary");
    const templates = dashboardData.gymSplitTemplates;
    const selectedTemplate = dashboardData.scheduleTemplate;
    select.replaceChildren();
    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = "Pilih template jadwal";
    placeholder.disabled = true;
    placeholder.selected = !templates[selectedTemplate];
    select.append(placeholder);
    Object.entries(templates).forEach(([key, template]) => {
        const option = document.createElement("option");
        option.value = key;
        option.textContent = template.name;
        select.append(option);
    });
    select.value = templates[selectedTemplate] ? selectedTemplate : "";

    const renderSummary = () => {
        const template = templates[select.value];
        summary.replaceChildren();
        if (!template) {
            const prompt = document.createElement("p");
            prompt.textContent = "Pilih salah satu split untuk melihat frekuensi latihan dan tingkat pengalamannya.";
            summary.append(prompt);
            return;
        }
        const facts = document.createElement("strong");
        facts.textContent = `${template.frequency} · ${template.muscle_frequency} · ${template.experience}`;
        const description = document.createElement("p");
        description.textContent = template.description;
        const caution = document.createElement("p");
        caution.className = "schedule-template-caution";
        caution.textContent = select.value === "huey_special_personal"
            ? "Versi ini khusus untuk Huey. Menerapkannya tidak mengubah jadwal, gerakan, atau riwayat yang sedang dipakai."
            : "Jadwal mingguan dan pilihan gerakan saat ini akan diganti. Riwayat latihan tetap tersimpan.";
        const schedule = document.createElement("ul");
        schedule.className = "schedule-template-days";
        Object.entries(template.days).sort(([first, firstDay], [second, secondDay]) =>
            Number(firstDay.weekday || first) - Number(secondDay.weekday || second))
            .forEach(([weekday, day]) => {
                const item = document.createElement("li");
                const dayName = weekdayNames[Number(day.weekday || weekday) % 7];
                item.textContent = `${dayName}: ${day.title}${day.type === "rest" ? " · Istirahat" : ""}`;
                schedule.append(item);
            });
        summary.append(facts, description, schedule, caution);
    };
    select.onchange = renderSummary;
    renderSummary();
}

function renderScheduleCategories() {
    const list = document.querySelector("#schedule-categories");
    list.replaceChildren();
    dashboardData.templates.forEach((template) => {
        const form = document.createElement("form");
        form.className = "schedule-category-row";
        const day = document.createElement("span");
        day.className = "schedule-category-day";
        day.textContent = `${weekdayNames[Number(template.weekday) % 7]} / ${template.title}`;
        const category = makeScheduleSelect("Jenis sesi", "session_type", template.session_type, [
            ["training", sessionTypeLabels.training],
            ["football", sessionTypeLabels.football],
            ["active_recovery", sessionTypeLabels.active_recovery],
            ["rest", sessionTypeLabels.rest],
            ["full_body", sessionTypeLabels.full_body]
        ]);
        const alternative = document.createElement("label");
        alternative.className = "schedule-alternative-option";
        const alternativeInput = document.createElement("input");
        alternativeInput.type = "checkbox";
        alternativeInput.name = "is_alternative";
        alternativeInput.checked = Number(template.is_alternative) === 1;
        alternative.append(alternativeInput, document.createTextNode("Alternatif"));
        const save = document.createElement("button");
        save.type = "submit";
        save.className = "button button-dark schedule-category-save";
        save.textContent = "Simpan";
        form.append(day, category, alternative, save);
        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            save.disabled = true;
            try {
                await updateSchedule({
                    action: "category",
                    schedule_id: Number(template.id),
                    session_type: category.querySelector("select").value,
                    is_alternative: alternativeInput.checked
                });
                await refreshDashboard();
            } catch (error) {
                showScheduleFeedback(form, error.message, true);
            } finally {
                save.disabled = false;
            }
        });
        list.append(form);
    });
}

function renderSchedule() {
    const list = document.querySelector("#schedule-list");
    list.replaceChildren();
    dashboardData.templates.forEach((template) => {
        const row = document.createElement("article");
        row.className = `schedule-row${Number(template.is_alternative) ? " is-alternative" : ""}`;
        const header = document.createElement("div");
        header.className = "schedule-row-header";
        const weekday = document.createElement("span");
        weekday.className = "schedule-weekday";
        weekday.textContent = weekdayNames[Number(template.weekday) % 7];
        const title = document.createElement("strong");
        title.className = "schedule-title";
        title.textContent = template.title;
        const edit = document.createElement("button");
        edit.type = "button";
        edit.className = "schedule-edit";
        edit.setAttribute("aria-label", `Edit ${weekday.textContent}, ${template.title}`);
        edit.title = "Edit nama sesi dan gerakan";
        edit.innerHTML = "<span aria-hidden='true'>✎</span> Edit";
        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "schedule-toggle";
        toggle.textContent = "↓";
        toggle.setAttribute("aria-label", `Buka gerakan ${template.title}`);
        toggle.setAttribute("aria-expanded", "false");
        const type = document.createElement("span");
        type.className = "schedule-type";
        type.textContent = Number(template.is_alternative)
            ? `Alternatif · ${sessionTypeLabels[template.session_type] || template.session_type}`
            : sessionTypeLabels[template.session_type] || template.session_type;
        header.append(weekday, title, edit, toggle, type);

        const content = document.createElement("div");
        content.className = "schedule-content";
        content.hidden = true;
        const movementList = document.createElement("div");
        movementList.className = "schedule-exercises";
        movementList.setAttribute("role", "list");
        let draggedMovement = null;
        let orderBeforeDrag = [];
        const movementOrder = () => Array.from(
            movementList.querySelectorAll(".schedule-exercise"),
            (movement) => Number(movement.dataset.exerciseId)
        );
        const setMovementEditing = (isEditing) => {
            movementList.querySelectorAll(".schedule-exercise").forEach((movement) => {
                movement.draggable = isEditing;
                movement.tabIndex = isEditing ? 0 : -1;
                movement.setAttribute("aria-label", isEditing
                    ? `${movement.querySelector(".schedule-exercise-description strong").textContent}. Seret untuk mengubah urutan, atau gunakan tombol panah atas dan bawah.`
                    : movement.querySelector(".schedule-exercise-description strong").textContent);
            });
        };
        const saveMovementOrder = async (previousOrder) => {
            const exerciseIds = movementOrder();
            if (exerciseIds.every((id, index) => id === previousOrder[index])) return;
            movementList.dataset.saving = "true";
            setMovementEditing(false);
            try {
                await updateSchedule({
                    action: "reorder_exercises",
                    schedule_id: Number(template.id),
                    exercise_ids: exerciseIds
                });
            } catch (error) {
                const movements = new Map(Array.from(
                    movementList.querySelectorAll(".schedule-exercise"),
                    (movement) => [Number(movement.dataset.exerciseId), movement]
                ));
                previousOrder.forEach((id) => {
                    const movement = movements.get(id);
                    if (movement) movementList.append(movement);
                });
                showScheduleFeedback(content, error.message, true);
                setMovementEditing(!editor.hidden);
                delete movementList.dataset.saving;
                return;
            }
            setMovementEditing(!editor.hidden);
            delete movementList.dataset.saving;
        };
        (template.exercises || []).forEach((exercise) => {
            const movement = document.createElement("div");
            movement.className = "schedule-exercise";
            movement.dataset.exerciseId = String(exercise.id);
            movement.setAttribute("role", "listitem");
            movement.setAttribute("aria-label", exercise.name);
            movement.addEventListener("dragstart", (event) => {
                if (movementList.dataset.saving === "true") {
                    event.preventDefault();
                    return;
                }
                draggedMovement = movement;
                orderBeforeDrag = movementOrder();
                movement.classList.add("is-dragging");
                event.dataTransfer.effectAllowed = "move";
                event.dataTransfer.setData("text/plain", String(exercise.id));
            });
            movement.addEventListener("dragend", () => {
                movement.classList.remove("is-dragging");
                if (draggedMovement === movement) {
                    const movements = new Map(Array.from(
                        movementList.querySelectorAll(".schedule-exercise"),
                        (item) => [Number(item.dataset.exerciseId), item]
                    ));
                    orderBeforeDrag.forEach((id) => {
                        const item = movements.get(id);
                        if (item) movementList.append(item);
                    });
                }
                draggedMovement = null;
            });
            movement.addEventListener("keydown", async (event) => {
                if (event.target !== movement) return;
                if (event.key !== "ArrowUp" && event.key !== "ArrowDown") return;
                event.preventDefault();
                const previousOrder = movementOrder();
                const sibling = event.key === "ArrowUp"
                    ? movement.previousElementSibling
                    : movement.nextElementSibling;
                if (!sibling?.classList.contains("schedule-exercise")) return;
                if (event.key === "ArrowUp") {
                    movementList.insertBefore(movement, sibling);
                } else {
                    movementList.insertBefore(sibling, movement);
                }
                await saveMovementOrder(previousOrder);
                movement.focus();
            });
            const description = document.createElement("div");
            description.className = "schedule-exercise-description";
            const movementName = document.createElement("strong");
            movementName.textContent = exercise.name;
            const meta = document.createElement("span");
            meta.className = "schedule-exercise-meta";
            const details = [];
            if (exercise.targetSets && exercise.targetReps) {
                details.push(`${exercise.targetSets} set × ${exercise.targetReps} reps`);
            } else {
                details.push("Belum ada baseline");
            }
            if (exercise.loadDescription) details.push(exercise.loadDescription);
            if (exercise.restSeconds) details.push(`Istirahat ${exercise.restSeconds} dtk`);
            if (exercise.primaryArea && exercise.primaryArea !== "untracked") {
                details.push(`Fokus: ${formatPrimaryArea(exercise.primaryArea)}`);
            }
            meta.textContent = `${exercise.bodyRegion} · ${details.join(" · ")}`;
            description.append(movementName, meta);
            if (exercise.keyPoints) {
                const keyPoints = document.createElement("span");
                keyPoints.className = "schedule-exercise-meta";
                keyPoints.textContent = exercise.keyPoints;
                description.append(keyPoints);
            }
            const remove = document.createElement("button");
            remove.type = "button";
            remove.className = "schedule-remove";
            remove.textContent = "Hapus";
            remove.setAttribute("aria-label", `Hapus ${exercise.name} dari ${template.title}`);
            remove.hidden = true;
            remove.addEventListener("click", async () => {
                if (!window.confirm(`Hapus ${exercise.name} dari ${template.title}?`)) return;
                remove.disabled = true;
                try {
                    await updateSchedule({
                        action: "remove_exercise",
                        schedule_id: Number(template.id),
                        exercise_id: exercise.id
                    });
                    await refreshDashboard();
                } catch (error) {
                    showScheduleFeedback(content, error.message, true);
                    remove.disabled = false;
                }
            });
            movement.append(description, remove);
            movementList.append(movement);
        });
        movementList.addEventListener("dragover", (event) => {
            if (!draggedMovement || movementList.dataset.saving === "true" ||
                !(event.target instanceof Element)) return;
            const target = event.target.closest(".schedule-exercise");
            if (!target || target === draggedMovement) return;
            event.preventDefault();
            const bounds = target.getBoundingClientRect();
            const insertAfter = event.clientY > bounds.top + bounds.height / 2;
            movementList.insertBefore(draggedMovement, insertAfter ? target.nextSibling : target);
        });
        movementList.addEventListener("drop", async (event) => {
            if (!draggedMovement) return;
            event.preventDefault();
            draggedMovement.classList.remove("is-dragging");
            draggedMovement = null;
            await saveMovementOrder(orderBeforeDrag);
        });
        if (!template.exercises?.length) {
            const empty = document.createElement("p");
            empty.className = "schedule-empty";
            empty.textContent = "Belum ada gerakan pada sesi ini.";
            movementList.append(empty);
        }

        const editor = document.createElement("div");
        editor.className = "schedule-editor";
        editor.hidden = true;
        const renameForm = document.createElement("form");
        renameForm.className = "schedule-rename-form";
        const titleLabel = document.createElement("label");
        titleLabel.className = "input-label";
        titleLabel.textContent = "Nama sesi";
        const titleInput = document.createElement("input");
        titleInput.name = "title";
        titleInput.value = template.title;
        titleInput.required = true;
        titleInput.maxLength = 100;
        titleLabel.append(titleInput);
        const renameButton = document.createElement("button");
        renameButton.type = "submit";
        renameButton.className = "button button-dark";
        renameButton.textContent = "Simpan nama";
        renameForm.append(titleLabel, renameButton);
        renameForm.addEventListener("submit", async (event) => {
            event.preventDefault();
            renameButton.disabled = true;
            try {
                await updateSchedule({
                    action: "rename",
                    schedule_id: Number(template.id),
                    title: titleInput.value.trim()
                });
                await refreshDashboard();
            } catch (error) {
                showScheduleFeedback(editor, error.message, true);
            } finally {
                renameButton.disabled = false;
            }
        });

        const addForm = document.createElement("form");
        addForm.className = "schedule-add-form";
        const nameLabel = document.createElement("label");
        nameLabel.className = "input-label";
        nameLabel.textContent = "Gerakan baru";
        const nameInput = document.createElement("input");
        nameInput.name = "name";
        nameInput.placeholder = "Nama gerakan";
        nameInput.required = true;
        nameInput.maxLength = 100;
        nameLabel.append(nameInput);
        const region = makeScheduleSelect("Kategori", "body_region", "upper", [
            ["upper", "Upper body"], ["lower", "Lower body"], ["core", "Core"], ["full", "Full body"]
        ]);
        const areaLabel = document.createElement("label");
        areaLabel.className = "input-label";
        areaLabel.textContent = "Area utama";
        const areaInput = document.createElement("input");
        areaInput.name = "primary_area";
        areaInput.placeholder = "Contoh: lats_biceps";
        areaInput.maxLength = 50;
        areaLabel.append(areaInput);
        const addButton = document.createElement("button");
        addButton.type = "submit";
        addButton.className = "button button-green";
        addButton.textContent = "Tambah gerakan";
        addForm.append(nameLabel, region, areaLabel, addButton);
        const baselineNote = document.createElement("p");
        baselineNote.className = "schedule-baseline-note";
        baselineNote.textContent = "Otot utama ditulis pertama; pisahkan otot sekunder dengan _. Gunakan untracked jika gerakan di luar kelompok statistik.";
        addForm.append(baselineNote);
        addForm.addEventListener("submit", async (event) => {
            event.preventDefault();
            addButton.disabled = true;
            try {
                await updateSchedule({
                    action: "add_exercise",
                    schedule_id: Number(template.id),
                    name: nameInput.value.trim(),
                    body_region: region.querySelector("select").value,
                    primary_area: areaInput.value.trim()
                });
                await refreshDashboard();
            } catch (error) {
                showScheduleFeedback(editor, error.message, true);
                addButton.disabled = false;
            }
        });
        editor.append(renameForm, addForm);
        content.append(movementList, editor);

        toggle.addEventListener("click", () => {
            const expanded = toggle.getAttribute("aria-expanded") !== "true";
            content.hidden = !expanded;
            toggle.textContent = expanded ? "↑" : "↓";
            toggle.setAttribute("aria-expanded", String(expanded));
            toggle.setAttribute("aria-label", `${expanded ? "Tutup" : "Buka"} gerakan ${template.title}`);
        });
        edit.addEventListener("click", () => {
            content.hidden = false;
            editor.hidden = !editor.hidden;
            const expanded = toggle.getAttribute("aria-expanded") !== "true";
            toggle.textContent = "↑";
            toggle.setAttribute("aria-expanded", "true");
            toggle.setAttribute("aria-label", `Tutup gerakan ${template.title}`);
            edit.setAttribute("aria-pressed", String(!editor.hidden));
            movementList.querySelectorAll(".schedule-remove").forEach((button) => {
                button.hidden = editor.hidden;
            });
            setMovementEditing(!editor.hidden);
            if (editor.hidden && !expanded) {
                content.hidden = true;
                toggle.textContent = "↓";
                toggle.setAttribute("aria-expanded", "false");
            }
        });

        row.append(header, content);
        list.append(row);
    });
    if (!dashboardData.templates.length) {
        const empty = document.createElement("p");
        empty.className = "notice-copy";
        empty.textContent = "Belum ada template jadwal.";
        list.append(empty);
    }
    renderScheduleCategories();
}

async function refreshDashboard() {
    const month = `${shownMonth.getFullYear()}-${String(shownMonth.getMonth() + 1).padStart(2, "0")}`;
    dashboardData = await requestJson(`api/dashboard.php?month=${month}`);
    renderScheduleTemplatePicker();
    document.querySelector("#today-label").textContent = new Intl.DateTimeFormat("id-ID", {
        weekday: "long", day: "numeric", month: "long", year: "numeric"
    }).format(new Date(`${dashboardData.today}T00:00:00`));
    document.querySelector("#week-range").textContent = `${formatDate(dashboardData.weekStart)} — ${formatDate(dashboardData.weekEnd)}`;
    document.querySelector("#footer-week").textContent = `${formatDate(dashboardData.weekStart)} — ${formatDate(dashboardData.weekEnd)}`;
    document.querySelector("#weekly-volume").textContent = `${new Intl.NumberFormat("id-ID").format(dashboardData.weeklyVolume)} reps`;
    document.querySelector("#program-goal").textContent = dashboardData.program?.goal || "";
    document.querySelector("#equipment-list").textContent = dashboardData.equipment.join(" · ");
    const ruleList = document.querySelector("#progression-rules");
    ruleList.replaceChildren();
    dashboardData.progressionRules.forEach((rule) => {
        const item = document.createElement("li");
        item.textContent = rule.text;
        ruleList.append(item);
    });
    renderWeek();
    renderSchedule();
    renderUpcomingSessions();
    renderHabitCalendar();
}

function renderUpcomingSessions() {
    const list = document.querySelector("#upcoming-sessions");
    const message = document.querySelector("#schedule-message");
    const applyButton = document.querySelector("#apply-upcoming-sessions");
    const cancelButton = document.querySelector("#cancel-upcoming-sessions");
    list.ondragover = null;
    list.ondrop = null;
    list.ondragstart = null;
    list.ondragend = null;
    list.onkeydown = null;
    applyButton.onclick = null;
    cancelButton.onclick = null;
    list.replaceChildren();
    message.textContent = "";

    upcomingSessionSlots = dashboardData.week;
    const initialIds = upcomingSessionSlots.map((day) => day.scheduleId ? Number(day.scheduleId) : null);
    upcomingSessionDraft = [...initialIds];
    const changed = () => upcomingSessionDraft.some((id, index) => id !== initialIds[index]);
    const updateActions = () => {
        const hasChanges = changed();
        applyButton.disabled = !hasChanges;
        cancelButton.disabled = !hasChanges;
    };
    const titleFor = (scheduleId, day) => {
        const template = dashboardData.templates.find((item) => Number(item.id) === Number(scheduleId));
        if (!scheduleId && ["completed", "skipped"].includes(day.status)) {
            return {
                title: day.title || "Recovery",
                type: sessionTypeLabels[day.sessionType] || day.sessionType || "Recovery"
            };
        }
        return {
            title: template?.title || (scheduleId ? "Sesi latihan" : "Recovery"),
            type: sessionTypeLabels[template?.session_type] || template?.session_type || "Recovery"
        };
    };
    const isMovable = (day) => day.date >= dashboardData.today &&
        !["completed", "skipped"].includes(day.status) &&
        !day.exercises.some((exercise) => exercise.isLogged);
    const swapSessions = (index, targetIndex) => {
        if (targetIndex < 0 || targetIndex >= upcomingSessionSlots.length ||
            !isMovable(upcomingSessionSlots[index]) || !isMovable(upcomingSessionSlots[targetIndex])) return;
        [upcomingSessionDraft[index], upcomingSessionDraft[targetIndex]] =
            [upcomingSessionDraft[targetIndex], upcomingSessionDraft[index]];
        renderRows();
        updateActions();
        list.querySelector(`[data-slot-index="${targetIndex}"]`)?.focus();
    };

    const rows = [];
    const renderRows = () => {
        list.replaceChildren();
        rows.length = 0;
        upcomingSessionSlots.forEach((day, index) => {
            const row = document.createElement("div");
            row.className = "upcoming-session-row";
            row.dataset.scheduleId = String(upcomingSessionDraft[index]);
            row.dataset.slotIndex = String(index);
            row.setAttribute("role", "listitem");
            const movable = isMovable(day);
            row.dataset.movable = String(movable);
            row.draggable = movable && upcomingSessionSlots.length > 1;
            row.tabIndex = movable && upcomingSessionSlots.length > 1 ? 0 : -1;
            const session = titleFor(upcomingSessionDraft[index], day);
            row.setAttribute("aria-label", `${day.weekday}, ${session.title}, ${session.type}${movable
                ? ". Seret sesi ke hari lain atau gunakan tombol panah."
                : ". Sesi ini tidak dapat dipindahkan."}`);
            const weekday = document.createElement("span");
            weekday.className = "upcoming-session-day";
            weekday.textContent = day.weekday;
            const title = document.createElement("strong");
            title.className = "upcoming-session-title";
            title.textContent = session.title;
            const type = document.createElement("span");
            type.className = "upcoming-session-type";
            type.textContent = session.type;
            const controls = document.createElement("span");
            controls.className = "upcoming-session-move-controls";
            [-1, 1].forEach((offset) => {
                const move = document.createElement("button");
                move.type = "button";
                move.className = "upcoming-session-move";
                move.textContent = offset < 0 ? "↑" : "↓";
                move.setAttribute("aria-label", `Pindahkan sesi ${session.title} ${offset < 0 ? "ke hari sebelumnya" : "ke hari berikutnya"}`);
                move.disabled = !movable || !upcomingSessionSlots[index + offset] ||
                    !isMovable(upcomingSessionSlots[index + offset]);
                move.addEventListener("click", () => swapSessions(index, index + offset));
                controls.append(move);
            });
            if (!movable) {
                const lock = document.createElement("span");
                lock.className = "upcoming-session-lock";
                lock.textContent = day.status === "completed" || day.exercises.some((exercise) => exercise.isLogged)
                    ? "Tercatat"
                    : day.status === "skipped" ? "Skip" : "Lewat";
                controls.append(lock);
            }
            row.append(weekday, title, type, controls);
            list.append(row);
            rows.push(row);
        });
    };
    renderRows();
    updateActions();

    if (!rows.length) {
        const empty = document.createElement("p");
        empty.className = "upcoming-session-empty";
        empty.textContent = "Jadwal pekan ini belum tersedia.";
        list.append(empty);
        applyButton.disabled = true;
        cancelButton.disabled = true;
        return;
    }

    let draggedRow = null;
    let dropTargetIndex = null;
    list.ondragstart = (event) => {
        if (!(event.target instanceof Element)) return;
        const row = event.target.closest(".upcoming-session-row");
        if (!row || row.dataset.movable !== "true" || upcomingSessionSlots.length < 2) {
            event.preventDefault();
            return;
        }
        draggedRow = row;
        row.classList.add("is-dragging");
        event.dataTransfer.effectAllowed = "move";
        event.dataTransfer.setData("text/plain", row.dataset.slotIndex);
    };
    list.ondragend = (event) => {
        if (!(event.target instanceof Element)) return;
        const row = event.target.closest(".upcoming-session-row");
        if (!row || row.dataset.movable !== "true") return;
        row.classList.remove("is-dragging");
        if (draggedRow === row) {
            draggedRow = null;
            dropTargetIndex = null;
            list.querySelectorAll(".is-drop-target").forEach((item) => item.classList.remove("is-drop-target"));
        }
    };
    list.onkeydown = (event) => {
        if (!(event.target instanceof Element) || upcomingSessionSlots.length < 2) return;
        if (event.key !== "ArrowUp" && event.key !== "ArrowDown") return;
        const row = event.target.closest(".upcoming-session-row");
        if (!row) return;
        event.preventDefault();
        swapSessions(Number(row.dataset.slotIndex), Number(row.dataset.slotIndex) +
            (event.key === "ArrowUp" ? -1 : 1));
    };

    list.ondragover = (event) => {
        if (!draggedRow || !(event.target instanceof Element)) return;
        const target = event.target.closest(".upcoming-session-row");
        if (!target || target === draggedRow || target.dataset.movable !== "true") return;
        event.preventDefault();
        list.querySelectorAll(".is-drop-target").forEach((item) => item.classList.remove("is-drop-target"));
        target.classList.add("is-drop-target");
        dropTargetIndex = Number(target.dataset.slotIndex);
    };
    list.ondrop = (event) => {
        if (!draggedRow || dropTargetIndex === null) return;
        event.preventDefault();
        const sourceIndex = Number(draggedRow.dataset.slotIndex);
        [upcomingSessionDraft[sourceIndex], upcomingSessionDraft[dropTargetIndex]] =
            [upcomingSessionDraft[dropTargetIndex], upcomingSessionDraft[sourceIndex]];
        draggedRow = null;
        dropTargetIndex = null;
        renderRows();
        updateActions();
    };

    applyButton.onclick = async () => {
        if (!changed()) return;
        applyButton.disabled = true;
        cancelButton.disabled = true;
        list.dataset.saving = "true";
        try {
            const result = await postScheduleAction("reorder_upcoming_sessions", dashboardData.today, {
                schedule_ids: upcomingSessionDraft
            });
            await refreshDashboard();
            setFeedback(message, result.message);
        } catch (error) {
            setFeedback(message, error.message, true);
            updateActions();
        } finally {
            delete list.dataset.saving;
        }
    };
    cancelButton.onclick = () => {
        upcomingSessionDraft = [...initialIds];
        renderRows();
        updateActions();
        message.textContent = "";
    };
}

function renderHabitCalendar() {
    const calendar = document.querySelector("#habit-calendar");
    const monthTitle = document.querySelector("#habit-month");
    calendar.replaceChildren();
    monthTitle.textContent = new Intl.DateTimeFormat("id-ID", { month: "long", year: "numeric" }).format(shownMonth).toUpperCase();
    ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"].forEach((label) => {
        const dayName = document.createElement("span");
        dayName.className = "calendar-weekday";
        dayName.textContent = label;
        calendar.append(dayName);
    });

    const firstDayOffset = new Date(shownMonth.getFullYear(), shownMonth.getMonth(), 1).getDay();
    const numberOfDays = new Date(shownMonth.getFullYear(), shownMonth.getMonth() + 1, 0).getDate();
    for (let blank = 0; blank < firstDayOffset; blank += 1) {
        const spacer = document.createElement("span");
        spacer.className = "calendar-spacer";
        calendar.append(spacer);
    }
    for (let dayNumber = 1; dayNumber <= numberOfDays; dayNumber += 1) {
        const dateString = `${shownMonth.getFullYear()}-${String(shownMonth.getMonth() + 1).padStart(2, "0")}-${String(dayNumber).padStart(2, "0")}`;
        const status = dashboardData.habit[dateString] || "planned";
        const button = document.createElement("button");
        button.type = "button";
        button.className = `calendar-day ${statusClass(status)}${dateString === dashboardData.today ? " is-today" : ""}`;
        button.textContent = String(dayNumber);
        const skipReason = dashboardData.skipReasons?.[dateString];
        const reasonText = skipReason ? ` · Alasan skip: ${skipReason.reason}` : "";
        button.title = `${dateString}: ${statusLabels[status] || "Belum dicatat"}${reasonText}`;
        button.setAttribute("aria-label", `${formatDate(dateString, { weekday: "long", day: "numeric", month: "long" })}: ${statusLabels[status] || "Belum dicatat"}${reasonText}`);
        const isFuture = dateString > dashboardData.today;
        const isPast = dateString < dashboardData.today;
        const alreadyMarked = status === "completed" || status === "skipped" || status === "rest";
        button.disabled = isFuture || isPast || alreadyMarked;
        if (!button.disabled) {
            button.addEventListener("click", async () => {
                try {
                    await postScheduleAction("rest", dateString);
                    await refreshDashboard();
                } catch (error) {
                    window.alert(error.message);
                }
            });
        }
        calendar.append(button);
    }
}

function drawFallbackChart(canvas, labels, datasets, showLegend, stacked = false, chartType = "bar") {
    const bounds = canvas.getBoundingClientRect();
    const width = Math.max(1, bounds.width);
    const height = Math.max(1, bounds.height);
    const pixelRatio = window.devicePixelRatio || 1;
    canvas.width = Math.round(width * pixelRatio);
    canvas.height = Math.round(height * pixelRatio);
    const context = canvas.getContext("2d");
    context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
    context.clearRect(0, 0, width, height);

    if (chartType === "line") {
        const padding = { top: 12, right: 46, bottom: showLegend ? 52 : 34, left: 46 };
        const plotWidth = Math.max(1, width - padding.left - padding.right);
        const plotHeight = Math.max(1, height - padding.top - padding.bottom);
        const scales = datasets.map((dataset) => Math.max(
            1,
            ...dataset.data.filter((value) => typeof value === "number" && Number.isFinite(value))
        ));
        const hasData = datasets.some((dataset) =>
            dataset.data.some((value) => typeof value === "number" && Number.isFinite(value))
        );

        context.font = '11px "DM Sans", sans-serif';
        context.textAlign = "right";
        context.textBaseline = "middle";
        context.fillStyle = "#6c746d";
        context.strokeStyle = "#e7eae3";
        context.lineWidth = 1;
        for (let tick = 0; tick <= 4; tick += 1) {
            const y = padding.top + plotHeight * (1 - tick / 4);
            context.beginPath();
            context.moveTo(padding.left, y);
            context.lineTo(width - padding.right, y);
            context.stroke();
            context.fillText(String(Math.round(scales[0] * tick / 4)), padding.left - 8, y);
            context.textAlign = "left";
            context.fillText(String(Math.round((scales[1] || 1) * tick / 4)), width - padding.right + 8, y);
            context.textAlign = "right";
        }

        datasets.forEach((dataset, datasetIndex) => {
            const color = dataset.borderColor || dataset.backgroundColor;
            const scaleMax = scales[datasetIndex] || 1;
            context.strokeStyle = color;
            context.fillStyle = color;
            context.lineWidth = 2;
            context.beginPath();
            let hasPreviousPoint = false;
            dataset.data.forEach((value, index) => {
                if (typeof value !== "number" || !Number.isFinite(value)) {
                    if (!dataset.spanGaps) hasPreviousPoint = false;
                    return;
                }
                const x = padding.left + plotWidth * (labels.length === 1 ? 0.5 : index / (labels.length - 1));
                const y = padding.top + plotHeight * (1 - value / scaleMax);
                if (hasPreviousPoint) {
                    context.lineTo(x, y);
                } else {
                    context.moveTo(x, y);
                }
                hasPreviousPoint = true;
            });
            context.stroke();
            dataset.data.forEach((value, index) => {
                if (typeof value !== "number" || !Number.isFinite(value)) return;
                const x = padding.left + plotWidth * (labels.length === 1 ? 0.5 : index / (labels.length - 1));
                const y = padding.top + plotHeight * (1 - value / scaleMax);
                context.beginPath();
                context.arc(x, y, 3, 0, Math.PI * 2);
                context.fill();
            });
        });

        context.textAlign = "center";
        context.textBaseline = "top";
        const labelStep = Math.max(1, Math.ceil(labels.length / Math.max(1, Math.floor(plotWidth / 70))));
        labels.forEach((label, index) => {
            if (index % labelStep !== 0 && index !== labels.length - 1) return;
            context.fillStyle = "#6c746d";
            const x = padding.left + plotWidth * (labels.length === 1 ? 0.5 : index / (labels.length - 1));
            context.fillText(label, x, height - padding.bottom + 8);
        });

        if (!hasData) {
            context.fillStyle = "#6c746d";
            context.textBaseline = "middle";
            context.fillText("Belum ada data sesi", padding.left + plotWidth / 2, padding.top + plotHeight / 2);
        }

        if (showLegend) {
            const legendWidth = datasets.reduce((total, dataset) => total + 20 + dataset.label.length * 7, 0);
            let x = Math.max(padding.left, (width - legendWidth) / 2);
            datasets.forEach((dataset) => {
                context.fillStyle = dataset.borderColor || dataset.backgroundColor;
                context.beginPath();
                context.arc(x + 4, height - 10, 4, 0, Math.PI * 2);
                context.fill();
                context.fillStyle = "#6c746d";
                context.textAlign = "left";
                context.textBaseline = "middle";
                context.fillText(dataset.label, x + 13, height - 10);
                x += 20 + dataset.label.length * 7;
            });
        }
        return;
    }

    const padding = { top: 12, right: 12, bottom: showLegend ? 52 : 34, left: 42 };
    const plotWidth = Math.max(1, width - padding.left - padding.right);
    const plotHeight = Math.max(1, height - padding.top - padding.bottom);
    const values = datasets.flatMap((dataset) => dataset.data)
        .filter((value) => typeof value === "number" && Number.isFinite(value) && value > 0);
    const maxValue = stacked
        ? Math.max(1, ...labels.map((_, index) =>
            datasets.reduce((total, dataset) => total + (Number(dataset.data[index]) || 0), 0)
        ))
        : Math.max(1, ...values);
    const scaleMax = Math.max(1, maxValue * 1.12);

    context.font = '11px "DM Sans", sans-serif';
    context.textAlign = "right";
    context.textBaseline = "middle";
    context.fillStyle = "#6c746d";
    context.strokeStyle = "#e7eae3";
    context.lineWidth = 1;
    for (let tick = 0; tick <= 4; tick += 1) {
        const y = padding.top + plotHeight * (1 - tick / 4);
        context.beginPath();
        context.moveTo(padding.left, y);
        context.lineTo(width - padding.right, y);
        context.stroke();
        context.fillText(String(Math.round(scaleMax * tick / 4)), padding.left - 8, y);
    }

    const groupWidth = plotWidth / Math.max(1, labels.length);
    const barWidth = Math.min(34, groupWidth * 0.68 / (stacked ? 1 : datasets.length));
    datasets.forEach((dataset, datasetIndex) => {
        context.fillStyle = dataset.backgroundColor;
        dataset.data.forEach((value, index) => {
            if (typeof value !== "number" || !Number.isFinite(value)) return;
            const x = padding.left + groupWidth * index + groupWidth / 2 +
                (stacked ? 0 : (datasetIndex - (datasets.length - 1) / 2) * barWidth) - barWidth / 2;
            const barHeight = Math.max(0, value / scaleMax * plotHeight);
            const previousHeight = stacked
                ? datasets.slice(0, datasetIndex).reduce((total, previous) =>
                    total + (Number(previous.data[index]) || 0), 0) / scaleMax * plotHeight
                : 0;
            context.fillRect(x, padding.top + plotHeight - previousHeight - barHeight, barWidth, barHeight);
        });
    });

    context.textAlign = "center";
    context.textBaseline = "top";
    labels.forEach((label, index) => {
        context.fillStyle = "#6c746d";
        context.fillText(label, padding.left + groupWidth * (index + 0.5), height - padding.bottom + 8);
    });

    if (!values.length) {
        context.fillStyle = "#6c746d";
        context.textBaseline = "middle";
        context.fillText("Belum ada data terverifikasi", padding.left + plotWidth / 2, padding.top + plotHeight / 2);
    }

    if (showLegend) {
        const legendWidth = datasets.reduce((total, dataset) => total + 20 + dataset.label.length * 7, 0);
        let x = Math.max(padding.left, (width - legendWidth) / 2);
        datasets.forEach((dataset) => {
            context.fillStyle = dataset.backgroundColor;
            context.fillRect(x, height - 14, 8, 8);
            context.fillStyle = "#6c746d";
            context.textAlign = "left";
            context.textBaseline = "middle";
            context.fillText(dataset.label, x + 13, height - 10);
            x += 20 + dataset.label.length * 7;
        });
    }
}

const emptyChartMessage = {
    id: "empty-chart-message",
    afterDraw(chart) {
        const hasData = chart.data.datasets.some((dataset) =>
            dataset.data.some((value) => typeof value === "number" && Number.isFinite(value) && value > 0)
        );
        if (hasData || !chart.chartArea) return;
        const { ctx, chartArea } = chart;
        ctx.save();
        ctx.fillStyle = "#6c746d";
        ctx.font = '12px "DM Sans", sans-serif';
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText("Belum ada data terverifikasi", (chartArea.left + chartArea.right) / 2,
            (chartArea.top + chartArea.bottom) / 2);
        ctx.restore();
    }
};

function renderChart(canvasId, labels, datasets, showLegend = false, stacked = false, chartType = "bar") {
    const canvas = document.querySelector(`#${canvasId}`);
    if (!canvas) return;
    if (charts[canvasId]) {
        charts[canvasId].destroy();
        delete charts[canvasId];
    }

    if (!window.Chart) {
        const fallback = { canvas, labels, datasets, showLegend, stacked, chartType };
        fallbackCharts.set(canvasId, fallback);
        if (window.ResizeObserver) {
            if (!fallbackResizeObserver) {
                fallbackResizeObserver = new ResizeObserver((entries) => {
                    entries.forEach(({ target }) => {
                        const chart = [...fallbackCharts.values()].find((item) => item.canvas === target);
                        if (chart) drawFallbackChart(
                            chart.canvas, chart.labels, chart.datasets, chart.showLegend, chart.stacked, chart.chartType
                        );
                    });
                });
            }
            fallbackResizeObserver.observe(canvas);
        }
        drawFallbackChart(canvas, labels, datasets, showLegend, stacked, chartType);
        return;
    }
    fallbackCharts.delete(canvasId);
    charts[canvasId] = new Chart(canvas, {
        type: chartType,
        data: { labels, datasets: datasets.map((dataset) => ({
            ...dataset,
            ...(chartType === "bar" ? { borderRadius: 3, maxBarThickness: 34 } : {})
        })) },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: showLegend
                    ? { position: "bottom", labels: { usePointStyle: true, boxWidth: 8, color: "#6c746d" } }
                    : { display: false },
                tooltip: { displayColors: false }
            },
            scales: chartType === "line" ? {
                x: {
                    grid: { display: false },
                    ticks: { color: "#6c746d", autoSkip: true, maxRotation: 0 }
                },
                y: {
                    type: "linear",
                    position: "left",
                    beginAtZero: true,
                    title: { display: true, text: "Total repetisi", color: "#6c746d" },
                    grid: { color: "#e7eae3" },
                    ticks: { color: "#3e7958" }
                },
                yWeight: {
                    type: "linear",
                    position: "right",
                    beginAtZero: true,
                    title: { display: true, text: "Beban (kg)", color: "#6c746d" },
                    grid: { drawOnChartArea: false },
                    ticks: { color: "#d38c55" }
                }
            } : {
                x: {
                    stacked,
                    grid: { display: false },
                    ticks: { color: "#6c746d", autoSkip: !stacked, maxRotation: stacked ? 55 : 0, minRotation: stacked ? 45 : 0 }
                },
                y: {
                    stacked,
                    beginAtZero: true,
                    grid: { color: "#e7eae3" },
                    ticks: { color: "#6c746d" }
                }
            }
        },
        plugins: [emptyChartMessage]
    });
}

function makeBarChart(canvasId, label, data, color, labels = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"]) {
    renderChart(canvasId, labels, [{ label, data, backgroundColor: color }]);
}

function makeWeeklyCompareChart(stats) {
    renderChart("weekly-compare-chart", stats.weeklyLabels, [
        { label: "Upper", data: stats.weeklyUpper, backgroundColor: "#3e7958" },
        { label: "Lower", data: stats.weeklyLower, backgroundColor: "#d38c55" }
    ], true);
}

function formatPrimaryArea(primaryArea) {
    const labels = {
        delts: "Delts",
        triceps: "Triceps",
        biceps: "Biceps",
        lats: "Lats",
        quads: "Quads",
        glutes: "Glutes",
        hamstrings: "Hamstrings",
        chest: "Chest",
        abs: "Abs",
        untracked: "Untracked"
    };
    return primaryArea.split("_").map((area) => labels[area] || area).join(" / ");
}

function renderMuscleGroupStats(groups) {
    renderChart("muscle-group-chart", groups.map((group) => group.label), [
        { label: "Direct Volume", data: groups.map((group) => group.direct), backgroundColor: "#2f6848" },
        { label: "Including Indirect Volume", data: groups.map((group) => group.indirect), backgroundColor: "#91c79f" }
    ], true, true);
}

function makeSessionProgressionChart(history) {
    renderChart("exercise-chart", ["0", ...history.map((session) => {
        if (!session.date) return session.sourceWeek;
        const dateLabel = formatDate(session.date, { day: "numeric", month: "short", year: "2-digit" });
        return session.sourceWeek ? `${session.sourceWeek} · ${dateLabel}` : dateLabel;
    })], [
        {
            label: "Total repetisi",
            data: [0, ...history.map((session) => session.totalReps)],
            borderColor: "#3e7958",
            backgroundColor: "#3e7958",
            yAxisID: "y",
            tension: 0,
            spanGaps: true,
            pointStyle: "circle",
            pointRadius: 3,
            pointHoverRadius: 5,
            pointBorderWidth: 2
        },
        {
            label: "Beban tertinggi (kg)",
            data: [0, ...history.map((session) => session.loadKg ?? 0)],
            borderColor: "#d38c55",
            backgroundColor: "#d38c55",
            yAxisID: "yWeight",
            tension: 0,
            spanGaps: true,
            pointStyle: "circle",
            pointRadius: 3,
            pointHoverRadius: 5,
            pointBorderWidth: 2
        }
    ], true, false, "line");
}

function renderSessionHistory(history) {
    const container = document.querySelector("#exercise-history");
    container.replaceChildren();
    history.forEach((session) => {
        const item = document.createElement("article");
        item.className = "exercise-history-item";

        const period = document.createElement("p");
        period.className = "exercise-history-period";
        const dateLabel = session.date
            ? formatDate(session.date, { day: "numeric", month: "short", year: "numeric" })
            : "";
        period.textContent = [session.sourceWeek, dateLabel].filter(Boolean).join(" · ") ||
            "Tanggal/periode tidak tercatat";

        const result = document.createElement("strong");
        result.className = "exercise-history-result";
        result.textContent = session.resultText || "Hasil sesi tidak tercatat";

        const meta = document.createElement("div");
        meta.className = "exercise-history-meta";
        const repetitions = document.createElement("span");
        repetitions.textContent = session.totalReps === null
            ? "Total repetisi tidak tercatat"
            : `${session.totalReps} total repetisi`;
        const load = document.createElement("span");
        load.textContent = session.loadKg !== null
            ? session.loadDescription && session.loadDescription !== "not recorded"
                ? session.loadDescription
                : `${session.loadKg} kg`
            : session.loadDescription && session.loadDescription !== "not recorded"
                ? session.loadDescription
                : "Beban tidak tercatat";
        meta.append(repetitions, load);
        item.append(period, result, meta);
        container.append(item);
    });
}

window.addEventListener("resize", () => {
    fallbackCharts.forEach(({ canvas, labels, datasets, showLegend, stacked, chartType }) => {
        drawFallbackChart(canvas, labels, datasets, showLegend, stacked, chartType);
    });
});

async function loadStats(exerciseId = "") {
    const query = exerciseId ? `?exercise_id=${encodeURIComponent(exerciseId)}` : "";
    const stats = await requestJson(`api/weekly-stats.php${query}`);
    renderMuscleGroupStats(stats.muscleGroups);
    makeWeeklyCompareChart(stats);
    const select = document.querySelector("#exercise-select");
    const selected = exerciseId || select.value;
    if (select.options.length <= 1) {
        const groups = new Map();
        stats.exercises.forEach((exercise) => {
            const groupLabel = exercise.category === "upper"
                ? "Upper body"
                : exercise.category === "lower" ? "Lower body" : "Other";
            if (!groups.has(groupLabel)) {
                const group = document.createElement("optgroup");
                group.label = groupLabel;
                groups.set(groupLabel, group);
            }
            const option = document.createElement("option");
            option.value = exercise.id;
            option.textContent = `${exercise.name} · ${formatPrimaryArea(exercise.primaryArea)}`;
            groups.get(groupLabel).append(option);
        });
        groups.forEach((group) => select.append(group));
    }
    if (selected) {
        select.value = selected;
        const history = stats.exerciseHistory;
        makeSessionProgressionChart(history);
        renderSessionHistory(history);
        document.querySelector("#exercise-chart-caption").textContent = history.length
            ? `${history.length} catatan sesi · kedua garis dimulai dari titik 0. Beban yang tidak tercatat ditampilkan sebagai 0 kg pada grafik.`
            : "Belum ada sesi tercatat untuk gerakan ini.";
    } else {
        makeSessionProgressionChart([]);
        renderSessionHistory([]);
        document.querySelector("#exercise-chart-caption").textContent = "Pilih gerakan untuk melihat progres per sesi.";
    }
}

function changeView(viewName) {
    document.querySelectorAll(".nav-tab").forEach((tab) => {
        const active = tab.dataset.view === viewName;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-selected", String(active));
    });
    document.querySelectorAll(".view").forEach((view) => {
        const active = view.id === `view-${viewName}`;
        view.hidden = !active;
        view.classList.toggle("is-visible", active);
    });
    if (viewName === "stats") {
        loadStats(document.querySelector("#exercise-select").value).catch(showLoadError);
    }
}

function showLoadError(error) {
    const panel = document.querySelector("#weekly-grid");
    panel.replaceChildren();
    const message = document.createElement("p");
    message.className = "error-panel";
    message.textContent = `${error.message} Untuk database lama, jalankan database/upgrade-multi-user.sql. Instalasi baru memerlukan database/schema.sql dan database/sample-data.sql.`;
    panel.append(message);
}

function initializeTracker() {
    if (trackerInitialized) {
        refreshDashboard().then(() => loadStats()).catch(showLoadError);
        return;
    }
    trackerInitialized = true;
    document.querySelectorAll(".nav-tab").forEach((tab) => {
        tab.addEventListener("click", () => changeView(tab.dataset.view));
    });

    document.querySelector("#go-today").addEventListener("click", () => {
        changeView("week");
        const today = dashboardData?.week.find((day) => day.isToday);
        if (today) {
            selectedDate = today.date;
            renderWeek();
            renderSession(today);
        }
    });

    document.querySelector("#exercise-select").addEventListener("change", (event) => {
        loadStats(event.target.value).catch(showLoadError);
    });

    document.querySelector("#calendar-prev").addEventListener("click", async () => {
        shownMonth = new Date(shownMonth.getFullYear(), shownMonth.getMonth() - 1, 1);
        try { await refreshDashboard(); } catch (error) { showLoadError(error); }
    });

    document.querySelector("#calendar-next").addEventListener("click", async () => {
        const nextMonth = new Date(shownMonth.getFullYear(), shownMonth.getMonth() + 1, 1);
        const currentMonth = new Date();
        if (nextMonth > new Date(currentMonth.getFullYear(), currentMonth.getMonth(), 1)) return;
        shownMonth = nextMonth;
        try { await refreshDashboard(); } catch (error) { showLoadError(error); }
    });

    document.querySelector("#schedule-template-form").addEventListener("submit", async (event) => {
        event.preventDefault();
        const templateSelect = document.querySelector("#schedule-template-select");
        const message = document.querySelector("#schedule-template-message");
        const template = dashboardData.gymSplitTemplates[templateSelect.value];
        if (!window.confirm(`Terapkan ${template.name}?\n\nJadwal dan pilihan gerakan mingguan saat ini akan diganti. Riwayat latihan tidak dihapus.`)) {
            return;
        }

        const submit = event.currentTarget.querySelector('button[type="submit"]');
        submit.disabled = true;
        setFeedback(message, "");
        try {
            const result = await updateSchedule({ action: "apply_template", template: templateSelect.value });
            setFeedback(message, result.message);
            await refreshDashboard();
        } catch (error) {
            setFeedback(message, error.message, true);
        } finally {
            submit.disabled = false;
        }
    });

    refreshDashboard().then(() => loadStats()).catch(showLoadError);
}

const authScreen = document.querySelector("#auth-screen");
const onboardingScreen = document.querySelector("#onboarding-screen");
const appShell = document.querySelector(".app-shell");
const loginForm = document.querySelector("#login-form");
const registerForm = document.querySelector("#register-form");
const forgotForm = document.querySelector("#forgot-form");
const authMessage = document.querySelector("#auth-message");
const authToggle = document.querySelector("#auth-toggle");
const forgotToggle = document.querySelector("#forgot-toggle");
const resetBack = document.querySelector("#reset-back");
let authMode = "login";
let trackerInitialized = false;

document.querySelectorAll("[data-password-toggle]").forEach((toggle) => {
    toggle.addEventListener("click", () => {
        const password = toggle.parentElement.querySelector("input");
        const isVisible = password.type === "password";
        password.type = isVisible ? "text" : "password";
        toggle.setAttribute("aria-pressed", String(isVisible));
        toggle.setAttribute("aria-label", isVisible ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
        toggle.innerHTML = isVisible
            ? "<svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"m3 3 18 18\"></path><path d=\"M10.6 10.6a2 2 0 0 0 2.8 2.8\"></path><path d=\"M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.2 4.1\"></path><path d=\"M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4-.8\"></path></svg>"
            : "<svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z\"></path><circle cx=\"12\" cy=\"12\" r=\"3\"></circle></svg>";
    });
});

function showAuthentication(message = "") {
    authScreen.hidden = false;
    onboardingScreen.hidden = true;
    appShell.hidden = true;
    setFeedback(authMessage, message);
}

function showOnboarding(templates) {
    authScreen.hidden = true;
    onboardingScreen.hidden = false;
    appShell.hidden = true;
    renderOnboardingTemplates(templates);
}

function renderOnboardingTemplates(templates) {
    const options = document.querySelector("#onboarding-options");
    const submit = document.querySelector("#onboarding-form button[type='submit']");
    options.replaceChildren(options.querySelector("legend"));
    submit.disabled = true;
    setFeedback(document.querySelector("#onboarding-message"), "");

    Object.entries(templates || {}).forEach(([key, template]) => {
        const card = document.createElement("label");
        card.className = "onboarding-card";

        const heading = document.createElement("span");
        heading.className = "onboarding-card-heading";
        const input = document.createElement("input");
        input.type = "radio";
        input.name = "template";
        input.value = key;
        input.required = true;
        input.addEventListener("change", () => { submit.disabled = false; });
        const titleGroup = document.createElement("span");
        const title = document.createElement("span");
        title.className = "onboarding-card-title";
        title.textContent = template.name;
        const facts = document.createElement("span");
        facts.className = "onboarding-card-facts";
        facts.textContent = `${template.frequency} · ${template.muscle_frequency} · ${template.experience}`;
        titleGroup.append(title, facts);
        heading.append(input, titleGroup);

        const description = document.createElement("p");
        description.className = "onboarding-card-description";
        description.textContent = template.description;
        const days = document.createElement("ul");
        days.className = "onboarding-card-days";
        template.days.forEach((day) => {
            const item = document.createElement("li");
            const dayName = weekdayNames[Number(day.weekday) % 7];
            item.textContent = `${dayName}: ${day.title}${day.type === "rest" ? " · Istirahat" : ""}`;
            days.append(item);
        });
        card.append(heading, description, days);
        options.append(card);
    });
}

function showTracker(user) {
    dashboardData = undefined;
    selectedDate = undefined;
    document.querySelector("#exercise-select").value = "";
    document.querySelector("#account-name").textContent = user.display_name;
    authScreen.hidden = true;
    onboardingScreen.hidden = true;
    appShell.hidden = false;
    initializeTracker();
}

function setAuthMode(mode) {
    authMode = mode;
    loginForm.hidden = mode !== "login";
    registerForm.hidden = mode !== "register";
    forgotForm.hidden = mode !== "forgot";
    authToggle.hidden = mode === "forgot";
    forgotToggle.hidden = mode !== "login";
    resetBack.hidden = mode !== "forgot";

    const headings = {
        login: ["Selamat datang<span class=\"heading-dot\">.</span>", "Masuk untuk melihat jadwal dan riwayat latihan milikmu."],
        register: ["Buat akun<span class=\"heading-dot\">.</span>", "Jadwal dan catatan latihanmu akan disimpan terpisah dari akun lain."],
        forgot: ["Buat kata sandi baru<span class=\"heading-dot\">.</span>", "Masukkan token sekali pakai yang diberikan admin."]
    };
    document.querySelector("#auth-heading").innerHTML = headings[mode][0];
    document.querySelector(".auth-description").textContent = headings[mode][1];
    authToggle.textContent = mode === "register" ? "Sudah punya akun? Masuk" : "Belum punya akun? Daftar";
    setFeedback(authMessage, "");
}

authToggle.addEventListener("click", () => {
    setAuthMode(authMode === "register" ? "login" : "register");
});

forgotToggle.addEventListener("click", () => setAuthMode("forgot"));
resetBack.addEventListener("click", () => setAuthMode("login"));

async function submitAuthentication(form, action) {
    const data = Object.fromEntries(new FormData(form).entries());
    data.action = action;
    if (action === "login") {
        data.remember = form.elements.remember.checked;
    }
    const result = await requestJson("api/auth.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data)
    });
    if (result.onboardingRequired) {
        showOnboarding(result.scheduleTemplates);
    } else {
        showTracker(result.user);
    }
}

loginForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    try {
        await submitAuthentication(loginForm, "login");
    } catch (error) {
        setFeedback(authMessage, error.message, true);
    }
});

registerForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    try {
        await submitAuthentication(registerForm, "register");
    } catch (error) {
        setFeedback(authMessage, error.message, true);
    }
});

forgotForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const submit = forgotForm.querySelector('button[type="submit"]');
    submit.disabled = true;
    try {
        const data = Object.fromEntries(new FormData(forgotForm).entries());
        data.action = "reset_password";
        const result = await requestJson("api/auth.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });
        forgotForm.reset();
        setAuthMode("login");
        setFeedback(authMessage, result.message);
    } catch (error) {
        setFeedback(authMessage, error.message, true);
    } finally {
        submit.disabled = false;
    }
});

document.querySelector("#onboarding-form").addEventListener("submit", async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const selectedTemplate = new FormData(form).get("template");
    const submit = form.querySelector('button[type="submit"]');
    const message = document.querySelector("#onboarding-message");
    if (typeof selectedTemplate !== "string" || !selectedTemplate) return;

    submit.disabled = true;
    setFeedback(message, "");
    try {
        await updateSchedule({ action: "apply_template", template: selectedTemplate });
        const session = await requestJson("api/auth.php");
        if (!session.authenticated || session.onboardingRequired) {
            throw new Error("Template belum tersimpan. Silakan coba lagi.");
        }
        showTracker(session.user);
    } catch (error) {
        setFeedback(message, error.message, true);
        submit.disabled = false;
    }
});

document.querySelector("#logout-button").addEventListener("click", async () => {
    try {
        await requestJson("api/auth.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "logout" })
        });
        showAuthentication();
    } catch (error) {
        window.alert(error.message);
    }
});

requestJson("api/auth.php")
    .then((session) => {
        if (!session.authenticated) {
            showAuthentication();
        } else if (session.onboardingRequired) {
            showOnboarding(session.scheduleTemplates);
        } else {
            showTracker(session.user);
        }
    })
    .catch((error) => showAuthentication(error.message));
