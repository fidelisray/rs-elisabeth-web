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

function drawFourPointStar(ctx, x, y, radius) {
    const inner = radius * 0.32;
    ctx.beginPath();
    ctx.moveTo(x, y - radius);
    ctx.lineTo(x + inner, y - inner);
    ctx.lineTo(x + radius, y);
    ctx.lineTo(x + inner, y + inner);
    ctx.lineTo(x, y + radius);
    ctx.lineTo(x - inner, y + inner);
    ctx.lineTo(x - radius, y);
    ctx.lineTo(x - inner, y - inner);
    ctx.closePath();
    ctx.fill();
}

function drawAmbientParticle(ctx, style, p) {
    if (style === "new_year") {
        const twinkle = 0.65 + 0.35 * Math.sin(p.phase * 1.8);
        ctx.fillStyle = p.variant === 0
            ? `rgba(246, 217, 142, ${(p.alpha * twinkle).toFixed(3)})`
            : `rgba(255, 255, 255, ${(p.alpha * twinkle).toFixed(3)})`;
        drawFourPointStar(ctx, p.x, p.y, p.r * 1.75);
        return;
    }

    if (style === "lunar_new_year") {
        const glow = 0.72 + 0.28 * Math.sin(p.phase * 1.4);
        ctx.fillStyle = p.variant === 0
            ? `rgba(247, 208, 107, ${(p.alpha * glow).toFixed(3)})`
            : `rgba(255, 244, 214, ${(p.alpha * glow).toFixed(3)})`;
        ctx.beginPath();
        ctx.ellipse(p.x, p.y, p.r * 0.95, p.r * 1.35, 0, 0, Math.PI * 2);
        ctx.fill();
        return;
    }

    if (style === "ramadan") {
        const glow = 0.68 + 0.32 * Math.sin(p.phase * 1.5);
        ctx.fillStyle = `rgba(244, 213, 141, ${(p.alpha * glow).toFixed(3)})`;
        if (p.variant === 0) {
            drawFourPointStar(ctx, p.x, p.y, p.r * 1.6);
        } else {
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r * 1.05, 0, Math.PI * 2);
            ctx.fill();
        }
        return;
    }

    if (style === "easter") {
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.phase * 0.6);
        ctx.fillStyle = p.variant === 0
            ? `rgba(245, 215, 142, ${p.alpha.toFixed(3)})`
            : `rgba(255, 255, 255, ${p.alpha.toFixed(3)})`;
        ctx.beginPath();
        ctx.ellipse(0, 0, p.r * 1.4, p.r * 0.75, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
        return;
    }

    if (style === "independence") {
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.phase * 0.9);
        const palette = [
            `rgba(255, 255, 255, ${p.alpha.toFixed(3)})`,
            `rgba(245, 208, 122, ${p.alpha.toFixed(3)})`,
            `rgba(254, 202, 202, ${p.alpha.toFixed(3)})`,
        ];
        ctx.fillStyle = palette[p.variant % palette.length];
        ctx.fillRect(-p.r * 1.2, -p.r * 0.55, p.r * 2.4, p.r * 1.1);
        ctx.restore();
        return;
    }

    ctx.beginPath();
    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
    ctx.fillStyle = p.variant === 0
        ? `rgba(247, 217, 131, ${p.alpha.toFixed(3)})`
        : `rgba(255, 255, 255, ${p.alpha.toFixed(3)})`;
    ctx.fill();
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
                ? btn.getAttribute("data-label-play") || "Aktifkan efek"
                : btn.getAttribute("data-label-pause") || "Jeda efek";
            const text = effectivelyPaused
                ? btn.getAttribute("data-text-play") || "Efek Dijeda"
                : btn.getAttribute("data-text-pause") || "Efek Aktif";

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
        const style = canvas.getAttribute("data-particle-style") || "christmas";
        const risesUpward = style === "lunar_new_year" || style === "ramadan";
        let width = 0;
        let height = 0;
        let particles = [];
        let rafId = null;
        let inViewport = true;

        const targetCount = () => {
            if (window.innerWidth < 576) {
                return 11;
            }
            if (window.innerWidth < 992) {
                return 16;
            }
            return 22;
        };

        const seedParticles = () => {
            const count = targetCount();
            particles = Array.from({ length: count }, (_, idx) => ({
                x: Math.random() * Math.max(width, 320),
                y: Math.random() * Math.max(height, 180),
                r: 1.3 + Math.random() * 2.1,
                speedY: 0.22 + Math.random() * 0.4,
                driftAmp: 0.22 + Math.random() * 0.42,
                phase: (idx * 0.7) + Math.random() * Math.PI * 2,
                alpha: 0.26 + Math.random() * 0.4,
                variant: idx % 3,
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
                p.y += risesUpward ? -p.speedY : p.speedY;
                p.phase += 0.012;
                p.x += Math.sin(p.phase) * p.driftAmp;

                if (risesUpward && p.y < -p.r * 2) {
                    p.y = height + p.r * 2;
                    p.x = Math.random() * width;
                } else if (!risesUpward && p.y > height + p.r * 2) {
                    p.y = -p.r * 2;
                    p.x = Math.random() * width;
                }
                if (p.x > width + p.r * 2) {
                    p.x = -p.r * 2;
                } else if (p.x < -p.r * 2) {
                    p.x = width + p.r * 2;
                }

                drawAmbientParticle(ctx, style, p);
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
