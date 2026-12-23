import "./bootstrap";

import Alpine from "alpinejs";

window.Alpine = Alpine;

Alpine.start();

document.querySelectorAll("[data-admin-seat-hold-countdown]").forEach((countdown) => {
    const expiresAt = Number(countdown.dataset.expiresAt);
    const activeStatus = countdown.querySelector("[data-admin-seat-hold-active]");
    const expiredStatus = countdown.querySelector("[data-admin-seat-hold-expired]");
    const remaining = countdown.querySelector("[data-admin-seat-hold-remaining]");
    const time = countdown.querySelector("[data-admin-seat-hold-time]");

    if (!Number.isFinite(expiresAt) || !activeStatus || !expiredStatus || !remaining || !time) {
        console.error("Seat-hold countdown is missing valid expiration data or required elements.");
        return;
    }

    let timer;
    const updateCountdown = () => {
        const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
        time.textContent = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, "0")}`;

        if (seconds === 0) {
            activeStatus.hidden = true;
            expiredStatus.hidden = false;
            expiredStatus.classList.remove("hidden");
            remaining.hidden = true;
            window.clearInterval(timer);
        }
    };

    updateCountdown();
    if (expiresAt > Date.now()) timer = window.setInterval(updateCountdown, 1000);
});

document.querySelectorAll("[data-live-search]").forEach((form) => {
    const results = document.querySelector(form.dataset.results);
    const status = form.parentElement.querySelector("[data-live-status]");
    if (!results || !status) return;

    let timer;
    let controller;
    let requestNumber = 0;

    const buildUrl = () => {
        const url = new URL(form.action, window.location.href);
        const params = new URLSearchParams();

        new FormData(form).forEach((value, key) => {
            if (typeof value === "string" && value.trim() !== "") params.set(key, value);
        });

        url.search = params.toString();
        return url;
    };

    const loadResults = async (url = buildUrl()) => {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const currentRequest = ++requestNumber;
        results.setAttribute("aria-busy", "true");
        status.setAttribute("role", "status");
        status.classList.remove("text-rose-700");
        status.textContent = "Loading results…";

        try {
            const response = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
                signal: controller.signal,
            });
            if (response.redirected || !response.ok) throw new Error(`Request failed (${response.status}).`);

            results.innerHTML = await response.text();
            window.history.replaceState({}, "", url);
            status.textContent = "Results updated.";
        } catch (error) {
            if (error.name === "AbortError" || currentRequest !== requestNumber) return;

            status.setAttribute("role", "alert");
            status.classList.add("text-rose-700");
            status.textContent = "Could not load results. Please try again.";
        } finally {
            if (currentRequest === requestNumber) results.setAttribute("aria-busy", "false");
        }
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        clearTimeout(timer);
        loadResults();
    });

    form.addEventListener("input", (event) => {
        if (!event.target.matches("[data-live-input]")) return;
        clearTimeout(timer);
        timer = setTimeout(() => loadResults(), 300);
    });

    form.addEventListener("change", (event) => {
        if (event.target.matches("[data-live-filter]")) loadResults();
    });

    form.addEventListener("click", (event) => {
        const clearButton = event.target.closest("[data-live-clear]");
        if (clearButton) {
            event.preventDefault();
            form.querySelectorAll('input[type="search"], select').forEach((input) => { input.value = ""; });
            form.querySelector('[name="sort"]').value = form.dataset.defaultSort;
            form.querySelector('[name="direction"]').value = form.dataset.defaultDirection;
            loadResults();
            return;
        }

        const sortButton = event.target.closest("[data-sort]");
        if (sortButton) {
            const sortInput = form.querySelector('[name="sort"]');
            const directionInput = form.querySelector('[name="direction"]');
            directionInput.value = sortInput.value === sortButton.dataset.sort
                ? (directionInput.value === "asc" ? "desc" : "asc")
                : form.dataset.defaultDirection;
            sortInput.value = sortButton.dataset.sort;
            loadResults();
        }
    });

    results.addEventListener("click", (event) => {
        const link = event.target.closest("a[href]");
        if (!link || !link.href) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== new URL(form.action).pathname || !url.searchParams.has("page")) return;

        event.preventDefault();
        loadResults(url);
    });
});

document.querySelectorAll("[data-seat-hold-countdown]").forEach((countdown) => {
    if (countdown.dataset.countdownInitialized === "true") return;
    countdown.dataset.countdownInitialized = "true";

    const expiredUrl = countdown.dataset.expiredUrl;
    const seatSelectionUrl = countdown.dataset.seatSelectionUrl;
    let expiresAt = Number(countdown.dataset.holdExpiresAt);
    const timeElement = countdown.querySelector("[data-seat-hold-time]");
    const messageElement = countdown.querySelector("[data-seat-hold-message]");
    const expiredModal = document.querySelector("[data-seat-hold-expired-modal]");
    const confirmButton = expiredModal?.querySelector("[data-seat-hold-expired-confirm]");
    const hasNativeDialog = typeof expiredModal?.showModal === "function"
        && typeof expiredModal.close === "function";
    if (expiredModal && !hasNativeDialog) expiredModal.style.display = "none";

    if (
        !expiredUrl
        || !seatSelectionUrl
        || !Number.isFinite(expiresAt)
        || expiresAt <= 0
        || !timeElement
        || !messageElement
        || !expiredModal
        || !confirmButton
    ) return;

    const openExpiredModal = () => {
        if (hasNativeDialog) {
            if (!expiredModal.open) expiredModal.showModal();
            return;
        }

        expiredModal.setAttribute("open", "");
        expiredModal.style.display = "block";
        expiredModal.setAttribute("role", "dialog");
        expiredModal.setAttribute("aria-modal", "true");
    };
    const closeExpiredModal = () => {
        if (hasNativeDialog) {
            if (expiredModal.open) expiredModal.close();
            return;
        }

        expiredModal.removeAttribute("open");
        expiredModal.style.display = "none";
        expiredModal.removeAttribute("aria-modal");
    };

    countdown.hidden = false;
    let modalShown = false;
    let redirecting = false;
    let expirationRequestInProgress = false;
    let expirationRequestAttempts = 0;
    let expirationCheckStopped = false;

    const requestExpiration = () => {
        if (expirationRequestInProgress || expirationCheckStopped) return;
        expirationRequestInProgress = true;
        expirationRequestAttempts += 1;

        fetch(expiredUrl, {
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        })
            .then((response) => {
                if (!response.ok) throw new Error(`Seat-hold expiration request failed (${response.status}).`);
                return response.json();
            })
            .then((result) => {
                if (result.status === "active") {
                    if (Number.isFinite(Number(result.expiresAt))) {
                        expiresAt = Number(result.expiresAt);
                    }
                    modalShown = false;
                    closeExpiredModal();
                    messageElement.classList.add("sr-only");
                    messageElement.classList.remove("text-sm", "text-red-600");
                    messageElement.textContent = "Complete your booking before the countdown ends.";
                    updateCountdown();
                    return;
                }

                if (result.status === "protected") {
                    expirationCheckStopped = true;
                    modalShown = false;
                    closeExpiredModal();

                    if (result.redirect) {
                        redirecting = true;
                        window.location.assign(result.redirect);
                    } else {
                        countdown.hidden = true;
                    }
                    return;
                }

                if (result.status !== "expired") {
                    throw new Error("Seat-hold expiration response was invalid.");
                }

                expirationCheckStopped = true;
                messageElement.textContent = "Your seat reservation time has expired.";
                openExpiredModal();
            })
            .catch((error) => {
                console.error(error);

                if (expirationRequestAttempts < 2) {
                    window.setTimeout(() => {
                        modalShown = false;
                        closeExpiredModal();
                        updateCountdown();
                    }, 2000);
                } else {
                    expirationCheckStopped = true;
                    modalShown = false;
                    messageElement.classList.remove("sr-only");
                    messageElement.classList.add("text-sm", "text-red-600");
                    messageElement.textContent = "We couldn't verify your expired seat hold. Please refresh the page.";
                }
            })
            .finally(() => {
                expirationRequestInProgress = false;
            });
    };

    expiredModal.addEventListener("cancel", (event) => event.preventDefault());
    confirmButton.addEventListener("click", () => {
        if (redirecting) return;
        redirecting = true;

        window.location.assign(seatSelectionUrl);
    });

    const updateCountdown = () => {
        const remainingMs = Math.max(0, expiresAt - Date.now());
        const remainingSeconds = Math.ceil(remainingMs / 1000);
        const minutes = Math.floor(remainingSeconds / 60);
        const seconds = remainingSeconds % 60;

        timeElement.textContent = `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
        timeElement.style.color = remainingSeconds < 10
            ? "#b91c1c"
            : remainingSeconds < 30
                ? "#b45309"
                : "";

        if (remainingSeconds === 0 && !modalShown) {
            modalShown = true;
            requestExpiration();
        }
    };

    updateCountdown();
    window.setInterval(updateCountdown, 1000);
    window.addEventListener("pageshow", updateCountdown);
    document.addEventListener("visibilitychange", () => {
        if (!document.hidden) updateCountdown();
    });
});
