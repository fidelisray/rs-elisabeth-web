const MOTION_STORAGE_KEY = "rses_thematic_motion_paused";
const MODAL_DELAY_MS = 1200;

function readStorage(key) {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

function writeStorage(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // Ignore storage quota or private-mode restriction safely.
    }
}

function initAmbientSnow() {
    const canvases = Array.from(document.querySelectorAll("[data-thematic-snow-canvas]"));
    const toggles = Array.from(document.querySelectorAll("[data-thematic-snow-toggle]"));

    if (canvases.length === 0) {
        return;
    }

    const reducedMotionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
    let userPaused = readStorage(MOTION_STORAGE_KEY) === "1";

    const syncToggleUi = () => {
        const effectivelyPaused = userPaused || reducedMotionQuery.matches;
        toggles.forEach((btn) => {
            btn.setAttribute("aria-pressed", effectivelyPaused ? "true" : "false");
            const label = effectivelyPaused
                ? btn.getAttribute("data-label-play") || "Aktifkan efek salju"
                : btn.getAttribute("data-label-pause") || "Jeda efek salju";
            const text = effectivelyPaused
                ? btn.getAttribute("data-text-play") || "Salju Dijeda"
                : btn.getAttribute("data-text-pause") || "Efek Salju";

            btn.setAttribute("aria-label", label);
            btn.setAttribute("title", label);
            const textEl = btn.querySelector(".thematic-snow-toggle-text");
            if (textEl) {
                textEl.textContent = text;
            }
        });
    };

    const instances = canvases.map((canvas) => {
        const ctx = canvas.getContext("2d");
        let width = 0;
        let height = 0;
        let particles = [];
        let rafId = null;
        let inViewport = true;

        const targetCount = () => (window.innerWidth < 768 ? 11 : 22);

        const seedParticles = () => {
            const count = targetCount();
            particles = Array.from({ length: count }, (_, idx) => ({
                x: Math.random() * Math.max(width, 320),
                y: Math.random() * Math.max(height, 180),
                r: 1.2 + Math.random() * 2.1,
                speedY: 0.24 + Math.random() * 0.42,
                driftAmp: 0.25 + Math.random() * 0.45,
                phase: (idx * 0.7) + Math.random() * Math.PI * 2,
                alpha: 0.28 + Math.random() * 0.42,
                goldTint: idx % 4 === 0,
            }));
        };

        const resize = () => {
            const rect = canvas.getBoundingClientRect();
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const nextWidth = Math.max(Math.floor(rect.width), 0);
            const nextHeight = Math.max(Math.floor(rect.height), 0);
            if (nextWidth === 0 || nextHeight === 0) {
                return false;
            }

            const nextPixelWidth = Math.floor(nextWidth * dpr);
            const nextPixelHeight = Math.floor(nextHeight * dpr);
            const sizeChanged =
                nextWidth !== width ||
                nextHeight !== height ||
                canvas.width !== nextPixelWidth ||
                canvas.height !== nextPixelHeight;

            if (!sizeChanged) {
                return false;
            }

            width = nextWidth;
            height = nextHeight;
            canvas.width = nextPixelWidth;
            canvas.height = nextPixelHeight;
            if (ctx) {
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }
            if (particles.length !== targetCount()) {
                seedParticles();
            }

            return true;
        };

        const clear = () => {
            if (ctx && width > 0 && height > 0) {
                ctx.clearRect(0, 0, width, height);
            }
        };

        const stop = () => {
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            clear();
        };

        const shouldRun = () =>
            !userPaused && !reducedMotionQuery.matches && !document.hidden && inViewport && width > 0 && height > 0;

        const tick = () => {
            if (!shouldRun() || !ctx) {
                rafId = null;
                if (userPaused || reducedMotionQuery.matches) {
                    clear();
                }
                return;
            }

            ctx.clearRect(0, 0, width, height);

            for (const p of particles) {
                p.y += p.speedY;
                p.phase += 0.012;
                p.x += Math.sin(p.phase) * p.driftAmp;

                if (p.y > height + p.r) {
                    p.y = -p.r * 2;
                    p.x = Math.random() * width;
                }
                if (p.x > width + p.r) {
                    p.x = -p.r;
                } else if (p.x < -p.r) {
                    p.x = width + p.r;
                }

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = p.goldTint
                    ? `rgba(247, 217, 131, ${p.alpha})`
                    : `rgba(255, 255, 255, ${p.alpha})`;
                ctx.fill();
            }

            rafId = window.requestAnimationFrame(tick);
        };

        const syncRunningState = () => {
            if (shouldRun()) {
                if (rafId === null) {
                    rafId = window.requestAnimationFrame(tick);
                }
            } else {
                stop();
            }
        };

        resize();
        seedParticles();

        let pendingResizeFrame = null;
        const scheduleResize = () => {
            if (pendingResizeFrame !== null) {
                return;
            }
            pendingResizeFrame = window.requestAnimationFrame(() => {
                pendingResizeFrame = null;
                if (resize()) {
                    syncRunningState();
                }
            });
        };

        if ("ResizeObserver" in window) {
            const resizeTarget = canvas.parentElement || canvas;
            const ro = new window.ResizeObserver(() => {
                scheduleResize();
            });
            ro.observe(resizeTarget);
        } else {
            window.addEventListener("resize", scheduleResize);
        }

        if ("IntersectionObserver" in window) {
            const io = new window.IntersectionObserver(
                (entries) => {
                    inViewport = entries.some((entry) => entry.isIntersecting);
                    syncRunningState();
                },
                { threshold: 0.05 }
            );
            io.observe(canvas);
        }

        return { syncRunningState, stop };
    });

    const syncAll = () => {
        syncToggleUi();
        instances.forEach((inst) => inst.syncRunningState());
    };

    toggles.forEach((btn) => {
        btn.addEventListener("click", () => {
            userPaused = !userPaused;
            writeStorage(MOTION_STORAGE_KEY, userPaused ? "1" : "0");
            syncAll();
        });
    });

    document.addEventListener("visibilitychange", syncAll);

    if (typeof reducedMotionQuery.addEventListener === "function") {
        reducedMotionQuery.addEventListener("change", syncAll);
    }

    syncAll();
}

function initHomeGreetingModal() {
    const modalEl = document.getElementById("thematicGreetingModal");
    if (!modalEl) {
        return;
    }

    const campaignVersion = modalEl.getAttribute("data-campaign-version") || "default";
    const frequencyHours = Math.max(1, Number.parseInt(modalEl.getAttribute("data-frequency-hours") || "24", 10) || 24);
    const isPreviewMode = modalEl.getAttribute("data-preview-mode") === "true";
    const storageKey = `rses_theme_modal_seen_${campaignVersion}`;

    const markSeen = () => {
        if (!isPreviewMode) {
            writeStorage(storageKey, String(Date.now()));
        }
    };

    if (!isPreviewMode) {
        const lastSeenRaw = readStorage(storageKey);
        const lastSeenTs = lastSeenRaw ? Number.parseInt(lastSeenRaw, 10) : 0;
        const frequencyMs = frequencyHours * 60 * 60 * 1000;
        if (lastSeenTs > 0 && Date.now() - lastSeenTs < frequencyMs) {
            return;
        }
    }

    let modalInstance = null;

    modalEl.addEventListener("shown.bs.modal", () => {
        markSeen();
        modalEl.setAttribute("data-modal-ready", "true");
        const closeBtn = modalEl.querySelector(".thematic-modal-close");
        if (closeBtn && typeof closeBtn.focus === "function") {
            closeBtn.focus({ preventScroll: true });
        }
    });

    modalEl.addEventListener("hidden.bs.modal", () => {
        markSeen();
        modalEl.removeAttribute("data-modal-ready");
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modalInstance && modalEl.classList.contains("show")) {
            modalInstance.hide();
        }
    });

    const openModal = () => {
        if (document.querySelector(".modal.show")) {
            return;
        }
        const bootstrapLib = window.bootstrap;
        if (!bootstrapLib || typeof bootstrapLib.Modal !== "function") {
            return;
        }
        modalInstance = bootstrapLib.Modal.getOrCreateInstance(modalEl, {
            backdrop: true,
            keyboard: true,
        });
        modalInstance.show();
    };

    window.setTimeout(openModal, isPreviewMode ? 350 : MODAL_DELAY_MS);
}

function bootThematicUi() {
    initAmbientSnow();
    initHomeGreetingModal();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bootThematicUi);
} else {
    bootThematicUi();
}
